<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Billing;

interface InvoiceServiceInterface
{
    /**
     * @param array<string, mixed> $orderData
     * @param array<string, mixed> $settings
     */
    public function generateForOrder(array $orderData, array $settings): InvoiceResult;
}
