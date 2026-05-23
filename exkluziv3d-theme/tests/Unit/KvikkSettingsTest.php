<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class KvikkSettingsTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_html_e')->justReturn(null);
        Functions\when('esc_attr')->returnArg();
        Functions\when('esc_html')->returnArg();
        Functions\when('checked')->justReturn(null);
    }

    private function ensureLoadedWithHookExpectations(bool $withExpectations = false): void
    {
        if (function_exists('ex3d_kvikk_get_settings')) {
            return;
        }

        if ($withExpectations) {
            Functions\expect('add_action')->once()->with('admin_menu', 'ex3d_kvikk_add_admin_menu')->andReturn(true);
            Functions\expect('add_action')->once()->with('admin_init', 'ex3d_kvikk_settings_init')->andReturn(true);
        } else {
            Functions\when('add_action')->justReturn(true);
        }

        require dirname(__DIR__, 2) . '/inc/kvikk-settings.php';
    }

    public function testKvikkSettingsFileRegistersAdminHooks(): void
    {
        $this->ensureLoadedWithHookExpectations(true);
        self::assertTrue(function_exists('ex3d_kvikk_settings_init'));
    }

    public function testSettingsInitRegistersSettingSectionAndFields(): void
    {
        $this->ensureLoadedWithHookExpectations();

        Functions\expect('register_setting')->once()->with('ex3d-kvikk-settings', 'ex3d_kvikk_settings')->andReturn(true);
        Functions\expect('add_settings_section')->once()->with('ex3d_kvikk_section_main', 'Kvikk API és működés', '__return_false', 'ex3d-kvikk-settings')->andReturn(true);
        Functions\expect('add_settings_field')->times(5)->andReturn(true);

        ex3d_kvikk_settings_init();
        self::assertTrue(true);
    }

    public function testGetSettingsReturnsDefaultsWhenOptionMissing(): void
    {
        $this->ensureLoadedWithHookExpectations();
        Functions\expect('get_option')->once()->with('ex3d_kvikk_settings', [])->andReturn([]);

        $settings = ex3d_kvikk_get_settings();
        self::assertSame('live', $settings['env']);
        self::assertSame('manual', $settings['auto_mode']);
        self::assertSame(500, $settings['cod_fee']);
        self::assertSame(1490, $settings['shipping_prices']['foxpost']);
    }

    public function testGetSettingsMergesShippingPricesWithDefaults(): void
    {
        $this->ensureLoadedWithHookExpectations();
        Functions\expect('get_option')
            ->once()
            ->with('ex3d_kvikk_settings', [])
            ->andReturn([
                'shipping_prices' => ['foxpost' => 2000],
                'env' => 'sandbox',
            ]);

        $settings = ex3d_kvikk_get_settings();
        self::assertSame('sandbox', $settings['env']);
        self::assertSame(2000, $settings['shipping_prices']['foxpost']);
        self::assertSame(1490, $settings['shipping_prices']['mpl']);
    }

    public function testApiKeyFieldRendersPasswordInput(): void
    {
        $this->ensureLoadedWithHookExpectations();
        Functions\expect('get_option')->once()->andReturn(['api_key' => 'secret']);

        ob_start();
        ex3d_kvikk_field_api_key_cb();
        $html = (string) ob_get_clean();

        self::assertStringContainsString('type="password"', $html);
        self::assertStringContainsString('name="ex3d_kvikk_settings[api_key]"', $html);
    }

    public function testSettingsPageReturnsEarlyWithoutCapability(): void
    {
        $this->ensureLoadedWithHookExpectations();
        Functions\expect('current_user_can')->once()->with('manage_woocommerce')->andReturn(false);

        ob_start();
        ex3d_kvikk_settings_page_html();
        $html = (string) ob_get_clean();

        self::assertSame('', $html);
    }
}

