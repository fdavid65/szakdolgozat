<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

if (! defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}

final class OtpAuthTest extends BaseTestCase
{
    public function testOtpAuthFileRegistersAjaxHooks(): void
    {
        if (function_exists('ex3d_otp_generate_code')) {
            self::assertTrue(true);
            return;
        }

        Functions\expect('add_action')->once()->with('wp_ajax_ex3d_otp_request', 'ex3d_otp_ajax_request')->andReturn(true);
        Functions\expect('add_action')->once()->with('wp_ajax_nopriv_ex3d_otp_request', 'ex3d_otp_ajax_request')->andReturn(true);
        Functions\expect('add_action')->once()->with('wp_ajax_ex3d_otp_verify', 'ex3d_otp_ajax_verify')->andReturn(true);
        Functions\expect('add_action')->once()->with('wp_ajax_nopriv_ex3d_otp_verify', 'ex3d_otp_ajax_verify')->andReturn(true);
        Functions\expect('add_action')->once()->with('wp_ajax_nopriv_ex3d_password_login', 'ex3d_password_login_ajax')->andReturn(true);

        require dirname(__DIR__, 2) . '/inc/otp-auth.php';
        self::assertTrue(function_exists('ex3d_otp_ajax_verify'));
    }

    public function testGenerateCodeReturnsSixDigitString(): void
    {
        Functions\expect('wp_rand')->once()->with(0, 999999)->andReturn(123);

        $code = ex3d_otp_generate_code();
        self::assertSame('000123', $code);
        self::assertMatchesRegularExpression('/^\d{6}$/', $code);
    }

    public function testHashAndCheckCodeUseSanitizedDigits(): void
    {
        Functions\expect('wp_hash_password')->once()->with('123456')->andReturn('hash123');
        $hash = ex3d_otp_hash_code('12a3-4 56');
        self::assertSame('hash123', $hash);

        Functions\expect('wp_check_password')->once()->with('123456', 'hash123')->andReturn(true);
        self::assertTrue(ex3d_otp_check_code('12a3-4 56', 'hash123'));
    }

    public function testBuildKeyNormalizesEmailAndContext(): void
    {
        $k1 = ex3d_otp_build_key(' Test@Example.com ', 'Checkout');
        $k2 = ex3d_otp_build_key('test@example.com', 'checkout');

        self::assertSame($k1, $k2);
        self::assertStringStartsWith('ex3d_otp_', $k1);
    }

    public function testRateLimitedReturnsTrueAfterThreshold(): void
    {
        Functions\when('get_transient')->justReturn(['count' => 5, 'reset_at' => time() + 300]);
        Functions\when('set_transient')->justReturn(true);

        $limited = ex3d_otp_is_rate_limited('request', 'user@example.test', 5, 600);
        self::assertTrue($limited);
    }

    public function testOtpRequestInvalidEmailReturnsJsonError(): void
    {
        $_POST = [
            'nonce' => 'ok',
            'email' => 'bad-email',
            'context' => 'checkout',
        ];

        Functions\when('nocache_headers')->justReturn(true);
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_key')->returnArg();
        Functions\when('wp_verify_nonce')->justReturn(true);
        Functions\when('sanitize_email')->returnArg();
        Functions\when('is_email')->justReturn(false);
        Functions\when('__')->returnArg();
        Functions\expect('wp_send_json_error')->once()->andThrow(new RuntimeException('json_error'));

        try {
            ex3d_otp_ajax_request();
            self::fail('Expected json error.');
        } catch (RuntimeException $e) {
            self::assertSame('json_error', $e->getMessage());
        }
    }
}

