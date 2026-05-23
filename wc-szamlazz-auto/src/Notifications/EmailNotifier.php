<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Notifications;

class EmailNotifier
{
    public function sendLimitReachedEmail(string $targetEmail, int $limit): bool
    {
        return (bool) wp_mail(
            $targetEmail,
            $this->buildLimitReachedSubject(),
            $this->buildLimitReachedMessage($limit)
        );
    }

    /**
     * @param array<string, mixed> $orderData
     */
    public function sendSuspendedOrderEmail(string $targetEmail, array $orderData): bool
    {
        return (bool) wp_mail(
            $targetEmail,
            $this->buildSuspendedSubject((string) ($orderData['order_number'] ?? '')),
            $this->buildSuspendedMessage($orderData)
        );
    }

    public function sendTestLimitEmail(string $targetEmail): bool
    {
        return $this->sendLimitReachedEmail($targetEmail, 50);
    }

    public function sendTestSuspendedEmail(string $targetEmail): bool
    {
        return $this->sendSuspendedOrderEmail(
            $targetEmail,
            [
                'order_number' => '12345',
                'billing_name' => 'Teszt Elek',
                'formatted_total' => '15.000 Ft',
            ]
        );
    }

    public function buildLimitReachedSubject(): string
    {
        return 'FIGYELEM: Számlázz.hu limit elérve';
    }

    public function buildLimitReachedMessage(int $limit): string
    {
        return "Tisztelt Adminisztrátor!\n\nA webshop elérte a Számlázz.hu integrációban beállított havi limitet ({$limit} db).\nA rendszer a továbbiakban nem állít ki automatikusan számlát ebben a hónapban.\n";
    }

    public function buildSuspendedSubject(string $orderNumber): string
    {
        return 'Kézi számlázás szükséges: Rendelés #' . $orderNumber;
    }

    /**
     * @param array<string, mixed> $orderData
     */
    public function buildSuspendedMessage(array $orderData): string
    {
        $orderNumber = (string) ($orderData['order_number'] ?? '');
        $billingName = (string) ($orderData['billing_name'] ?? '');
        $total = (string) ($orderData['formatted_total'] ?? '');

        return "Tisztelt Adminisztrátor!\n\nAz automatikus számlázás felfüggesztés alatt áll.\nEgy új rendelés érkezett, amelyhez manuálisan kell számlát kiállítani.\n\nRendelés száma: {$orderNumber}\nVevő neve: {$billingName}\n Összeg: {$total}\n";
    }
}
