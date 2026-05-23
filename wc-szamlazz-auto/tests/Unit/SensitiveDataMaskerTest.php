<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WCSzamlazzAuto\Support\SensitiveDataMasker;

class SensitiveDataMaskerTest extends TestCase
{
    public function testMasksApiKeyLikeValues(): void
    {
        $input = 'api_key=supersecretkeyvalue1234567890abcdef';
        $masked = SensitiveDataMasker::mask($input);
        self::assertStringNotContainsString('supersecretkeyvalue1234567890abcdef', $masked);
        self::assertStringContainsString('api_key=***', $masked);
    }

    public function testMasksEmailAddresses(): void
    {
        $masked = SensitiveDataMasker::mask('Hiba a vevo@example.test cimen');
        self::assertStringNotContainsString('vevo@example.test', $masked);
        self::assertStringContainsString('[email]', $masked);
    }

    public function testRemovesXmlPayloadFromMessage(): void
    {
        $masked = SensitiveDataMasker::mask('<?xml version="1.0"?><xmlszamla><vevo/></xmlszamla>');
        self::assertStringContainsString('[xml payload removed]', $masked);
        self::assertStringNotContainsString('<vevo/>', $masked);
    }
}
