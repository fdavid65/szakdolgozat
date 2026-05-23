<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Admin;

use WCSzamlazzAuto\Limits\MonthlyApiLimit;
use WCSzamlazzAuto\Notifications\EmailNotifier;
use WCSzamlazzAuto\Plugin;

class SettingsPage
{
    private Settings $settings;
    private MonthlyApiLimit $monthlyApiLimit;
    private EmailNotifier $emailNotifier;

    public function __construct(Settings $settings, MonthlyApiLimit $monthlyApiLimit, EmailNotifier $emailNotifier)
    {
        $this->settings = $settings;
        $this->monthlyApiLimit = $monthlyApiLimit;
        $this->emailNotifier = $emailNotifier;
    }

    public function registerMenu(): void
    {
        add_menu_page(
            'Számlázz.hu Integráció',
            'Számlázz.hu',
            'manage_options',
            Plugin::MENU_SLUG,
            [$this, 'renderPage'],
            'dashicons-media-spreadsheet',
            56
        );
    }

    public function register(): void
    {
        $this->settings->registerSetting();

        add_settings_section('wcsz_section_api', 'API kapcsolat és működés', null, Plugin::MENU_SLUG);
        add_settings_field('manual_suspend', 'Felfüggesztés', [$this, 'renderSuspendField'], Plugin::MENU_SLUG, 'wcsz_section_api');
        add_settings_field('api_key', 'Számla Agent kulcs', [$this, 'renderApiKeyField'], Plugin::MENU_SLUG, 'wcsz_section_api');
        add_settings_field('monthly_limit', 'Havi API hívás limit', [$this, 'renderLimitField'], Plugin::MENU_SLUG, 'wcsz_section_api');
        add_settings_field('tax_mode', 'Adózási mód', [$this, 'renderTaxModeField'], Plugin::MENU_SLUG, 'wcsz_section_api');
        add_settings_field('sandbox_mode', 'Teszt üzemmód', [$this, 'renderSandboxField'], Plugin::MENU_SLUG, 'wcsz_section_api');
        add_settings_field('notification_enabled', 'Limit értesítések', [$this, 'renderNotificationField'], Plugin::MENU_SLUG, 'wcsz_section_api');

        $this->handleTestActions();
    }

    public function renderPage(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $settings = $this->settings->getAll();
        $currentCount = $this->monthlyApiLimit->getCount();
        $limit = $this->monthlyApiLimit->getLimit();
        $isSuspended = $settings['manual_suspend'] === 'yes';
        $percent = $limit > 0 ? min(100, (int) round(($currentCount / $limit) * 100)) : 0;

        settings_errors('wcsz_test');
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('Számlázz.hu Integráció Vezérlőpult', 'wc-szamlazz-pro'); ?></h1>
            <p><?php echo esc_html(sprintf('Felhasznált API hívások: %d / %d', $currentCount, $limit)); ?></p>
            <p><?php echo esc_html($isSuspended ? 'Státusz: FELFÜGGESZTVE' : 'Statusz: Aktiv'); ?></p>
            <div style="background:#f0f0f1;border:1px solid #c3c4c7;height:24px;max-width:640px;">
                <div style="height:100%;width:<?php echo esc_attr((string) $percent); ?>%;background:#2271b1;"></div>
            </div>
            <form action="<?php echo esc_url(admin_url('options.php')); ?>" method="post">
                <?php
                settings_fields(Plugin::SETTINGS_GROUP);
                do_settings_sections(Plugin::MENU_SLUG);
                submit_button('Beállítások mentése');
                ?>
            </form>

            <h2><?php echo esc_html__('E-mail tesztelés', 'wc-szamlazz-pro'); ?></h2>
            <form method="post" action="">
                <?php wp_nonce_field('wcsz_test_email_nonce'); ?>
                <label for="wcsz_test_email"><?php echo esc_html__('Teszt e-mail cím', 'wc-szamlazz-pro'); ?></label>
                <input type="email" id="wcsz_test_email" name="wcsz_test_email" value="<?php echo esc_attr((string) wp_get_current_user()->user_email); ?>" />
                <button class="button button-secondary" type="submit" name="wcsz_test_action" value="test_limit"><?php echo esc_html__('Limit teszt', 'wc-szamlazz-pro'); ?></button>
                <button class="button button-secondary" type="submit" name="wcsz_test_action" value="test_suspend"><?php echo esc_html__('Felfüggesztés teszt', 'wc-szamlazz-pro'); ?></button>
            </form>
        </div>
        <?php
    }

    public function renderSuspendField(): void
    {
        $value = $this->settings->getAll()['manual_suspend'] === 'yes';
        echo '<input type="checkbox" name="wcsz_settings[manual_suspend]" value="yes" ' . checked($value, true, false) . ' />';
    }

    public function renderApiKeyField(): void
    {
        $value = (string) $this->settings->getAll()['api_key'];
        echo '<input type="password" class="regular-text" name="wcsz_settings[api_key]" value="' . esc_attr($value) . '" />';
    }

    public function renderLimitField(): void
    {
        $value = (int) $this->settings->getAll()['monthly_limit'];
        $options = [50, 3000, 10000, 100000];

        echo '<select name="wcsz_settings[monthly_limit]">';
        foreach ($options as $limit) {
            echo '<option value="' . esc_attr((string) $limit) . '" ' . selected($value, $limit, false) . '>' . esc_html((string) $limit) . '</option>';
        }
        echo '</select>';
    }

    public function renderTaxModeField(): void
    {
        $value = (string) $this->settings->getAll()['tax_mode'];
        echo '<select name="wcsz_settings[tax_mode]">';
        echo '<option value="aam" ' . selected($value, 'aam', false) . '>AAM</option>';
        echo '<option value="vat27" ' . selected($value, 'vat27', false) . '>VAT27</option>';
        echo '</select>';
    }

    public function renderSandboxField(): void
    {
        $value = $this->settings->getAll()['sandbox_mode'] === 'yes';
        echo '<input type="checkbox" name="wcsz_settings[sandbox_mode]" value="yes" ' . checked($value, true, false) . ' />';
    }

    public function renderNotificationField(): void
    {
        $value = $this->settings->getAll()['notification_enabled'] === 'yes';
        echo '<input type="checkbox" name="wcsz_settings[notification_enabled]" value="yes" ' . checked($value, true, false) . ' />';
    }

    private function handleTestActions(): void
    {
        if (! isset($_POST['wcsz_test_action'])) {
            return;
        }
        if (! current_user_can('manage_options')) {
            return;
        }
        if (! check_admin_referer('wcsz_test_email_nonce')) {
            return;
        }

        $rawPost = wp_unslash($_POST);
        $action = sanitize_text_field((string) ($rawPost['wcsz_test_action'] ?? ''));
        if (! in_array($action, ['test_limit', 'test_suspend'], true)) {
            return;
        }

        $target = sanitize_email((string) ($rawPost['wcsz_test_email'] ?? ''));
        if (! is_email($target)) {
            $target = (string) get_option('admin_email');
        }

        $sent = $action === 'test_limit'
            ? $this->emailNotifier->sendTestLimitEmail($target)
            : $this->emailNotifier->sendTestSuspendedEmail($target);

        if ($sent) {
            add_settings_error('wcsz_test', 'test_success', 'Teszt e-mail sikeresen elkuldve.', 'success');
            return;
        }

        add_settings_error('wcsz_test', 'test_error', 'A teszt e-mail kuldese sikertelen.', 'error');
    }
}
