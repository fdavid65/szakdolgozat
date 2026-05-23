<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Billing;

use Throwable;
use WCSzamlazzAuto\Admin\Settings;
use WCSzamlazzAuto\Limits\MonthlyApiLimit;
use WCSzamlazzAuto\Notifications\EmailNotifier;
use WCSzamlazzAuto\Orders\OrderDataFactory;
use WCSzamlazzAuto\Support\SensitiveDataMasker;

class InvoiceGenerator
{
    private Settings $settings;
    private MonthlyApiLimit $monthlyApiLimit;
    private EmailNotifier $emailNotifier;
    private InvoiceServiceInterface $invoiceService;
    private OrderDataFactory $orderDataFactory;

    public function __construct(
        Settings $settings,
        MonthlyApiLimit $monthlyApiLimit,
        EmailNotifier $emailNotifier,
        InvoiceServiceInterface $invoiceService,
        OrderDataFactory $orderDataFactory
    ) {
        $this->settings = $settings;
        $this->monthlyApiLimit = $monthlyApiLimit;
        $this->emailNotifier = $emailNotifier;
        $this->invoiceService = $invoiceService;
        $this->orderDataFactory = $orderDataFactory;
    }

    /**
     * @param int|string|null $orderId
     */
    public function handleOrderCompleted($orderId): void
    {
        $orderId = (int) $orderId;
        if ($orderId <= 0) {
            return;
        }

        if (get_post_meta($orderId, '_szamlazz_invoice_generated', true)) {
            return;
        }

        $order = wc_get_order($orderId);
        if (! $order) {
            return;
        }

        $settings = $this->settings->getAll();
        $adminEmail = (string) get_option('admin_email');

        if (($settings['manual_suspend'] ?? 'no') === 'yes') {
            $order->add_order_note('FIGYELEM: Az automata számlázás fel van függesztve. Számla nem készült.');
            update_post_meta($orderId, '_szamlazz_invoice_suspended', true);
            $this->emailNotifier->sendSuspendedOrderEmail($adminEmail, $this->orderDataFactory->fromWooOrder($order));
            return;
        }

        if ($this->monthlyApiLimit->isReached()) {
            $limit = $this->monthlyApiLimit->getLimit();
            $order->add_order_note("HIBA: Havi API limit ({$limit} db) elérve. Számla nem készült.");
            update_post_meta($orderId, '_szamlazz_invoice_limit_reached', true);
            if (($settings['notification_enabled'] ?? 'no') === 'yes' && ! $this->monthlyApiLimit->wasAlertSent()) {
                $this->emailNotifier->sendLimitReachedEmail($adminEmail, $limit);
                $this->monthlyApiLimit->markAlertSent();
            }
            return;
        }

        if (empty($settings['api_key'])) {
            $order->add_order_note('HIBA: Nincs beállítva Számla Agent API kulcs.');
            return;
        }

        try {
            $orderData = $this->orderDataFactory->fromWooOrder($order);
            $result = $this->invoiceService->generateForOrder($orderData, $settings);

            if ($result->isSuccess()) {
                $invoiceNumber = (string) $result->getInvoiceNumber();
                $this->monthlyApiLimit->increment();
                $order->add_order_note("Számlázz.hu: Számla kiállítva! Számla: {$invoiceNumber}");
                update_post_meta($orderId, '_szamlazz_invoice_generated', true);
                update_post_meta($orderId, '_szamlazz_invoice_number', $invoiceNumber);
                return;
            }

            $order->add_order_note('Szamlázz.hu API HIBA: ' . SensitiveDataMasker::mask((string) $result->getErrorMessage()));
        } catch (Throwable $throwable) {
            $order->add_order_note('Számlázz.hu Kivétel: ' . SensitiveDataMasker::mask($throwable->getMessage()));
        }
    }
}
