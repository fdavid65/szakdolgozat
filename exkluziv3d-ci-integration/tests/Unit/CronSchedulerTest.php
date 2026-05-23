<?php

namespace Exkluziv3D\CIIntegration\Tests\Unit;

use Brain\Monkey\Functions;
use Exkluziv3D\CIIntegration\Support\CronScheduler;
use Exkluziv3D\CIIntegration\Tests\BaseTestCase;

class CronSchedulerTest extends BaseTestCase {
	public function testAddsFifteenMinuteSchedule(): void {
		$schedules = CronScheduler::addSchedules( [] );
		$this->assertArrayHasKey( CronScheduler::SCHEDULE, $schedules );
		$this->assertSame( 900, $schedules[ CronScheduler::SCHEDULE ]['interval'] );
	}

	public function testScheduleRetryCronSkipsWhenAlreadyScheduled(): void {
		Functions\expect( 'wp_next_scheduled' )->once()->with( CronScheduler::CRON_HOOK )->andReturn( time() );
		Functions\expect( 'wp_schedule_event' )->never();
		CronScheduler::scheduleRetryCron();
		$this->assertTrue( true );
	}

	public function testScheduleRetryCronRegistersEvent(): void {
		Functions\expect( 'wp_next_scheduled' )->once()->with( CronScheduler::CRON_HOOK )->andReturn( false );
		Functions\expect( 'wp_schedule_event' )->once()->with(
			\Mockery::type( 'int' ),
			CronScheduler::SCHEDULE,
			CronScheduler::CRON_HOOK
		);
		CronScheduler::scheduleRetryCron();
		$this->assertTrue( true );
	}

	public function testActivateSchedulesRetryCron(): void {
		Functions\expect( 'wp_next_scheduled' )->once()->andReturn( false );
		Functions\expect( 'wp_schedule_event' )->once();
		CronScheduler::activate();
		$this->assertTrue( true );
	}

	public function testDeactivateClearsScheduledEvents(): void {
		$first = time();
		Functions\expect( 'wp_next_scheduled' )->twice()->with( CronScheduler::CRON_HOOK )->andReturn( $first, false );
		Functions\expect( 'wp_unschedule_event' )->once()->with( $first, CronScheduler::CRON_HOOK );
		CronScheduler::deactivate();
		$this->assertTrue( true );
	}
}
