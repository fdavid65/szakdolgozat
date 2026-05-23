<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

if (! class_exists('WC_Product')) {
    class WC_Product
    {
        public function __construct(
            private int $id,
            private string $slug = 'test-product'
        ) {
        }

        public function get_id(): int
        {
            return $this->id;
        }

        public function get_slug(): string
        {
            return $this->slug;
        }
    }
}

final class CustomProductFieldsTest extends BaseTestCase
{
    private function ensureLoaded(): void
    {
        if (function_exists('ex3d_customizable_cta_defaults')) {
            return;
        }

        Functions\when('add_action')->justReturn(true);
        Functions\when('add_filter')->justReturn(true);
        Functions\when('__')->returnArg();
        require dirname(__DIR__, 2) . '/inc/feature-custom-product-fields.php';
    }

    public function testCustomProductFieldsFileCanBeLoaded(): void
    {
        $this->ensureLoaded();
        self::assertTrue(function_exists('ex3d_product_has_customization'));
        self::assertTrue(function_exists('ex3d_render_customizable_variant_cta'));
    }

    public function testCtaDefaultsContainExpectedTexts(): void
    {
        $this->ensureLoaded();
        $defaults = ex3d_customizable_cta_defaults();

        self::assertSame('Készítsd el a sajátodat.', $defaults['title']);
        self::assertArrayHasKey('description', $defaults);
        self::assertArrayHasKey('button', $defaults);
    }

    public function testProductHasCustomizationReturnsFalseForInvalidProduct(): void
    {
        $this->ensureLoaded();
        self::assertFalse(ex3d_product_has_customization(new stdClass()));
    }

    public function testProductHasCustomizationTrueWhenCustomFieldsExist(): void
    {
        $this->ensureLoaded();
        $product = new WC_Product(10);

        Functions\expect('get_post_meta')->once()->with(10, '_ex3d_custom_fields', true)->andReturn([['label' => 'nev']]);
        Functions\expect('get_post_meta')->once()->with(10, '_enable_custom_upload', true)->andReturn('no');

        self::assertTrue(ex3d_product_has_customization($product));
    }

    public function testProductHasCustomizationTrueWhenUploadEnabled(): void
    {
        $this->ensureLoaded();
        $product = new WC_Product(11);

        Functions\expect('get_post_meta')->once()->with(11, '_ex3d_custom_fields', true)->andReturn([]);
        Functions\expect('get_post_meta')->once()->with(11, '_enable_custom_upload', true)->andReturn('yes');

        self::assertTrue(ex3d_product_has_customization($product));
    }

    public function testProductHasCustomizationResolvesNumericProductId(): void
    {
        $this->ensureLoaded();
        $product = new WC_Product(12);
        Functions\expect('wc_get_product')->once()->with(12)->andReturn($product);
        Functions\expect('get_post_meta')->once()->with(12, '_ex3d_custom_fields', true)->andReturn([]);
        Functions\expect('get_post_meta')->once()->with(12, '_enable_custom_upload', true)->andReturn('no');

        self::assertFalse(ex3d_product_has_customization(12));
    }
}

