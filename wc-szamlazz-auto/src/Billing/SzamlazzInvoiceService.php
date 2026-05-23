<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Billing;

use SzamlaAgent\Buyer;
use SzamlaAgent\Document\Invoice\Invoice;
use SzamlaAgent\Item\InvoiceItem;
use SzamlaAgent\Log;
use SzamlaAgent\SzamlaAgentAPI;
use WCSzamlazzAuto\Support\DateProvider;
use WCSzamlazzAuto\Support\SensitiveDataMasker;

class SzamlazzInvoiceService implements InvoiceServiceInterface
{
    private DateProvider $dateProvider;

    public function __construct(DateProvider $dateProvider)
    {
        $this->dateProvider = $dateProvider;
    }

    public function generateForOrder(array $orderData, array $settings): InvoiceResult
    {
        $apiKey = (string) ($settings['api_key'] ?? '');
        $isSandbox = ($settings['sandbox_mode'] ?? 'no') === 'yes';
        $taxMode = (string) ($settings['tax_mode'] ?? 'aam');

        $agent = SzamlaAgentAPI::create($apiKey, $isSandbox, Log::LOG_LEVEL_OFF);
        $agent->setXmlFileSave(false);
        $agent->setPdfFileSave(false);
        $invoice = new Invoice(Invoice::INVOICE_TYPE_P_INVOICE);
        $header = $invoice->getHeader();

        $paymentMethod = (string) ($orderData['payment_method'] ?? '');
        switch ($paymentMethod) {
            case 'bacs':
                $header->setPaymentMethod(Invoice::PAYMENT_METHOD_BANK_TRANSFER);
                break;
            case 'cod':
                $header->setPaymentMethod(Invoice::PAYMENT_METHOD_CASH);
                break;
            default:
                $header->setPaymentMethod(Invoice::PAYMENT_METHOD_BANKCARD);
                break;
        }

        $today = $this->dateProvider->now('Y-m-d');
        $header->setCurrency('HUF');
        $header->setLanguage('hu');
        $header->setPaid(true);
        $header->setFulfillment($today);
        $header->setPaymentDue($today);

        $buyerName = (string) ($orderData['billing_company'] ?: $orderData['billing_name']);
        $buyer = new Buyer(
            $buyerName,
            (string) ($orderData['billing_postcode'] ?? ''),
            (string) ($orderData['billing_city'] ?? ''),
            (string) ($orderData['billing_address_1'] ?? '')
        );
        $buyer->setEmail((string) ($orderData['billing_email'] ?? ''));
        if (! empty($orderData['tax_number'])) {
            $buyer->setTaxNumber((string) $orderData['tax_number']);
        }
        $invoice->setBuyer($buyer);

        foreach ($orderData['items'] as $item) {
            $this->addItemToInvoice($invoice, $item, $taxMode, 'db');
        }

        if ((float) $orderData['shipping_total'] > 0) {
            $this->addItemToInvoice(
                $invoice,
                [
                    'name' => 'Szállítási költség',
                    'quantity' => 1.0,
                    'net_unit_price' => (float) $orderData['shipping_total'],
                    'net_total' => (float) $orderData['shipping_total'],
                ],
                $taxMode,
                'szolg'
            );
        }

        $result = $agent->generateInvoice($invoice);
        if ($result->isSuccess()) {
            return InvoiceResult::success((string) $result->getDocumentNumber());
        }

        return InvoiceResult::failure(SensitiveDataMasker::mask((string) $result->getError()));
    }

    /**
     * @param array<string, mixed> $item
     */
    private function addItemToInvoice(Invoice $invoice, array $item, string $taxMode, string $unit): void
    {
        $netTotal = (float) ($item['net_total'] ?? 0.0);
        if ($taxMode === 'vat27') {
            $vatRate = '27';
            $vatAmount = $netTotal * 0.27;
            $grossAmount = $netTotal * 1.27;
        } else {
            $vatRate = 'AAM';
            $vatAmount = 0.0;
            $grossAmount = $netTotal;
        }

        $invoiceItem = new InvoiceItem(
            (string) ($item['name'] ?? ''),
            (float) ($item['net_unit_price'] ?? 0.0),
            (float) ($item['quantity'] ?? 1.0),
            $unit,
            $vatRate
        );
        $invoiceItem->setNetPrice($netTotal);
        $invoiceItem->setVatAmount($vatAmount);
        $invoiceItem->setGrossAmount($grossAmount);
        $invoice->addItem($invoiceItem);
    }
}
