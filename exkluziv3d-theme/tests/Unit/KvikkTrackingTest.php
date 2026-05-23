<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

if (! class_exists('WP_Error')) {
    class WP_Error
    {
        public function __construct(
            public string $code = '',
            public string $message = ''
        ) {
        }
    }
}

if (! function_exists('wc_get_logger')) {
    function wc_get_logger()
    {
        return new class() {
            public array $logs = [];

            public function debug(string $line, array $context = []): void
            {
                $this->logs[] = [$line, $context];
            }

            public function info(string $line, array $context = []): void
            {
                $this->logs[] = [$line, $context];
            }
        };
    }
}

final class KvikkTrackingTest extends BaseTestCase
{
    private function ensureLoaded(): void
    {
        if (! function_exists('ex3d_kvikk_get_settings')) {
            Functions\when('add_action')->justReturn(true);
            Functions\when('__')->returnArg();
            Functions\when('esc_html__')->returnArg();
            Functions\when('esc_html_e')->justReturn(null);
            Functions\when('esc_attr')->returnArg();
            Functions\when('esc_html')->returnArg();
            Functions\when('checked')->justReturn(null);
            require dirname(__DIR__, 2) . '/inc/kvikk-settings.php';
        }

        if (! function_exists('ex3d_foxpost_fetch_tracking')) {
            require dirname(__DIR__, 2) . '/inc/kvikk-tracking.php';
        }
    }

    public function testKvikkTrackingFileCanBeLoaded(): void
    {
        $this->ensureLoaded();
        self::assertTrue(function_exists('ex3d_kvikk_get_api_key'));
        self::assertTrue(function_exists('ex3d_foxpost_fetch_tracking'));
    }

    public function testGetApiKeyReturnsConfiguredValue(): void
    {
        $this->ensureLoaded();
        Functions\expect('get_option')->once()->with('ex3d_kvikk_settings', [])->andReturn(['api_key' => 'kvikk-secret']);

        self::assertSame('kvikk-secret', ex3d_kvikk_get_api_key());
    }

    public function testGetApiKeyReturnsEmptyWhenNotConfigured(): void
    {
        $this->ensureLoaded();
        Functions\expect('get_option')->once()->with('ex3d_kvikk_settings', [])->andReturn([]);

        self::assertSame('', ex3d_kvikk_get_api_key());
    }

    public function testFetchTrackingReturnsErrorOnWpErrorResponse(): void
    {
        $this->ensureLoaded();
        Functions\when('get_option')->justReturn(['api_key' => 'abc']);
        Functions\expect('wp_remote_get')->once()->andReturn(new WP_Error('http_error', 'fail'));
        Functions\when('is_wp_error')->alias(static fn($v): bool => $v instanceof WP_Error);

        $result = ex3d_foxpost_fetch_tracking('TRK1');
        self::assertNull($result['data']);
        self::assertSame('API kapcsolat sikertelen.', $result['error']);
    }

    public function testFetchTrackingReturnsErrorWhenBodyInvalid(): void
    {
        $this->ensureLoaded();
        Functions\when('get_option')->justReturn(['api_key' => 'abc']);
        Functions\expect('wp_remote_get')->once()->andReturn(['body' => '']);
        Functions\when('is_wp_error')->justReturn(false);
        Functions\expect('wp_remote_retrieve_body')->once()->andReturn('');

        $result = ex3d_foxpost_fetch_tracking('TRK2');
        self::assertNull($result['data']);
        self::assertSame('Érvénytelen API válasz.', $result['error']);
    }

    public function testFetchTrackingReturnsMappedTraceData(): void
    {
        $this->ensureLoaded();
        Functions\when('get_option')->justReturn(['api_key' => 'abc']);
        Functions\expect('wp_remote_get')->once()->andReturn(['body' => 'x']);
        Functions\when('is_wp_error')->justReturn(false);
        Functions\expect('wp_remote_retrieve_body')
            ->once()
            ->andReturn(json_encode([
                'events' => [
                    ['status' => 'in_transit', 'description' => 'Atvette a futar', 'eventDate' => '2026-05-01'],
                ],
            ]));

        $result = ex3d_foxpost_fetch_tracking('TRK3');
        self::assertSame('', $result['error']);
        self::assertSame('NORMAL', $result['data']['parcelType']);
        self::assertSame('in_transit', $result['data']['traces'][0]['status']);
    }
}

