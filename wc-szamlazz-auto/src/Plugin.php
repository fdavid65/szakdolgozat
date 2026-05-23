<?php

declare(strict_types=1);

namespace WCSzamlazzAuto;

use WCSzamlazzAuto\Admin\Settings;
use WCSzamlazzAuto\Admin\SettingsPage;
use WCSzamlazzAuto\Billing\InvoiceGenerator;
use WCSzamlazzAuto\Billing\SzamlazzInvoiceService;
use WCSzamlazzAuto\Limits\MonthlyApiLimit;
use WCSzamlazzAuto\Notifications\EmailNotifier;
use WCSzamlazzAuto\Orders\OrderDataFactory;
use WCSzamlazzAuto\Support\DateProvider;

class Plugin
{
    public const MENU_SLUG = 'wc-szamlazz-integration';
    public const SETTINGS_GROUP = 'wc-szamlazz-integration';

    private SettingsPage $settingsPage;
    private InvoiceGenerator $invoiceGenerator;

    public function __construct(?SettingsPage $settingsPage = null, ?InvoiceGenerator $invoiceGenerator = null)
    {
        $settings = new Settings();
        $dateProvider = new DateProvider();
        $limit = new MonthlyApiLimit($settings, $dateProvider);
        $notifier = new EmailNotifier();

        $this->settingsPage = $settingsPage ?? new SettingsPage($settings, $limit, $notifier);
        $this->invoiceGenerator = $invoiceGenerator ?? new InvoiceGenerator(
            $settings,
            $limit,
            $notifier,
            new SzamlazzInvoiceService($dateProvider),
            new OrderDataFactory()
        );
    }

    public static function boot(): self
    {
        $plugin = new self();
        $plugin->register();

        return $plugin;
    }

    public function register(): void
    {
        add_action('admin_menu', [$this->settingsPage, 'registerMenu']);
        add_action('admin_init', [$this->settingsPage, 'register']);
        add_action('woocommerce_order_status_completed', [$this->invoiceGenerator, 'handleOrderCompleted'], 20, 1);
        add_filter('post_class', [$this, 'addOrderRowClass'], 10, 3);
        add_action('admin_head', [$this, 'renderOrderListStyles']);
    }

    /**
     * @param array<int, string> $classes
     * @return array<int, string>
     */
    public function addOrderRowClass(array $classes, $cssClass = '', $postId = 0): array
    {
        if (! is_admin()) {
            return $classes;
        }

        if ($postId instanceof \WP_Post) {
            $postId = $postId->ID;
        }

        if (empty($postId)) {
            global $post;

            if ($post instanceof \WP_Post) {
                $postId = $post->ID;
            }
        }

        $postId = absint($postId);

        if ($postId <= 0) {
            return $classes;
        }

        if (get_post_type($postId) !== 'shop_order') {
            return $classes;
        }

        if (get_post_meta($postId, '_szamlazz_invoice_limit_reached', true)) {
            $classes[] = 'szamlazz-limit-reached';
        }

        if (get_post_meta($postId, '_szamlazz_invoice_suspended', true)) {
            $classes[] = 'szamlazz-suspended';
        }

        return $classes;
    }

    public function renderOrderListStyles(): void
    {
        $screen = get_current_screen();
        if (! $screen || $screen->id !== 'edit-shop_order') {
            return;
        }

        echo '<style>
            .szamlazz-limit-reached { border-left: 4px solid #dc3232 !important; background-color: #ffebeb !important; }
            .szamlazz-limit-reached .column-order_number::after { content: " (Nincs Szamla - Limit)"; color: #dc3232; display: block; font-size: 10px; font-weight: bold; margin-top: 5px; }
            .szamlazz-suspended { border-left: 4px solid #f0b849 !important; background-color: #fcf9e8 !important; }
            .szamlazz-suspended .column-order_number::after { content: " (FELFUGGESZTVE)"; color: #b38600; display: block; font-size: 10px; font-weight: bold; margin-top: 5px; }
        </style>';
    }
}
