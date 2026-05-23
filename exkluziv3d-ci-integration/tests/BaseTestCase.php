<?php

namespace Exkluziv3D\CIIntegration\Tests;

use Brain\Monkey;
use Mockery;
use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		Mockery::close();
		parent::tearDown();
	}
}
