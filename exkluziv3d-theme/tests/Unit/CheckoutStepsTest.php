<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class CheckoutStepsTest extends BaseTestCase
{
    private function ensureLoaded(): void
    {
        if (function_exists('exkluziv3d_bootstrap_checkout_fields_hook')) {
            return;
        }

        Functions\when('add_action')->justReturn(true);
        Functions\when('add_filter')->justReturn(true);
        Functions\when('esc_html_e')->justReturn(null);

        require dirname(__DIR__, 2) . '/inc/checkout-steps.php';
    }

    public function testCheckoutStepsFileCanBeLoaded(): void
    {
        $this->ensureLoaded();
        self::assertTrue(function_exists('exkluziv3d_checkout_header_and_progress'));
        self::assertTrue(function_exists('exkluziv3d_bootstrap_checkout_fields_hook'));
    }

    public function testCheckoutHeaderReturnsEarlyOnOrderReceivedEndpoint(): void
    {
        $this->ensureLoaded();
        Functions\expect('is_wc_endpoint_url')->once()->with('order-received')->andReturn(true);

        ob_start();
        exkluziv3d_checkout_header_and_progress();
        $html = (string) ob_get_clean();

        self::assertSame('', $html);
    }

    public function testCheckoutHeaderRendersProgressMarkup(): void
    {
        $this->ensureLoaded();
        Functions\expect('is_wc_endpoint_url')->once()->with('order-received')->andReturn(false);
        Functions\when('esc_html_e')->alias(static function (string $text): void {
            echo $text;
        });

        ob_start();
        exkluziv3d_checkout_header_and_progress();
        $html = (string) ob_get_clean();

        self::assertStringContainsString('checkout-progress-bar', $html);
        self::assertStringContainsString('data-step="1"', $html);
        self::assertStringContainsString('Pénztár', $html);
    }

    public function testCheckoutStepContainersRenderExpectedIds(): void
    {
        $this->ensureLoaded();

        ob_start();
        exkluziv3d_add_step_containers();
        $html = (string) ob_get_clean();

        self::assertStringContainsString('id="step-2"', $html);
        self::assertStringContainsString('id="step-3"', $html);
        self::assertStringContainsString('payment-wrapper', $html);
    }

    public function testBootstrapCheckoutFieldsHookAddsBootstrapClasses(): void
    {
        $this->ensureLoaded();

        $fields = [
            'billing' => [
                'billing_first_name' => [
                    'class' => [],
                ],
            ],
        ];

        $result = exkluziv3d_bootstrap_checkout_fields_hook($fields);

        self::assertContains('form-control form-control-lg', $result['billing']['billing_first_name']['input_class']);
        self::assertContains('form-label fw-bold', $result['billing']['billing_first_name']['label_class']);
        self::assertContains('form-group mb-4', $result['billing']['billing_first_name']['class']);
    }
}

