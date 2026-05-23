<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Limits;

use WCSzamlazzAuto\Admin\Settings;
use WCSzamlazzAuto\Support\DateProvider;

class MonthlyApiLimit
{
    private Settings $settings;
    private DateProvider $dateProvider;

    public function __construct(Settings $settings, DateProvider $dateProvider)
    {
        $this->settings = $settings;
        $this->dateProvider = $dateProvider;
    }

    public function getCurrentMonthKey(): string
    {
        return $this->dateProvider->now('Y-m');
    }

    public function getCount(): int
    {
        return (int) get_option($this->getCountOptionName(), 0);
    }

    public function getLimit(): int
    {
        $settings = $this->settings->getAll();
        return (int) $settings['monthly_limit'];
    }

    public function isReached(): bool
    {
        return $this->getCount() >= $this->getLimit();
    }

    public function increment(): void
    {
        update_option($this->getCountOptionName(), $this->getCount() + 1);
    }

    public function wasAlertSent(): bool
    {
        return (bool) get_option($this->getAlertOptionName(), false);
    }

    public function markAlertSent(): void
    {
        update_option($this->getAlertOptionName(), true);
    }

    private function getCountOptionName(): string
    {
        return 'szamlazz_api_call_count_' . $this->getCurrentMonthKey();
    }

    private function getAlertOptionName(): string
    {
        return 'szamlazz_limit_alert_sent_' . $this->getCurrentMonthKey();
    }
}
