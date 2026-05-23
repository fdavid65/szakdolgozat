<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class KvikkCheckoutTest extends BaseTestCase
{
    private string $targetFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->targetFile = dirname(__DIR__, 2) . '/inc/kvikk-checkout.php';
    }

    public function testKvikkCheckoutFileExists(): void
    {
        self::assertFileExists($this->targetFile);
        self::assertTrue(is_file($this->targetFile));
    }

    public function testKvikkCheckoutFileIsReadable(): void
    {
        self::assertTrue(is_readable($this->targetFile));
        self::assertIsString(file_get_contents($this->targetFile));
    }

    public function testKvikkCheckoutFileIsCurrentlyEmpty(): void
    {
        self::assertSame(0, filesize($this->targetFile));
        self::assertSame('', (string) file_get_contents($this->targetFile));
    }

    public function testKvikkCheckoutRequireIsSafe(): void
    {
        $result = require $this->targetFile;
        self::assertSame(1, $result);
        self::assertTrue(true);
    }

    public function testKvikkCheckoutContainsNoHookRegistrationsYet(): void
    {
        $content = (string) file_get_contents($this->targetFile);
        self::assertStringNotContainsString('add_action(', $content);
        self::assertStringNotContainsString('add_filter(', $content);
    }

    public function testKvikkCheckoutContainsNoAjaxHandlersYet(): void
    {
        $content = (string) file_get_contents($this->targetFile);
        self::assertStringNotContainsString('wp_ajax_', $content);
        self::assertStringNotContainsString('wp_send_json_', $content);
    }

    public function testKvikkCheckoutContainsNoApiCallsYet(): void
    {
        $content = (string) file_get_contents($this->targetFile);
        self::assertStringNotContainsString('wp_remote_post', $content);
        self::assertStringNotContainsString('wp_remote_get', $content);
    }
}

