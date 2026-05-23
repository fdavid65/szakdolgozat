<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (! defined('ABSPATH')) {
    define('ABSPATH', __DIR__);
}

if (! class_exists('WP_Post')) {
    class WP_Post
    {
        public int $ID;

        public function __construct(int $id)
        {
            $this->ID = $id;
        }
    }
}
