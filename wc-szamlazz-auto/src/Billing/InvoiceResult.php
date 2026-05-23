<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Billing;

class InvoiceResult
{
    private bool $success;
    private ?string $invoiceNumber;
    private ?string $errorMessage;

    private function __construct(bool $success, ?string $invoiceNumber = null, ?string $errorMessage = null)
    {
        $this->success = $success;
        $this->invoiceNumber = $invoiceNumber;
        $this->errorMessage = $errorMessage;
    }

    public static function success(string $invoiceNumber): self
    {
        return new self(true, $invoiceNumber, null);
    }

    public static function failure(string $errorMessage): self
    {
        return new self(false, null, $errorMessage);
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getInvoiceNumber(): ?string
    {
        return $this->invoiceNumber;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }
}
