<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

if (! defined('WP_CONTENT_DIR')) {
    define('WP_CONTENT_DIR', '/tmp/wp-content');
}

final class CustomUploaderTest extends BaseTestCase
{
    protected function ensureUploaderLoaded(): void
    {
        if (function_exists('ex3d_private_upload_base_dir')) {
            return;
        }

        Functions\when('add_filter')->justReturn(true);
        Functions\when('add_action')->justReturn(true);

        require dirname(__DIR__, 2) . '/inc/custom-uploader.php';
    }

    public function testCustomUploaderFileRegistersHooks(): void
    {
        if (function_exists('ex3d_private_upload_base_dir')) {
            self::assertTrue(true);
            return;
        }

        Functions\when('add_filter')->justReturn(true);
        Functions\when('add_action')->justReturn(true);

        require dirname(__DIR__, 2) . '/inc/custom-uploader.php';
        self::assertTrue(function_exists('ex3d_handle_ajax_upload'));
    }

    public function testAllowedMimesUsesConfiguredExtensions(): void
    {
        Functions\expect('get_post_meta')->once()->with(15, '_custom_upload_extensions', true)->andReturn('jpg, webp, png');

        $mimes = ex3d_private_upload_allowed_mimes(15);
        self::assertSame('image/jpeg', $mimes['jpg']);
        self::assertSame('image/webp', $mimes['webp']);
        self::assertSame('image/png', $mimes['png']);
    }

    public function testParseFilesCsvSanitizesAndDeduplicates(): void
    {
        Functions\when('sanitize_file_name')->alias(static fn($f): string => trim((string) $f));

        $parsed = ex3d_private_upload_parse_files_csv(' a.jpg, b.png ,a.jpg ,, ');
        self::assertSame(['a.jpg', 'b.png'], $parsed);
    }

    public function testSignedUrlIncludesNonceAndFilename(): void
    {
        Functions\expect('sanitize_file_name')->once()->with('my file.jpg')->andReturn('my-file.jpg');
        Functions\expect('wp_create_nonce')->once()->with('ex3d_show_img_my-file.jpg')->andReturn('nonce123');
        Functions\expect('home_url')->once()->with('/')->andReturn('https://example.test/');
        Functions\expect('add_query_arg')
            ->once()
            ->with(
                \Mockery::on(static function ($query): bool {
                    return is_array($query)
                        && isset($query['ex3d_show_img'], $query['_ex3dnonce'])
                        && $query['_ex3dnonce'] === 'nonce123';
                }),
                'https://example.test/'
            )
            ->andReturn('https://example.test/?ex3d_show_img=my-file.jpg&_ex3dnonce=nonce123');

        $url = ex3d_private_upload_get_signed_url('my file.jpg');
        self::assertStringContainsString('_ex3dnonce=nonce123', $url);
    }

    public function testUploadHandlerMissingFileReturnsJsonError(): void
    {
        $_FILES = [];
        $_POST = ['nonce' => 'ok'];

        Functions\expect('check_ajax_referer')->once()->with('ex3d_upload_nonce', 'nonce')->andReturn(true);
        Functions\expect('wp_send_json_error')->once()->with(['msg' => 'Hianyzik a feltoltendo fajl.'], 400)->andThrow(new RuntimeException('json_error'));

        try {
            ex3d_handle_ajax_upload();
            self::fail('Expected upload missing file error.');
        } catch (RuntimeException $e) {
            self::assertSame('json_error', $e->getMessage());
        }
    }

    public function testValidateCustomUploadFailsWhenRequiredButMissing(): void
    {
        $_POST = ['custom_uploaded_files' => ''];

        Functions\expect('get_post_meta')->once()->with(99, '_enable_custom_upload', true)->andReturn('yes');
        Functions\expect('wp_unslash')->once()->with('')->andReturn('');
        Functions\when('sanitize_file_name')->returnArg();
        Functions\expect('get_post_meta')->once()->with(99, '_custom_upload_max_files', true)->andReturn('3');
        Functions\expect('get_post_meta')->once()->with(99, '_custom_upload_required', true)->andReturn('yes');
        Functions\expect('__')->once()->andReturn('Kerjuk, tolts fel legalabb egy kepet a termek kosarba helyezesehez!');
        Functions\expect('wc_add_notice')->once()->with('Kerjuk, tolts fel legalabb egy kepet a termek kosarba helyezesehez!', 'error')->andReturn(true);

        $result = exkluziv3d_validate_custom_upload(true, 99, 1);
        self::assertFalse($result);
    }

    public function testGetProductUploadMaxResolutionFromNumber(): void
    {
        $this->ensureUploaderLoaded();

        Functions\expect('get_post_meta')->once()->with(10, '_custom_upload_resolution', true)->andReturn('1200');

        self::assertSame(1200, ex3d_get_product_upload_max_resolution(10));
    }

    public function testGetProductUploadMaxResolutionFromWxH(): void
    {
        $this->ensureUploaderLoaded();

        Functions\expect('get_post_meta')->once()->with(11, '_custom_upload_resolution', true)->andReturn('2000x1500');

        self::assertSame(2000, ex3d_get_product_upload_max_resolution(11));
    }

    public function testGetProductUploadMaxResolutionEmptyReturnsZero(): void
    {
        $this->ensureUploaderLoaded();

        Functions\expect('get_post_meta')->once()->with(12, '_custom_upload_resolution', true)->andReturn('');

        self::assertSame(0, ex3d_get_product_upload_max_resolution(12));
    }

    public function testValidateUploadedImageResolutionRejectsOversizedImage(): void
    {
        $this->ensureUploaderLoaded();

        if (! function_exists('imagecreatetruecolor')) {
            self::markTestSkipped('GD extension is required for image resolution tests.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'ex3d_res_');
        self::assertNotFalse($tmp);

        $image = imagecreatetruecolor(400, 300);
        imagepng($image, $tmp);
        imagedestroy($image);

        Functions\when('__')->returnArg();

        $result = ex3d_validate_uploaded_image_resolution($tmp, 200);
        @unlink($tmp);

        self::assertInstanceOf(\WP_Error::class, $result);
        self::assertSame('ex3d_resolution_too_large', $result->get_error_code());
    }

    public function testValidateUploadedImageResolutionAcceptsWithinLimit(): void
    {
        $this->ensureUploaderLoaded();

        if (! function_exists('imagecreatetruecolor')) {
            self::markTestSkipped('GD extension is required for image resolution tests.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'ex3d_res_ok_');
        self::assertNotFalse($tmp);

        $image = imagecreatetruecolor(100, 80);
        imagepng($image, $tmp);
        imagedestroy($image);

        $result = ex3d_validate_uploaded_image_resolution($tmp, 200);
        @unlink($tmp);

        self::assertTrue($result);
    }

    public function testPrivateUploadUserCanViewReturnsFalseForUnrelatedFile(): void
    {
        $this->ensureUploaderLoaded();

        Functions\when('sanitize_file_name')->returnArg();
        Functions\when('current_user_can')->justReturn(false);
        Functions\when('is_user_logged_in')->justReturn(false);

        self::assertFalse(ex3d_private_upload_user_can_view('foreign-file.jpg'));
    }

    public function testPrivateUploadUserCanViewReturnsTrueForShopManager(): void
    {
        $this->ensureUploaderLoaded();

        Functions\when('sanitize_file_name')->returnArg();
        Functions\when('current_user_can')->alias(static function (string $cap): bool {
            return 'manage_woocommerce' === $cap;
        });

        self::assertTrue(ex3d_private_upload_user_can_view('any-file.jpg'));
    }

    public function testPrivateUploadNormalizeFileListDeduplicatesCsv(): void
    {
        $this->ensureUploaderLoaded();

        Functions\when('sanitize_file_name')->returnArg();

        $files = ex3d_private_upload_normalize_file_list('a.jpg, b.png, a.jpg');
        self::assertSame(['a.jpg', 'b.png'], $files);
    }
}

