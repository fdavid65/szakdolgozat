<?php

namespace Exkluziv3D\CIIntegration\Support;

class DateProvider {
	public function nowMysql(): string {
		return current_time( 'mysql' );
	}
}
