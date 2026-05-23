<?php

declare(strict_types=1);

namespace WCSzamlazzAuto\Orders;

class OrderDataFactory
{
    /**
     * @param object $order
     * @return array<string, mixed>
     */
    public function fromWooOrder($order): array
    {
        $orderId = (int) $order->get_id();
        $items = [];

        foreach ($order->get_items() as $item) {
            $items[] = [
                'name' => (string) $item->get_name(),
                'quantity' => (float) $item->get_quantity(),
                'net_unit_price' => (float) $order->get_item_subtotal($item, false, true),
                'net_total' => (float) $item->get_subtotal(),
            ];
        }

        return [
            'id' => $orderId,
            'order_number' => (string) $order->get_order_number(),
            'billing_name' => (string) $order->get_formatted_billing_full_name(),
            'billing_company' => (string) $order->get_billing_company(),
            'billing_email' => (string) $order->get_billing_email(),
            'billing_postcode' => (string) $order->get_billing_postcode(),
            'billing_city' => (string) $order->get_billing_city(),
            'billing_address_1' => (string) $order->get_billing_address_1(),
            'tax_number' => (string) get_post_meta($orderId, '_billing_tax_number', true),
            'payment_method' => (string) $order->get_payment_method(),
            'shipping_total' => (float) $order->get_shipping_total(),
            'formatted_total' => (string) $order->get_formatted_order_total(),
            'items' => $items,
        ];
    }
}
