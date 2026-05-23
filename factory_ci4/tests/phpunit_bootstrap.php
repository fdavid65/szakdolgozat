<?php

declare(strict_types=1);

/**
 * Ensures CodeIgniter can boot in environments where ext-intl is not enabled.
 * CI calls Locale::setDefault() during application initialization.
 */
if (! class_exists(Locale::class, false)) {
    class Locale
    {
        private static string $default = 'en';

        public static function setDefault(string $locale): bool
        {
            self::$default = $locale;

            return true;
        }

        public static function getDefault(): string
        {
            return self::$default;
        }
    }
}

require dirname(__DIR__) . '/vendor/codeigniter4/framework/system/Test/bootstrap.php';
