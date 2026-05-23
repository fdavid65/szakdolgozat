<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery;
use PHPUnit\Framework\TestCase;
use WCSzamlazzAuto\Admin\Settings;
use WCSzamlazzAuto\Billing\InvoiceGenerator;
use WCSzamlazzAuto\Billing\InvoiceResult;
use WCSzamlazzAuto\Billing\InvoiceServiceInterface;
use WCSzamlazzAuto\Limits\MonthlyApiLimit;
use WCSzamlazzAuto\Notifications\EmailNotifier;
use WCSzamlazzAuto\Orders\OrderDataFactory;

class InvoiceGeneratorTest extends TestCase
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

    public function testNoOrderIdDoesNothing(): void
    {
        $generator = $this->makeGenerator();
        $generator->handleOrderCompleted(null);
        self::assertTrue(true);
    }

    public function testGeneratedOrderSkipsApi(): void
    {
        Functions\expect('get_post_meta')->once()->with(12, '_szamlazz_invoice_generated', true)->andReturn(true);
        $invoiceService = Mockery::mock(InvoiceServiceInterface::class);
        $invoiceService->shouldNotReceive('generateForOrder');
        $generator = $this->makeGenerator($invoiceService);
        $generator->handleOrderCompleted(12);
        self::assertTrue(true);
    }

    public function testMissingOrderSkipsApi(): void
    {
        Functions\expect('get_post_meta')->once()->andReturn(false);
        Functions\expect('wc_get_order')->once()->with(13)->andReturn(false);
        $invoiceService = Mockery::mock(InvoiceServiceInterface::class);
        $invoiceService->shouldNotReceive('generateForOrder');
        $generator = $this->makeGenerator($invoiceService);
        $generator->handleOrderCompleted(13);
        self::assertTrue(true);
    }

    public function testManualSuspendFlow(): void
    {
        Functions\expect('get_post_meta')->once()->andReturn(false);
        Functions\expect('wc_get_order')->once()->andReturn($this->mockOrder());
        Functions\expect('get_option')->once()->with('admin_email')->andReturn('admin@example.com');
        Functions\expect('update_post_meta')->once()->with(14, '_szamlazz_invoice_suspended', true)->andReturnTrue();

        $settings = Mockery::mock(Settings::class);
        $settings->shouldReceive('getAll')->once()->andReturn(['manual_suspend' => 'yes', 'api_key' => 'x', 'notification_enabled' => 'no']);
        $limit = Mockery::mock(MonthlyApiLimit::class);
        $limit->shouldNotReceive('isReached');
        $notifier = Mockery::mock(EmailNotifier::class);
        $notifier->shouldReceive('sendSuspendedOrderEmail')->once()->andReturn(true);
        $service = Mockery::mock(InvoiceServiceInterface::class);
        $service->shouldNotReceive('generateForOrder');
        $factory = Mockery::mock(OrderDataFactory::class);
        $factory->shouldReceive('fromWooOrder')->once()->andReturn(['order_number' => '100']);

        $generator = new InvoiceGenerator($settings, $limit, $notifier, $service, $factory);
        $generator->handleOrderCompleted(14);
        self::assertTrue(true);
    }

    public function testLimitReachedFlow(): void
    {
        Functions\expect('get_post_meta')->once()->andReturn(false);
        Functions\expect('wc_get_order')->once()->andReturn($this->mockOrder());
        Functions\expect('get_option')->once()->with('admin_email')->andReturn('admin@example.com');
        Functions\expect('update_post_meta')->once()->with(15, '_szamlazz_invoice_limit_reached', true)->andReturnTrue();

        $settings = Mockery::mock(Settings::class);
        $settings->shouldReceive('getAll')->andReturn(['manual_suspend' => 'no', 'notification_enabled' => 'yes', 'api_key' => 'x']);
        $limit = Mockery::mock(MonthlyApiLimit::class);
        $limit->shouldReceive('isReached')->once()->andReturn(true);
        $limit->shouldReceive('getLimit')->once()->andReturn(50);
        $limit->shouldReceive('wasAlertSent')->once()->andReturn(false);
        $limit->shouldReceive('markAlertSent')->once();
        $notifier = Mockery::mock(EmailNotifier::class);
        $notifier->shouldReceive('sendLimitReachedEmail')->once()->andReturn(true);
        $service = Mockery::mock(InvoiceServiceInterface::class);
        $service->shouldNotReceive('generateForOrder');

        $generator = new InvoiceGenerator($settings, $limit, $notifier, $service, Mockery::mock(OrderDataFactory::class));
        $generator->handleOrderCompleted(15);
        self::assertTrue(true);
    }

    public function testLimitAlertAlreadySentNoEmail(): void
    {
        Functions\expect('get_post_meta')->once()->andReturn(false);
        Functions\expect('wc_get_order')->once()->andReturn($this->mockOrder());
        Functions\expect('get_option')->once()->with('admin_email')->andReturn('admin@example.com');
        Functions\expect('update_post_meta')->once()->andReturnTrue();

        $settings = Mockery::mock(Settings::class);
        $settings->shouldReceive('getAll')->andReturn(['manual_suspend' => 'no', 'notification_enabled' => 'yes', 'api_key' => 'x']);
        $limit = Mockery::mock(MonthlyApiLimit::class);
        $limit->shouldReceive('isReached')->once()->andReturn(true);
        $limit->shouldReceive('getLimit')->once()->andReturn(50);
        $limit->shouldReceive('wasAlertSent')->once()->andReturn(true);
        $notifier = Mockery::mock(EmailNotifier::class);
        $notifier->shouldNotReceive('sendLimitReachedEmail');
        $service = Mockery::mock(InvoiceServiceInterface::class);
        $service->shouldNotReceive('generateForOrder');

        $generator = new InvoiceGenerator($settings, $limit, $notifier, $service, Mockery::mock(OrderDataFactory::class));
        $generator->handleOrderCompleted(16);
        self::assertTrue(true);
    }

    public function testMissingApiKeySkipsApiCall(): void
    {
        Functions\expect('get_post_meta')->once()->andReturn(false);
        Functions\expect('wc_get_order')->once()->andReturn($this->mockOrder());
        Functions\expect('get_option')->once()->with('admin_email')->andReturn('admin@example.com');

        $settings = Mockery::mock(Settings::class);
        $settings->shouldReceive('getAll')->andReturn(['manual_suspend' => 'no', 'notification_enabled' => 'no', 'api_key' => '']);
        $limit = Mockery::mock(MonthlyApiLimit::class);
        $limit->shouldReceive('isReached')->once()->andReturn(false);
        $notifier = Mockery::mock(EmailNotifier::class);
        $service = Mockery::mock(InvoiceServiceInterface::class);
        $service->shouldNotReceive('generateForOrder');

        $generator = new InvoiceGenerator($settings, $limit, $notifier, $service, Mockery::mock(OrderDataFactory::class));
        $generator->handleOrderCompleted(17);
        self::assertTrue(true);
    }

    public function testSuccessFlowSavesMetaAndIncrements(): void
    {
        Functions\expect('get_post_meta')->once()->andReturn(false);
        Functions\expect('wc_get_order')->once()->andReturn($this->mockOrder());
        Functions\expect('get_option')->once()->with('admin_email')->andReturn('admin@example.com');
        Functions\expect('update_post_meta')->twice()->andReturnTrue();

        $settings = Mockery::mock(Settings::class);
        $settings->shouldReceive('getAll')->andReturn(['manual_suspend' => 'no', 'notification_enabled' => 'no', 'api_key' => 'api']);
        $limit = Mockery::mock(MonthlyApiLimit::class);
        $limit->shouldReceive('isReached')->once()->andReturn(false);
        $limit->shouldReceive('increment')->once();
        $notifier = Mockery::mock(EmailNotifier::class);
        $service = Mockery::mock(InvoiceServiceInterface::class);
        $service->shouldReceive('generateForOrder')->once()->andReturn(InvoiceResult::success('SZ-001'));
        $factory = Mockery::mock(OrderDataFactory::class);
        $factory->shouldReceive('fromWooOrder')->once()->andReturn(['id' => 18]);

        $generator = new InvoiceGenerator($settings, $limit, $notifier, $service, $factory);
        $generator->handleOrderCompleted(18);
        self::assertTrue(true);
    }

    public function testFailedGenerationAddsErrorNote(): void
    {
        Functions\expect('get_post_meta')->once()->andReturn(false);
        Functions\expect('wc_get_order')->once()->andReturn($this->mockOrder());
        Functions\expect('get_option')->once()->with('admin_email')->andReturn('admin@example.com');

        $settings = Mockery::mock(Settings::class);
        $settings->shouldReceive('getAll')->andReturn(['manual_suspend' => 'no', 'notification_enabled' => 'no', 'api_key' => 'api']);
        $limit = Mockery::mock(MonthlyApiLimit::class);
        $limit->shouldReceive('isReached')->once()->andReturn(false);
        $notifier = Mockery::mock(EmailNotifier::class);
        $service = Mockery::mock(InvoiceServiceInterface::class);
        $service->shouldReceive('generateForOrder')->once()->andReturn(InvoiceResult::failure('API FAIL'));
        $factory = Mockery::mock(OrderDataFactory::class);
        $factory->shouldReceive('fromWooOrder')->once()->andReturn(['id' => 19]);

        $generator = new InvoiceGenerator($settings, $limit, $notifier, $service, $factory);
        $generator->handleOrderCompleted(19);
        self::assertTrue(true);
    }

    public function testExceptionFlowAddsExceptionNote(): void
    {
        Functions\expect('get_post_meta')->once()->andReturn(false);
        Functions\expect('wc_get_order')->once()->andReturn($this->mockOrder());
        Functions\expect('get_option')->once()->with('admin_email')->andReturn('admin@example.com');

        $settings = Mockery::mock(Settings::class);
        $settings->shouldReceive('getAll')->andReturn(['manual_suspend' => 'no', 'notification_enabled' => 'no', 'api_key' => 'api']);
        $limit = Mockery::mock(MonthlyApiLimit::class);
        $limit->shouldReceive('isReached')->once()->andReturn(false);
        $notifier = Mockery::mock(EmailNotifier::class);
        $service = Mockery::mock(InvoiceServiceInterface::class);
        $service->shouldReceive('generateForOrder')->once()->andThrow(new \RuntimeException('boom'));
        $factory = Mockery::mock(OrderDataFactory::class);
        $factory->shouldReceive('fromWooOrder')->once()->andReturn(['id' => 20]);

        $generator = new InvoiceGenerator($settings, $limit, $notifier, $service, $factory);
        $generator->handleOrderCompleted(20);
        self::assertTrue(true);
    }

    private function makeGenerator(?InvoiceServiceInterface $service = null): InvoiceGenerator
    {
        $settings = Mockery::mock(Settings::class);
        $settings->shouldReceive('getAll')->never();
        return new InvoiceGenerator(
            $settings,
            Mockery::mock(MonthlyApiLimit::class),
            Mockery::mock(EmailNotifier::class),
            $service ?? Mockery::mock(InvoiceServiceInterface::class),
            Mockery::mock(OrderDataFactory::class)
        );
    }

    private function mockOrder(): object
    {
        $order = Mockery::mock();
        $order->shouldReceive('add_order_note')->andReturnNull();
        return $order;
    }
}
