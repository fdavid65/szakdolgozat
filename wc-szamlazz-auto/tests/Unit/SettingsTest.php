<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use WCSzamlazzAuto\Admin\Settings;

class SettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testDefaultsAreCorrect(): void
    {
        Functions\expect('get_option')->once()->with(Settings::OPTION_NAME, [])->andReturn([]);
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_email')->returnArg();

        $settings = new Settings();
        $all = $settings->getAll();

        self::assertSame(50, $all['monthly_limit']);
        self::assertSame('aam', $all['tax_mode']);
        self::assertSame('no', $all['sandbox_mode']);
        self::assertSame('no', $all['notification_enabled']);
        self::assertSame('no', $all['manual_suspend']);
        self::assertSame('', $all['api_key']);
    }

    public function testSanitizeRejectsInvalidLimitAndTaxMode(): void
    {
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_email')->returnArg();
        $settings = new Settings();
        $sanitized = $settings->sanitize(['monthly_limit' => 12, 'tax_mode' => 'bad']);
        self::assertSame(50, $sanitized['monthly_limit']);
        self::assertSame('aam', $sanitized['tax_mode']);
    }

    public function testCheckboxValuesHandledConsistently(): void
    {
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_email')->returnArg();
        $settings = new Settings();
        $sanitized = $settings->sanitize(['sandbox_mode' => true, 'notification_enabled' => 'yes', 'manual_suspend' => 'on']);
        self::assertSame('yes', $sanitized['sandbox_mode']);
        self::assertSame('yes', $sanitized['notification_enabled']);
        self::assertSame('yes', $sanitized['manual_suspend']);
    }

    public function testApiKeyIsSanitized(): void
    {
        Functions\expect('sanitize_text_field')->once()->with('  key  ')->andReturn('key');
        Functions\when('sanitize_email')->returnArg();
        $settings = new Settings();
        $sanitized = $settings->sanitize(['api_key' => '  key  ']);
        self::assertSame('key', $sanitized['api_key']);
    }
}
