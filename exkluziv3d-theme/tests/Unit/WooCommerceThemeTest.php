<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

if (! class_exists('WC_Product')) {
    class WC_Product
    {
        public function __construct(private int $id = 1)
        {
        }

        public function get_id(): int
        {
            return $this->id;
        }
    }
}

final class WooCommerceThemeTest extends BaseTestCase
{
    private function ensureLoaded(): void
    {
        if (function_exists('exkluziv3d_product_loop_start')) {
            return;
        }

        Functions\when('add_action')->justReturn(true);
        Functions\when('add_filter')->justReturn(true);
        Functions\when('remove_action')->justReturn(true);
        Functions\when('remove_filter')->justReturn(true);
        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_attr_e')->justReturn(null);
        Functions\when('esc_html_e')->justReturn(null);
        Functions\when('is_checkout')->justReturn(false);
        Functions\when('is_wc_endpoint_url')->justReturn(false);
        Functions\when('wc_get_var')->justReturn('');
        Functions\when('wp_verify_nonce')->justReturn(false);

        require dirname(__DIR__, 2) . '/inc/woocommerce.php';
    }

    public function testWooCommerceThemeFileCanBeLoaded(): void
    {
        $this->ensureLoaded();
        self::assertTrue(function_exists('exkluziv3d_product_loop_start'));
        self::assertTrue(function_exists('ex3d_loop_add_to_cart_link_for_customizable'));
    }

    public function testProductLoopHelpersReturnExpectedMarkupAndColumns(): void
    {
        $this->ensureLoaded();
        self::assertSame('<ul class="products row list-unstyled g-4 gx-lg-4">', exkluziv3d_product_loop_start());
        self::assertSame('</ul>', exkluziv3d_product_loop_end());
        self::assertSame(3, exkluziv3d_loop_shop_columns());
    }

    public function testLoopAddToCartArgsAppendsBootstrapClasses(): void
    {
        $this->ensureLoaded();
        $args = ['class' => 'button'];
        $result = exkluziv3d_loop_add_to_cart_args($args, new WC_Product(2));

        self::assertStringContainsString('btn btn-primary', $result['class']);
        self::assertStringContainsString('w-100', $result['class']);
    }

    public function testCustomizableLoopLinkReturnsOriginalWhenNotCustomizable(): void
    {
        $this->ensureLoaded();
        Functions\expect('get_post_meta')->once()->with(4, '_ex3d_custom_fields', true)->andReturn([]);
        Functions\expect('get_post_meta')->once()->with(4, '_enable_custom_upload', true)->andReturn('no');

        $button = '<a class="button">Kosarba</a>';
        $result = ex3d_loop_add_to_cart_link_for_customizable($button, new WC_Product(4), ['class' => 'button add_to_cart_button']);
        self::assertSame($button, $result);
    }

    public function testCustomizableLoopLinkBuildsPersonalizeButton(): void
    {
        $this->ensureLoaded();
        Functions\expect('get_post_meta')->once()->with(5, '_ex3d_custom_fields', true)->andReturn([['label' => 'Nev']]);
        Functions\expect('get_post_meta')->once()->with(5, '_enable_custom_upload', true)->andReturn('no');

        Functions\expect('get_permalink')->once()->with(5)->andReturn('https://example.test/p/5');
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_attr')->returnArg();
        Functions\when('esc_html__')->justReturn('Személyre szabom');

        $result = ex3d_loop_add_to_cart_link_for_customizable(
            '<a>old</a>',
            new WC_Product(5),
            ['class' => 'button ajax_add_to_cart add_to_cart_button']
        );

        self::assertStringContainsString('https://example.test/p/5', $result);
        self::assertStringContainsString('Személyre szabom', $result);
        self::assertStringNotContainsString('ajax_add_to_cart', $result);
    }

    public function testSelectedPointParserReturnsNullOrArray(): void
    {
        $this->ensureLoaded();
        Functions\when('wp_unslash')->returnArg();

        self::assertNull(ex3d_get_selected_point_from_post_data(''));
        self::assertNull(ex3d_get_selected_point_from_post_data('payment_method=cod'));

        $point = ex3d_get_selected_point_from_post_data('selected_kvikk_point=%7B%22id%22%3A%221%22%7D');
        self::assertIsArray($point);
        self::assertSame('1', $point['id']);
    }

    public function testPasswordHintReturnsThemeSpecificText(): void
    {
        $this->ensureLoaded();
        Functions\when('__')->returnArg();
        $hint = ex3d_password_hint('old hint');
        self::assertStringContainsString('12 karakteres', $hint);
    }
}

