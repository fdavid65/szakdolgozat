<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery;
use PHPUnit\Framework\TestCase;
use WCSzamlazzAuto\Admin\SettingsPage;
use WCSzamlazzAuto\Billing\InvoiceGenerator;
use WCSzamlazzAuto\Plugin;

class PluginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        Mockery::close();
        parent::tearDown();
    }

    public function testRegisterAddsHooks(): void
    {
        Functions\expect('add_action')->times(4);
        Functions\expect('add_filter')
            ->once()
            ->with('post_class', Mockery::type('array'), 10, 3);

        $settingsPage = Mockery::mock(SettingsPage::class);
        $invoiceGenerator = Mockery::mock(InvoiceGenerator::class);

        $plugin = new Plugin($settingsPage, $invoiceGenerator);
        $plugin->register();

        self::assertTrue(true);
    }

    public function testAddOrderRowClassDoesNotThrowWhenCssClassIsArray(): void
    {
        Functions\expect('is_admin')->once()->andReturn(true);
        Functions\expect('absint')->once()->with(254)->andReturn(254);
        Functions\expect('get_post_type')->once()->with(254)->andReturn('shop_order');
        Functions\expect('get_post_meta')->once()->with(254, '_szamlazz_invoice_limit_reached', true)->andReturn(false);
        Functions\expect('get_post_meta')->once()->with(254, '_szamlazz_invoice_suspended', true)->andReturn(false);

        $plugin = new Plugin(Mockery::mock(SettingsPage::class), Mockery::mock(InvoiceGenerator::class));
        $classes = $plugin->addOrderRowClass(['existing'], ['css-from-core'], 254);

        self::assertSame(['existing'], $classes);
    }

    public function testAddOrderRowClassDoesNothingOnFrontend(): void
    {
        Functions\expect('is_admin')->once()->andReturn(false);

        $plugin = new Plugin(Mockery::mock(SettingsPage::class), Mockery::mock(InvoiceGenerator::class));
        $classes = $plugin->addOrderRowClass(['existing'], '', 254);

        self::assertSame(['existing'], $classes);
    }

    public function testAddOrderRowClassDoesNothingWithInvalidPostIdInAdmin(): void
    {
        Functions\expect('is_admin')->once()->andReturn(true);
        Functions\expect('absint')->once()->with(0)->andReturn(0);

        $plugin = new Plugin(Mockery::mock(SettingsPage::class), Mockery::mock(InvoiceGenerator::class));
        $classes = $plugin->addOrderRowClass(['existing'], '', 0);

        self::assertSame(['existing'], $classes);
    }

    public function testAddOrderRowClassDoesNothingForNonShopOrderType(): void
    {
        Functions\expect('is_admin')->once()->andReturn(true);
        Functions\expect('absint')->once()->with(123)->andReturn(123);
        Functions\expect('get_post_type')->once()->with(123)->andReturn('post');

        $plugin = new Plugin(Mockery::mock(SettingsPage::class), Mockery::mock(InvoiceGenerator::class));
        $classes = $plugin->addOrderRowClass(['existing'], '', 123);

        self::assertSame(['existing'], $classes);
    }

    public function testAddOrderRowClassAddsLimitReachedClassForShopOrder(): void
    {
        Functions\expect('is_admin')->once()->andReturn(true);
        Functions\expect('absint')->once()->with(301)->andReturn(301);
        Functions\expect('get_post_type')->once()->with(301)->andReturn('shop_order');
        Functions\expect('get_post_meta')->once()->with(301, '_szamlazz_invoice_limit_reached', true)->andReturn(true);
        Functions\expect('get_post_meta')->once()->with(301, '_szamlazz_invoice_suspended', true)->andReturn(false);

        $plugin = new Plugin(Mockery::mock(SettingsPage::class), Mockery::mock(InvoiceGenerator::class));
        $classes = $plugin->addOrderRowClass(['existing'], '', 301);

        self::assertSame(['existing', 'szamlazz-limit-reached'], $classes);
    }

    public function testAddOrderRowClassAddsSuspendedClassForShopOrder(): void
    {
        Functions\expect('is_admin')->once()->andReturn(true);
        Functions\expect('absint')->once()->with(302)->andReturn(302);
        Functions\expect('get_post_type')->once()->with(302)->andReturn('shop_order');
        Functions\expect('get_post_meta')->once()->with(302, '_szamlazz_invoice_limit_reached', true)->andReturn(false);
        Functions\expect('get_post_meta')->once()->with(302, '_szamlazz_invoice_suspended', true)->andReturn(true);

        $plugin = new Plugin(Mockery::mock(SettingsPage::class), Mockery::mock(InvoiceGenerator::class));
        $classes = $plugin->addOrderRowClass(['existing'], '', 302);

        self::assertSame(['existing', 'szamlazz-suspended'], $classes);
    }

    public function testAddOrderRowClassHandlesWpPostObjectAsPostId(): void
    {
        Functions\expect('is_admin')->once()->andReturn(true);
        Functions\expect('absint')->once()->with(401)->andReturn(401);
        Functions\expect('get_post_type')->once()->with(401)->andReturn('shop_order');
        Functions\expect('get_post_meta')->once()->with(401, '_szamlazz_invoice_limit_reached', true)->andReturn(false);
        Functions\expect('get_post_meta')->once()->with(401, '_szamlazz_invoice_suspended', true)->andReturn(true);

        $post = new \WP_Post(401);
        $plugin = new Plugin(Mockery::mock(SettingsPage::class), Mockery::mock(InvoiceGenerator::class));
        $classes = $plugin->addOrderRowClass(['existing'], '', $post);

        self::assertSame(['existing', 'szamlazz-suspended'], $classes);
    }

    public function testAddOrderRowClassFallsBackToGlobalPostWhenPostIdMissing(): void
    {
        Functions\expect('is_admin')->once()->andReturn(true);
        Functions\expect('absint')->once()->with(402)->andReturn(402);
        Functions\expect('get_post_type')->once()->with(402)->andReturn('shop_order');
        Functions\expect('get_post_meta')->once()->with(402, '_szamlazz_invoice_limit_reached', true)->andReturn(true);
        Functions\expect('get_post_meta')->once()->with(402, '_szamlazz_invoice_suspended', true)->andReturn(false);

        global $post;
        $originalPost = $post ?? null;
        $post = new \WP_Post(402);

        try {
            $plugin = new Plugin(Mockery::mock(SettingsPage::class), Mockery::mock(InvoiceGenerator::class));
            $classes = $plugin->addOrderRowClass(['existing'], '', 0);
            self::assertSame(['existing', 'szamlazz-limit-reached'], $classes);
        } finally {
            $post = $originalPost;
        }
    }
}
