<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery;
use PHPUnit\Framework\TestCase;
use WCSzamlazzAuto\Admin\Settings;
use WCSzamlazzAuto\Limits\MonthlyApiLimit;
use WCSzamlazzAuto\Support\DateProvider;

class MonthlyApiLimitTest extends TestCase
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

    public function testMonthKeyIsBuiltCorrectly(): void
    {
        $settings = Mockery::mock(Settings::class);
        $dateProvider = Mockery::mock(DateProvider::class);
        $dateProvider->shouldReceive('now')->with('Y-m')->andReturn('2026-05');

        $limit = new MonthlyApiLimit($settings, $dateProvider);
        self::assertSame('2026-05', $limit->getCurrentMonthKey());
    }

    public function testGetCountDefaultZero(): void
    {
        $settings = Mockery::mock(Settings::class);
        $dateProvider = Mockery::mock(DateProvider::class);
        $dateProvider->shouldReceive('now')->andReturn('2026-05');
        Functions\expect('get_option')->once()->with('szamlazz_api_call_count_2026-05', 0)->andReturn(0);

        $limit = new MonthlyApiLimit($settings, $dateProvider);
        self::assertSame(0, $limit->getCount());
    }

    public function testReachedChecksCountVsLimit(): void
    {
        $settings = Mockery::mock(Settings::class);
        $settings->shouldReceive('getAll')->andReturn(['monthly_limit' => 50]);
        $dateProvider = Mockery::mock(DateProvider::class);
        $dateProvider->shouldReceive('now')->andReturn('2026-05');
        Functions\expect('get_option')->once()->with('szamlazz_api_call_count_2026-05', 0)->andReturn(49);

        $limit = new MonthlyApiLimit($settings, $dateProvider);
        self::assertFalse($limit->isReached());
    }

    public function testReachedTrueAtBoundary(): void
    {
        $settings = Mockery::mock(Settings::class);
        $settings->shouldReceive('getAll')->andReturn(['monthly_limit' => 50]);
        $dateProvider = Mockery::mock(DateProvider::class);
        $dateProvider->shouldReceive('now')->andReturn('2026-05');
        Functions\expect('get_option')->once()->with('szamlazz_api_call_count_2026-05', 0)->andReturn(50);

        $limit = new MonthlyApiLimit($settings, $dateProvider);
        self::assertTrue($limit->isReached());
    }

    public function testIncrementUpdatesOption(): void
    {
        $settings = Mockery::mock(Settings::class);
        $dateProvider = Mockery::mock(DateProvider::class);
        $dateProvider->shouldReceive('now')->times(2)->andReturn('2026-05');
        Functions\expect('get_option')->once()->with('szamlazz_api_call_count_2026-05', 0)->andReturn(9);
        Functions\expect('update_option')->once()->with('szamlazz_api_call_count_2026-05', 10)->andReturnTrue();

        $limit = new MonthlyApiLimit($settings, $dateProvider);
        $limit->increment();
        self::assertTrue(true);
    }

    public function testAlertFlagWorks(): void
    {
        $settings = Mockery::mock(Settings::class);
        $dateProvider = Mockery::mock(DateProvider::class);
        $dateProvider->shouldReceive('now')->times(2)->andReturn('2026-05');
        Functions\expect('get_option')->once()->with('szamlazz_limit_alert_sent_2026-05', false)->andReturn(false);
        Functions\expect('update_option')->once()->with('szamlazz_limit_alert_sent_2026-05', true)->andReturnTrue();

        $limit = new MonthlyApiLimit($settings, $dateProvider);
        self::assertFalse($limit->wasAlertSent());
        $limit->markAlertSent();
        self::assertTrue(true);
    }
}
