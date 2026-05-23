<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use WCSzamlazzAuto\Notifications\EmailNotifier;

class EmailNotifierTest extends TestCase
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

    public function testLimitEmailCallsWpMail(): void
    {
        Functions\expect('wp_mail')
            ->once()
            ->with('admin@example.com', \Mockery::type('string'), \Mockery::type('string'))
            ->andReturn(true);

        $notifier = new EmailNotifier();
        self::assertTrue($notifier->sendLimitReachedEmail('admin@example.com', 50));
    }

    public function testSuspendedEmailCallsWpMail(): void
    {
        Functions\expect('wp_mail')
            ->once()
            ->with('admin@example.com', \Mockery::type('string'), \Mockery::on(static fn ($body) => str_contains($body, '1001')))
            ->andReturn(true);

        $notifier = new EmailNotifier();
        self::assertTrue($notifier->sendSuspendedOrderEmail('admin@example.com', ['order_number' => '1001']));
    }

    public function testReturnsFalseWhenMailFails(): void
    {
        Functions\expect('wp_mail')->once()->andReturn(false);
        $notifier = new EmailNotifier();
        self::assertFalse($notifier->sendLimitReachedEmail('admin@example.com', 50));
    }

    public function testTestMailMethodsUseMockedWpMail(): void
    {
        Functions\expect('wp_mail')->twice()->andReturn(true);
        $notifier = new EmailNotifier();
        self::assertTrue($notifier->sendTestLimitEmail('admin@example.com'));
        self::assertTrue($notifier->sendTestSuspendedEmail('admin@example.com'));
    }
}
