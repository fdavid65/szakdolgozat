<?php

namespace Exkluziv3D\CIIntegration\Support;

class CronScheduler {
	public const CRON_HOOK = 'exkluziv_ci_retry_cron';
	public const SCHEDULE = 'exkluziv_ci_every_15_minutes';
	public const INTERVAL_SECONDS = 900;

	/**
	 * @param array<string, array<string, int|string>> $schedules
	 * @return array<string, array<string, int|string>>
	 */
	public static function addSchedules( array $schedules ): array {
		if ( ! isset( $schedules[ self::SCHEDULE ] ) ) {
			$schedules[ self::SCHEDULE ] = [
				'interval' => self::INTERVAL_SECONDS,
				'display'  => 'Every 15 minutes',
			];
		}

		return $schedules;
	}

	public static function activate(): void {
		self::scheduleRetryCron();
	}

	public static function deactivate(): void {
		self::clearRetryCron();
	}

	public static function scheduleRetryCron(): void {
		if ( wp_next_scheduled( self::CRON_HOOK ) ) {
			return;
		}

		wp_schedule_event( time(), self::SCHEDULE, self::CRON_HOOK );
	}

	public static function clearRetryCron(): void {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		while ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
			$timestamp = wp_next_scheduled( self::CRON_HOOK );
		}
	}
}
