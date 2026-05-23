<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Admin;

use WCSzamlazzAuto\Plugin;

class Settings
{
    public const OPTION_NAME = 'wcsz_settings';

    private const ALLOWED_LIMITS = [50, 3000, 10000, 100000];
    private const ALLOWED_TAX_MODES = ['aam', 'vat27'];

    /**
     * @return array<string, mixed>
     */
    public function getAll(): array
    {
        $raw = get_option(self::OPTION_NAME, []);
        if (! is_array($raw)) {
            $raw = [];
        }

        $normalized = [
            'api_key' => (string) ($raw['api_key'] ?? $raw['wcsz_api_key'] ?? ''),
            'monthly_limit' => (int) ($raw['monthly_limit'] ?? $raw['wcsz_monthly_limit'] ?? 50),
            'tax_mode' => (string) ($raw['tax_mode'] ?? $raw['wcsz_tax_mode'] ?? 'aam'),
            'sandbox_mode' => $this->normalizeCheckbox($raw['sandbox_mode'] ?? $raw['wcsz_sandbox_mode'] ?? 'no'),
            'notification_enabled' => $this->normalizeCheckbox($raw['notification_enabled'] ?? $raw['wcsz_notification_enabled'] ?? 'no'),
            'manual_suspend' => $this->normalizeCheckbox($raw['manual_suspend'] ?? $raw['wcsz_manual_suspend'] ?? 'no'),
            'notification_email' => (string) ($raw['notification_email'] ?? ''),
            'suspended_email' => (string) ($raw['suspended_email'] ?? ''),
        ];

        return $this->sanitize($normalized);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function sanitize(array $input): array
    {
        $apiKey = sanitize_text_field((string) ($input['api_key'] ?? $input['wcsz_api_key'] ?? ''));
        $monthlyLimit = (int) ($input['monthly_limit'] ?? $input['wcsz_monthly_limit'] ?? 50);
        if (! in_array($monthlyLimit, self::ALLOWED_LIMITS, true)) {
            $monthlyLimit = 50;
        }

        $taxMode = (string) ($input['tax_mode'] ?? $input['wcsz_tax_mode'] ?? 'aam');
        if (! in_array($taxMode, self::ALLOWED_TAX_MODES, true)) {
            $taxMode = 'aam';
        }

        return [
            'api_key' => $apiKey,
            'monthly_limit' => $monthlyLimit,
            'tax_mode' => $taxMode,
            'sandbox_mode' => $this->normalizeCheckbox($input['sandbox_mode'] ?? $input['wcsz_sandbox_mode'] ?? 'no'),
            'notification_enabled' => $this->normalizeCheckbox($input['notification_enabled'] ?? $input['wcsz_notification_enabled'] ?? 'no'),
            'manual_suspend' => $this->normalizeCheckbox($input['manual_suspend'] ?? $input['wcsz_manual_suspend'] ?? 'no'),
            'notification_email' => sanitize_email((string) ($input['notification_email'] ?? '')),
            'suspended_email' => sanitize_email((string) ($input['suspended_email'] ?? '')),
        ];
    }

    public function registerSetting(): void
    {
        register_setting(
            Plugin::SETTINGS_GROUP,
            self::OPTION_NAME,
            ['sanitize_callback' => [$this, 'sanitize']]
        );
    }

    /**
     * @param mixed $value
     */
    private function normalizeCheckbox($value): string
    {
        if ($value === 'yes' || $value === true || $value === 1 || $value === '1' || $value === 'on') {
            return 'yes';
        }

        return 'no';
    }
}
