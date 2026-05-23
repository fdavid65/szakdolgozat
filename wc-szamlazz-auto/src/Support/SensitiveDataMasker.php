<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Support;

class SensitiveDataMasker
{
    private const MAX_MESSAGE_LENGTH = 500;

    public static function mask(string $message): string
    {
        if ($message === '') {
            return '';
        }

        $masked = preg_replace('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', '[email]', $message);
        $masked = preg_replace('/<szamlaagentkulcs>.*?<\/szamlaagentkulcs>/is', '<szamlaagentkulcs>***</szamlaagentkulcs>', (string) $masked);
        $masked = preg_replace('/api[_-]?key\s*[:=]\s*["\']?[^"\',\s]+/i', 'api_key=***', (string) $masked);
        $masked = preg_replace('/\b[A-Za-z0-9]{32,}\b/', '***', (string) $masked);
        $masked = preg_replace('/<\?xml.*?<\/xmlszamla>/is', '[xml payload removed]', (string) $masked);

        if (strlen($masked) > self::MAX_MESSAGE_LENGTH) {
            return substr($masked, 0, self::MAX_MESSAGE_LENGTH) . '...';
        }

        return (string) $masked;
    }
}
