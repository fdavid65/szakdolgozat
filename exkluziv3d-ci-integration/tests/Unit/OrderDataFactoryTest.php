<?php

namespace Exkluziv3D\CIIntegration\Tests\Unit;

use Exkluziv3D\CIIntegration\Orders\OrderDataFactory;
use Exkluziv3D\CIIntegration\Tests\BaseTestCase;

class OrderDataFactoryTest extends BaseTestCase {
	public function testMapsOrderFields(): void {
		$item = new class() {
			public function get_product_id(): int { return 11; }
			public function get_name(): string { return 'Test Product'; }
			public function get_quantity(): int { return 2; }
		};
		$date = new class() {
			public function date( $format ): string { return '2026-05-01T12:00:00+00:00'; }
		};
		$meta = new class() {
			public function get_data(): array { return [ 'key' => '_custom', 'value' => 'v1' ]; }
		};

		$order = new class( $item, $date, $meta ) {
			private $item;
			private $date;
			private $meta;
			public function __construct( $item, $date, $meta ) { $this->item = $item; $this->date = $date; $this->meta = $meta; }
			public function get_items(): array { return [ $this->item ]; }
			public function get_id(): int { return 100; }
			public function get_order_number(): string { return '100'; }
			public function get_status(): string { return 'processing'; }
			public function get_billing_first_name(): string { return 'John'; }
			public function get_billing_last_name(): string { return 'Doe'; }
			public function get_billing_email(): string { return 'john@example.test'; }
			public function get_billing_address_1(): string { return 'Main st 1'; }
			public function get_shipping_first_name(): string { return 'Jane'; }
			public function get_shipping_last_name(): string { return 'Doe'; }
			public function get_shipping_address_1(): string { return 'Ship st 2'; }
			public function get_shipping_city(): string { return 'Budapest'; }
			public function get_total(): string { return '1000.00'; }
			public function get_shipping_total(): string { return '200.00'; }
			public function get_currency(): string { return 'HUF'; }
			public function get_payment_method(): string { return 'cod'; }
			public function get_date_created() { return $this->date; }
			public function get_meta_data(): array { return [ $this->meta ]; }
		};

		$data = ( new OrderDataFactory() )->createFromOrder( $order );
		$this->assertSame( 100, $data['order_id'] );
		$this->assertSame( '100', $data['order_number'] );
		$this->assertSame( 'processing', $data['status'] );
		$this->assertSame( 'john@example.test', $data['billing']['email'] );
		$this->assertSame( 'Budapest', $data['shipping']['city'] );
		$this->assertSame( '1000.00', $data['total'] );
		$this->assertSame( 'HUF', $data['currency'] );
		$this->assertSame( 'cod', $data['payment_method'] );
		$this->assertCount( 1, $data['items'] );
		$this->assertSame( '200.00', $data['shipping_total'] );
		$this->assertSame( 'v1', $data['meta']['_custom'] );
		$this->assertSame( '2026-05-01T12:00:00+00:00', $data['created_at'] );
	}

	public function testIncludesLineItemMetaData(): void {
		$itemMeta = new class() {
			public function get_data(): array {
				return [ 'key' => 'Feltoltott kepek', 'value' => 'design-a.jpg, design-b.jpg' ];
			}
		};
		$item = new class( $itemMeta ) {
			private $itemMeta;
			public function __construct( $itemMeta ) {
				$this->itemMeta = $itemMeta;
			}
			public function get_product_id(): int { return 21; }
			public function get_variation_id(): int { return 0; }
			public function get_name(): string { return 'Custom print'; }
			public function get_quantity(): int { return 1; }
			public function get_total(): string { return '5000.00'; }
			public function get_meta_data(): array { return [ $this->itemMeta ]; }
		};
		$order = new class( $item ) {
			private $item;
			public function __construct( $item ) { $this->item = $item; }
			public function get_items(): array { return [ $this->item ]; }
			public function get_id(): int { return 200; }
			public function get_order_number(): string { return '200'; }
			public function get_status(): string { return 'processing'; }
			public function get_billing_first_name(): string { return ''; }
			public function get_billing_last_name(): string { return ''; }
			public function get_billing_email(): string { return ''; }
			public function get_billing_address_1(): string { return ''; }
			public function get_shipping_first_name(): string { return ''; }
			public function get_shipping_last_name(): string { return ''; }
			public function get_shipping_address_1(): string { return ''; }
			public function get_shipping_city(): string { return ''; }
			public function get_total(): string { return '5000.00'; }
			public function get_shipping_total(): string { return '0'; }
			public function get_currency(): string { return 'HUF'; }
			public function get_payment_method(): string { return 'bacs'; }
			public function get_date_created() { return null; }
			public function get_meta_data(): array { return []; }
		};

		$data = ( new OrderDataFactory() )->createFromOrder( $order );
		$this->assertCount( 1, $data['items'][0]['meta_data'] );
		$this->assertSame( 'Feltoltott kepek', $data['items'][0]['meta_data'][0]['key'] );
		$this->assertSame( 'design-a.jpg, design-b.jpg', $data['items'][0]['meta_data'][0]['value'] );
	}

	public function testExcludesSensitiveMetaKeys(): void {
		$factory = new OrderDataFactory();
		$this->assertFalse( $factory->shouldIncludeMetaKey( 'api_token', 'secret-value' ) );
		$this->assertFalse( $factory->shouldIncludeMetaKey( '_wc_session', 'abc' ) );
		$this->assertTrue( $factory->shouldIncludeMetaKey( 'Feltoltott kepek', 'file.jpg' ) );
	}

	public function testFiltersSensitiveOrderMetaFromPayload(): void {
		$sensitive = new class() {
			public function get_data(): array {
				return [ 'key' => 'api_token', 'value' => 'must-not-leak' ];
			}
		};
		$order = new class( $sensitive ) {
			private $sensitive;
			public function __construct( $sensitive ) { $this->sensitive = $sensitive; }
			public function get_items(): array { return []; }
			public function get_id(): int { return 300; }
			public function get_order_number(): string { return '300'; }
			public function get_status(): string { return 'processing'; }
			public function get_billing_first_name(): string { return ''; }
			public function get_billing_last_name(): string { return ''; }
			public function get_billing_email(): string { return ''; }
			public function get_billing_address_1(): string { return ''; }
			public function get_shipping_first_name(): string { return ''; }
			public function get_shipping_last_name(): string { return ''; }
			public function get_shipping_address_1(): string { return ''; }
			public function get_shipping_city(): string { return ''; }
			public function get_total(): string { return '0'; }
			public function get_shipping_total(): string { return '0'; }
			public function get_currency(): string { return 'HUF'; }
			public function get_payment_method(): string { return 'cod'; }
			public function get_date_created() { return null; }
			public function get_meta_data(): array { return [ $this->sensitive ]; }
		};

		$data = ( new OrderDataFactory() )->createFromOrder( $order );
		$this->assertArrayNotHasKey( 'api_token', $data['meta'] );
	}
}
