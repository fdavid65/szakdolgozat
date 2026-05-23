<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Support;

class DateProvider
{
    public function now(string $format): string
    {
        return date($format);
    }
}
