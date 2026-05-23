<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class ShippingManagerTest extends BaseTestCase
{
    private function ensureLoaded(): void
    {
        if (function_exists('exkluziv3d_save_kvikk_point_handler')) {
            return;
        }

        Functions\when('add_action')->justReturn(true);
        Functions\when('add_filter')->justReturn(true);
        Functions\when('esc_html_e')->justReturn(null);
        Functions\when('esc_attr_e')->justReturn(null);
        require dirname(__DIR__, 2) . '/inc/shipping-manager.php';
    }

    public function testShippingManagerFileCanBeLoaded(): void
    {
        $this->ensureLoaded();
        self::assertTrue(function_exists('exkluziv3d_save_kvikk_point_handler'));
        self::assertTrue(function_exists('exkluziv3d_delete_kvikk_point_handler'));
        self::assertTrue(function_exists('exkluziv3d_render_atvevohelyek'));
    }

    public function testSaveKvikkPointReturnsErrorWhenNotLoggedIn(): void
    {
        $this->ensureLoaded();
        $_POST = ['security' => 'ok', 'point' => ['id' => '1', 'courier' => 'foxpost']];

        Functions\expect('check_ajax_referer')->once()->with('kvikk_map_nonce', 'security')->andReturn(true);
        Functions\expect('is_user_logged_in')->once()->andReturn(false);
        Functions\expect('wp_send_json_error')->once()->andThrow(new RuntimeException('json_error'));

        try {
            exkluziv3d_save_kvikk_point_handler();
            self::fail('Expected auth error.');
        } catch (RuntimeException $e) {
            self::assertSame('json_error', $e->getMessage());
        }
    }

    public function testSaveKvikkPointStoresSanitizedData(): void
    {
        $this->ensureLoaded();
        $_POST = [
            'security' => 'ok',
            'point' => [
                'id' => '123',
                'courier' => 'foxpost',
                'name' => 'Pont',
                'addr' => 'Utca 1',
                'city' => 'Budapest',
                'zip' => '1111',
                'type' => 'locker',
            ],
        ];

        Functions\when('check_ajax_referer')->justReturn(true);
        Functions\when('is_user_logged_in')->justReturn(true);
        Functions\expect('get_current_user_id')->once()->andReturn(9);
        Functions\when('wp_unslash')->returnArg();
        Functions\when('wc_clean')->returnArg();
        Functions\expect('get_user_meta')->once()->with(9, '_saved_shipping_points', true)->andReturn([]);
        Functions\expect('sanitize_title')->once()->with('foxpost-123')->andReturn('foxpost-123');
        Functions\when('sanitize_text_field')->alias(static fn($v): string => trim((string) $v));
        Functions\expect('update_user_meta')
            ->once()
            ->with(9, '_saved_shipping_points', \Mockery::on(static fn($saved): bool => isset($saved['foxpost-123']) && $saved['foxpost-123']['id'] === '123'))
            ->andReturn(true);
        Functions\expect('wp_send_json_success')->once()->andThrow(new RuntimeException('json_success'));

        try {
            exkluziv3d_save_kvikk_point_handler();
            self::fail('Expected success json.');
        } catch (RuntimeException $e) {
            self::assertSame('json_success', $e->getMessage());
        }
    }

    public function testDeleteKvikkPointRemovesSavedPoint(): void
    {
        $this->ensureLoaded();
        $_POST = ['security' => 'ok', 'uid' => 'foxpost-1'];

        Functions\when('check_ajax_referer')->justReturn(true);
        Functions\when('is_user_logged_in')->justReturn(true);
        Functions\expect('get_current_user_id')->once()->andReturn(15);
        Functions\expect('wp_unslash')->once()->with('foxpost-1')->andReturn('foxpost-1');
        Functions\expect('sanitize_text_field')->once()->with('foxpost-1')->andReturn('foxpost-1');
        Functions\expect('get_user_meta')->once()->with(15, '_saved_shipping_points', true)->andReturn(['foxpost-1' => ['id' => '1']]);
        Functions\expect('update_user_meta')
            ->once()
            ->with(15, '_saved_shipping_points', [])
            ->andReturn(true);
        Functions\expect('wp_send_json_success')->once()->andThrow(new RuntimeException('json_success'));

        try {
            exkluziv3d_delete_kvikk_point_handler();
            self::fail('Expected success json.');
        } catch (RuntimeException $e) {
            self::assertSame('json_success', $e->getMessage());
        }
    }

    public function testDeleteKvikkPointReturnsErrorWhenUidMissing(): void
    {
        $this->ensureLoaded();
        $_POST = ['security' => 'ok', 'uid' => 'missing'];

        Functions\when('check_ajax_referer')->justReturn(true);
        Functions\when('is_user_logged_in')->justReturn(true);
        Functions\when('get_current_user_id')->justReturn(15);
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('get_user_meta')->justReturn(['foxpost-1' => ['id' => '1']]);
        Functions\expect('wp_send_json_error')->once()->andThrow(new RuntimeException('json_error'));

        try {
            exkluziv3d_delete_kvikk_point_handler();
            self::fail('Expected error json.');
        } catch (RuntimeException $e) {
            self::assertSame('json_error', $e->getMessage());
        }
    }
}

