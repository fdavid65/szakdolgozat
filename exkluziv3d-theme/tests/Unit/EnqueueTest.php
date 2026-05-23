<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class EnqueueTest extends BaseTestCase
{
    public function testEnqueueFileRegistersHooks(): void
    {
        if (function_exists('exkluziv3d_scripts')) {
            self::assertTrue(true);
            return;
        }

        Functions\expect('add_action')->once()->with('wp_enqueue_scripts', 'exkluziv3d_scripts')->andReturn(true);
        Functions\expect('add_action')->once()->with('wp_enqueue_scripts', 'exkluziv3d_kvikk_map_enqueue')->andReturn(true);
        Functions\expect('add_action')->once()->with('wp_enqueue_scripts', 'exkluziv3d_uploader_enqueue')->andReturn(true);
        Functions\expect('add_filter')->once()->with('script_loader_tag', \Mockery::type('callable'), 10, 3)->andReturn(true);

        require dirname(__DIR__, 2) . '/inc/enqueue.php';

        self::assertTrue(function_exists('exkluziv3d_scripts'));
    }

    public function testMainScriptsAndStylesAreEnqueued(): void
    {
        $theme = new class() {
            public function get(string $name): string
            {
                return $name === 'Version' ? '9.9.9' : '';
            }
        };

        Functions\when('wp_get_theme')->justReturn($theme);
        Functions\when('get_template_directory_uri')->justReturn('https://example.test/theme');
        Functions\when('get_template_directory')->justReturn(dirname(__DIR__, 2));
        Functions\when('get_stylesheet_uri')->justReturn('https://example.test/theme/style.css');
        Functions\when('admin_url')->justReturn('https://example.test/wp-admin/admin-ajax.php');
        Functions\when('wp_create_nonce')->justReturn('nonce-value');
        Functions\when('wp_add_inline_script')->justReturn(true);

        $styleHandles = [];
        $scriptHandles = [];
        Functions\when('wp_enqueue_style')->alias(static function ($handle) use (&$styleHandles) {
            $styleHandles[] = $handle;
            return true;
        });
        Functions\when('wp_enqueue_script')->alias(static function ($handle) use (&$scriptHandles) {
            $scriptHandles[] = $handle;
            return true;
        });
        Functions\when('wp_localize_script')->justReturn(true);

        exkluziv3d_scripts();
        self::assertContains('exkluziv3d-fonts', $styleHandles);
        self::assertContains('exkluziv3d-style', $styleHandles);
        self::assertContains('bootstrap', $scriptHandles);
        self::assertContains('aos', $scriptHandles);
    }

    public function testMainScriptGetsLocalizedWhenMainJsExists(): void
    {
        $theme = new class() {
            public function get(string $name): string
            {
                return $name === 'Version' ? '1.2.3' : '';
            }
        };

        Functions\when('wp_get_theme')->justReturn($theme);
        Functions\when('get_template_directory_uri')->justReturn('https://example.test/theme');
        Functions\when('get_template_directory')->justReturn(dirname(__DIR__, 2));
        Functions\when('get_stylesheet_uri')->justReturn('https://example.test/theme/style.css');
        Functions\when('admin_url')->justReturn('https://example.test/wp-admin/admin-ajax.php');
        Functions\when('wp_create_nonce')->justReturn('nonce');
        Functions\when('wp_enqueue_style')->justReturn(true);
        Functions\when('wp_enqueue_script')->justReturn(true);
        Functions\when('wp_add_inline_script')->justReturn(true);

        Functions\expect('wp_localize_script')
            ->once()
            ->with(
                'exkluziv3d-main',
                'ajax_search_params',
                \Mockery::on(static function ($data): bool {
                    return is_array($data) && isset($data['ajax_url'], $data['security']);
                })
            )
            ->andReturn(true);

        Functions\expect('wp_localize_script')
            ->once()
            ->with(
                'exkluziv3d-main',
                'ex3dOtpParams',
                \Mockery::on(static function ($data): bool {
                    return is_array($data)
                        && isset($data['request_nonce'], $data['verify_nonce'], $data['password_nonce'], $data['context'])
                        && $data['context'] === 'generic';
                })
            )
            ->andReturn(true);

        exkluziv3d_scripts();
        self::assertTrue(true);
    }
}

