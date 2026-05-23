<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class ShippingCheckoutTest extends BaseTestCase
{
    private function ensureLoaded(): void
    {
        if (function_exists('exkluziv3d_sanitize_shipping_point_payload')) {
            return;
        }

        Functions\when('add_action')->justReturn(true);
        Functions\when('__')->returnArg();
        Functions\when('_e')->justReturn(null);
        require dirname(__DIR__, 2) . '/inc/shipping-checkout.php';
    }

    public function testShippingCheckoutFileCanBeLoaded(): void
    {
        $this->ensureLoaded();
        self::assertTrue(function_exists('exkluziv3d_checkout_point_selector'));
        self::assertTrue(function_exists('exkluziv3d_save_shipping_point_to_order'));
        self::assertTrue(function_exists('exkluziv3d_final_save_point'));
    }

    public function testSanitizeShippingPointValueSanitizesNestedData(): void
    {
        $this->ensureLoaded();
        Functions\when('sanitize_key')->alias(static fn($v): string => preg_replace('/[^a-z0-9_]/', '', strtolower((string) $v)));
        Functions\when('absint')->alias(static fn($v): int => abs((int) $v));
        Functions\when('sanitize_text_field')->alias(static fn($v): string => trim((string) $v));

        $value = [
            'ID Key' => '  abc  ',
            'nested' => ['X Key' => ' 123 '],
        ];
        $sanitized = exkluziv3d_sanitize_shipping_point_value($value);

        self::assertArrayHasKey('idkey', $sanitized);
        self::assertSame('abc', $sanitized['idkey']);
        self::assertSame(' 123 ', $sanitized['nested']['xkey']);
    }

    public function testSanitizeShippingPointPayloadRequiresIdAndCourier(): void
    {
        $this->ensureLoaded();
        Functions\when('sanitize_key')->returnArg();
        Functions\when('absint')->alias(static fn($v): int => abs((int) $v));
        Functions\when('sanitize_text_field')->returnArg();

        self::assertSame([], exkluziv3d_sanitize_shipping_point_payload(['id' => '']));
        self::assertSame([], exkluziv3d_sanitize_shipping_point_payload(['courier' => 'foxpost']));
    }

    public function testSaveShippingPointToOrderStoresOrderMetaWhenPayloadValid(): void
    {
        $this->ensureLoaded();
        $_POST = [
            'kvikk_point_data' => '{"id":"123","courier":"foxpost","name":"Pont"}',
        ];

        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_key')->returnArg();
        Functions\when('absint')->alias(static fn($v): int => abs((int) $v));
        Functions\when('sanitize_text_field')->returnArg();
        Functions\expect('update_post_meta')
            ->once()
            ->with(77, '_selected_shipping_point', \Mockery::on(static fn($data): bool => is_array($data) && $data['id'] === '123' && $data['courier'] === 'foxpost'))
            ->andReturn(true);

        exkluziv3d_save_shipping_point_to_order(77);
        self::assertTrue(true);
    }

    public function testFinalSavePointStoresUserMetaWhenRequested(): void
    {
        $this->ensureLoaded();
        $_POST = [
            'selected_kvikk_point' => '{"id":"A1","courier":"mpl","name":"Pont"}',
            'save_point_to_account' => '1',
        ];

        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_key')->returnArg();
        Functions\when('absint')->alias(static fn($v): int => abs((int) $v));
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('is_user_logged_in')->justReturn(true);
        Functions\expect('update_post_meta')->once()->with(88, '_selected_shipping_point', \Mockery::type('array'))->andReturn(true);
        Functions\expect('get_current_user_id')->once()->andReturn(5);
        Functions\expect('get_user_meta')->once()->with(5, '_saved_shipping_points', true)->andReturn([]);
        Functions\expect('sanitize_title')->once()->with('mpl-A1')->andReturn('mpl-a1');
        Functions\expect('update_user_meta')
            ->once()
            ->with(5, '_saved_shipping_points', \Mockery::on(static fn($saved): bool => isset($saved['mpl-a1'])))
            ->andReturn(true);

        exkluziv3d_final_save_point(88);
        self::assertTrue(true);
    }
}

