<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

if (! class_exists('WP_Error')) {
    class WP_Error
    {
        public function __construct(
            private string $code = '',
            private string $message = '',
            private mixed $data = null
        ) {
        }

        public function get_error_code(): string
        {
            return $this->code;
        }

        public function get_error_message(): string
        {
            return $this->message;
        }
    }
}

if (! class_exists('WC_Order')) {
    class WC_Order
    {
        public function __construct(
            private int $id = 1,
            private string $paymentMethod = 'card',
            private float $total = 1000.0
        ) {
        }

        public function get_id(): int { return $this->id; }
        public function get_shipping_first_name(): string { return 'Teszt'; }
        public function get_shipping_last_name(): string { return 'User'; }
        public function get_billing_first_name(): string { return 'Teszt'; }
        public function get_billing_last_name(): string { return 'User'; }
        public function get_formatted_billing_full_name(): string { return 'Teszt User'; }
        public function get_billing_phone(): string { return '0612345678'; }
        public function get_billing_email(): string { return 'user@example.test'; }
        public function get_shipping_address_1(): string { return 'Teszt u. 1'; }
        public function get_shipping_city(): string { return 'Budapest'; }
        public function get_shipping_postcode(): string { return '1111'; }
        public function get_shipping_country(): string { return 'HU'; }
        public function get_billing_country(): string { return 'HU'; }
        public function get_order_number(): string { return (string) $this->id; }
        public function get_payment_method(): string { return $this->paymentMethod; }
        public function get_total(): float { return $this->total; }
        public function get_items(): array { return []; }
        public function add_order_note(string $note): void {}
    }
}

if (! function_exists('wp_json_encode')) {
    function wp_json_encode(mixed $value, int $flags = 0): string|false
    {
        return json_encode($value, $flags);
    }
}

final class KvikkLabelsTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_html_e')->alias(static function ($text): void { echo $text; });
        Functions\when('esc_html')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_key')->returnArg();
        Functions\when('absint')->alias(static fn($v): int => abs((int) $v));
        Functions\when('sanitize_title')->alias(static fn($v): string => strtolower(trim((string) $v)));
    }

    private function ensureLoaded(bool $withHookExpectations = false): void
    {
        if (function_exists('ex3d_kvikk_build_shipment_payload')) {
            return;
        }

        if ($withHookExpectations) {
            Functions\expect('add_action')->once()->with('admin_post_ex3d_kvikk_create_shipment', 'ex3d_kvikk_admin_handle_create_shipment')->andReturn(true);
            Functions\expect('add_action')->once()->with('woocommerce_order_status_processing', 'ex3d_kvikk_maybe_auto_create_shipment', 30, 1)->andReturn(true);
            Functions\expect('add_action')->once()->with('woocommerce_admin_order_data_after_order_details', 'ex3d_kvikk_render_order_buttons_in_main_panel')->andReturn(true);
            Functions\expect('add_action')->once()->with('add_meta_boxes', 'ex3d_kvikk_add_order_metabox')->andReturn(true);
        } else {
            Functions\when('add_action')->justReturn(true);
        }

        require dirname(__DIR__, 2) . '/inc/kvikk-labels.php';
    }

    public function testKvikkLabelsFileRegistersHooks(): void
    {
        $this->ensureLoaded(true);
        self::assertTrue(function_exists('ex3d_kvikk_create_shipment'));
    }

    public function testBuildShipmentPayloadRejectsInvalidOrder(): void
    {
        $this->ensureLoaded();
        $result = ex3d_kvikk_build_shipment_payload(new stdClass());
        self::assertInstanceOf(WP_Error::class, $result);
        self::assertSame('invalid_order', $result->get_error_code());
    }

    public function testBuildShipmentPayloadRejectsMissingPoint(): void
    {
        $this->ensureLoaded();
        $order = new WC_Order(10);
        Functions\expect('get_post_meta')->once()->with(10, '_selected_shipping_point', true)->andReturn([]);

        $result = ex3d_kvikk_build_shipment_payload($order);
        self::assertInstanceOf(WP_Error::class, $result);
        self::assertSame('missing_point', $result->get_error_code());
    }

    public function testBuildShipmentPayloadRejectsMissingContact(): void
    {
        $this->ensureLoaded();
        $order = new class(12) extends WC_Order {
            public function get_billing_phone(): string { return ''; }
            public function get_billing_email(): string { return ''; }
        };
        Functions\expect('get_post_meta')->once()->with(12, '_selected_shipping_point', true)->andReturn(['courier' => 'FoxPost']);

        $result = ex3d_kvikk_build_shipment_payload($order);
        self::assertInstanceOf(WP_Error::class, $result);
        self::assertSame('missing_contact', $result->get_error_code());
    }

    public function testBuildShipmentPayloadBuildsExpectedCoreFields(): void
    {
        $this->ensureLoaded();
        if (! defined('EX3D_KVIKK_SENDER_ID')) {
            define('EX3D_KVIKK_SENDER_ID', 'sender-1');
        }

        $order = new class(14, 'cod', 12345.67) extends WC_Order {};
        Functions\expect('get_post_meta')->once()->with(14, '_selected_shipping_point', true)->andReturn(['courier' => 'FoxPost', 'id' => 'P1']);

        $payload = ex3d_kvikk_build_shipment_payload($order);
        self::assertIsArray($payload);
        self::assertSame('foxpost', $payload['courier']);
        self::assertSame(14, (int) $payload['orderID']);
        self::assertSame(12346, $payload['cod']);
        self::assertSame(1000, $payload['parcels'][0]['weight']);
    }

    public function testCreateShipmentReturnsMissingApiKeyWhenHelperUnavailable(): void
    {
        $this->ensureLoaded();
        $order = new WC_Order(22);

        $result = ex3d_kvikk_create_shipment($order, ['x' => 1]);
        self::assertInstanceOf(WP_Error::class, $result);
        self::assertSame('missing_api_key', $result->get_error_code());
    }

    public function testCreateShipmentRejectsInvalidOrder(): void
    {
        $this->ensureLoaded();
        $result = ex3d_kvikk_create_shipment(new stdClass(), ['x' => 1]);
        self::assertInstanceOf(WP_Error::class, $result);
        self::assertSame('invalid_order', $result->get_error_code());
    }

    public function testOrderMetaboxRenderShowsMissingOrderMessage(): void
    {
        $this->ensureLoaded();
        $post = (object) ['ID' => 999];
        Functions\expect('current_user_can')->once()->with('manage_woocommerce')->andReturn(true);
        Functions\expect('wc_get_order')->once()->with(999)->andReturn(null);

        ob_start();
        ex3d_kvikk_order_metabox_render($post);
        $html = (string) ob_get_clean();

        self::assertStringContainsString('A rendelés nem található.', $html);
    }
}

