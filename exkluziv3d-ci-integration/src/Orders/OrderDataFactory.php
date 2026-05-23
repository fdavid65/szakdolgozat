<?php

namespace Exkluziv3D\CIIntegration\Orders;

class OrderDataFactory {
	private const MAX_META_VALUE_LENGTH = 2000;

	/** @var string[] */
	private const EXCLUDED_META_PATTERNS = [
		'/api[_-]?key/i',
		'/api[_-]?token/i',
		'/webhook[_-]?secret/i',
		'/password/i',
		'/authorization/i',
		'/nonce/i',
		'/session[_-]?id/i',
		'/^cookie/i',
	];

	/** @var string[] */
	private const EXCLUDED_META_KEYS = [
		'_edit_lock',
		'_edit_last',
		'_wc_session',
	];

	/** @var string[] */
	private const PRESERVED_META_HINTS = [
		'upload',
		'feltolt',
		'fájl',
		'fajl',
		'ex3d_file',
		'ex3d_files',
		'uploaded_files',
	];

	public function createFromOrder( $order ): array {
		$items = [];
		foreach ( $order->get_items() as $item ) {
			$items[] = $this->buildItemPayload( $item );
		}

		$metaData = [];
		if ( method_exists( $order, 'get_meta_data' ) ) {
			foreach ( (array) $order->get_meta_data() as $meta ) {
				if ( is_object( $meta ) && method_exists( $meta, 'get_data' ) ) {
					$data = $meta->get_data();
					if ( ! isset( $data['key'] ) ) {
						continue;
					}
					$key   = (string) $data['key'];
					$value = $this->normalizeMetaValue( $data['value'] ?? null );
					if ( $this->shouldIncludeMetaKey( $key, $value ) ) {
						$metaData[ $key ] = $value;
					}
				}
			}
		}

		return [
			'order_id'       => $order->get_id(),
			'order_number'   => $order->get_order_number(),
			'status'         => $order->get_status(),
			'billing'        => [
				'first_name' => $order->get_billing_first_name(),
				'last_name'  => $order->get_billing_last_name(),
				'email'      => $order->get_billing_email(),
				'address_1'  => $order->get_billing_address_1(),
			],
			'shipping'       => [
				'first_name' => $order->get_shipping_first_name(),
				'last_name'  => $order->get_shipping_last_name(),
				'address_1'  => $order->get_shipping_address_1(),
				'city'       => $order->get_shipping_city(),
			],
			'customer_email' => $order->get_billing_email(),
			'total'          => $order->get_total(),
			'shipping_total' => $order->get_shipping_total(),
			'currency'       => $order->get_currency(),
			'payment_method' => $order->get_payment_method(),
			'items'          => $items,
			'meta'           => $metaData,
			'created_at'     => $order->get_date_created() ? $order->get_date_created()->date( 'c' ) : null,
		];
	}

	/**
	 * @param object $item
	 * @return array<string, mixed>
	 */
	private function buildItemPayload( $item ): array {
		return [
			'product_id'   => method_exists( $item, 'get_product_id' ) ? $item->get_product_id() : 0,
			'variation_id' => method_exists( $item, 'get_variation_id' ) ? $item->get_variation_id() : 0,
			'name'         => method_exists( $item, 'get_name' ) ? $item->get_name() : '',
			'quantity'     => method_exists( $item, 'get_quantity' ) ? $item->get_quantity() : 0,
			'total'        => method_exists( $item, 'get_total' ) ? $item->get_total() : '',
			'meta_data'    => $this->collectItemMetaData( $item ),
		];
	}

	/**
	 * @param object $item
	 * @return array<int, array<string, mixed>>
	 */
	private function collectItemMetaData( $item ): array {
		$metaEntries = [];
		if ( ! method_exists( $item, 'get_meta_data' ) ) {
			return $metaEntries;
		}

		foreach ( (array) $item->get_meta_data() as $meta ) {
			if ( ! is_object( $meta ) || ! method_exists( $meta, 'get_data' ) ) {
				continue;
			}

			$data = $meta->get_data();
			if ( ! isset( $data['key'] ) ) {
				continue;
			}

			$key   = (string) $data['key'];
			$value = $this->normalizeMetaValue( $data['value'] ?? null );
			if ( ! $this->shouldIncludeMetaKey( $key, $value ) ) {
				continue;
			}

			$metaEntries[] = [
				'key'   => $key,
				'value' => $value,
			];
		}

		return $metaEntries;
	}

	/**
	 * @param mixed $value
	 */
	public function shouldIncludeMetaKey( string $key, $value ): bool {
		if ( $key === '' ) {
			return false;
		}

		if ( $value === null || $value === '' || ( is_array( $value ) && $value === [] ) ) {
			return false;
		}

		if ( $this->isPreservedUploadMetaKey( $key ) ) {
			return true;
		}

		if ( in_array( $key, self::EXCLUDED_META_KEYS, true ) ) {
			return false;
		}

		if ( strpos( $key, '_wc_' ) === 0 || strpos( $key, '_internal' ) === 0 ) {
			return false;
		}

		foreach ( self::EXCLUDED_META_PATTERNS as $pattern ) {
			if ( preg_match( $pattern, $key ) ) {
				return false;
			}
		}

		if ( preg_match( '/secret/i', $key ) && ! $this->isPreservedUploadMetaKey( $key ) ) {
			return false;
		}

		return true;
	}

	private function isPreservedUploadMetaKey( string $key ): bool {
		$normalized = strtolower( $key );
		foreach ( self::PRESERVED_META_HINTS as $hint ) {
			if ( strpos( $normalized, strtolower( $hint ) ) !== false ) {
				return true;
			}
		}

		if ( in_array( $normalized, [ 'feltoltott kepek', 'feltöltött képek', 'feltoltott kepek' ], true ) ) {
			return true;
		}

		return false;
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 */
	public function normalizeMetaValue( $value ) {
		if ( is_object( $value ) ) {
			$value = (array) $value;
		}

		if ( is_array( $value ) ) {
			$normalized = [];
			foreach ( $value as $key => $item ) {
				$normalized[ $key ] = $this->normalizeMetaValue( $item );
			}
			$value = $normalized;
		}

		if ( is_string( $value ) ) {
			$value = $this->redactSensitivePath( $value );
			if ( strlen( $value ) > self::MAX_META_VALUE_LENGTH ) {
				return substr( $value, 0, self::MAX_META_VALUE_LENGTH );
			}
		}

		return $value;
	}

	private function redactSensitivePath( string $value ): string {
		if ( preg_match( '#^[A-Za-z]:\\\\#', $value ) || strpos( $value, '/wp-content/uploads/' ) !== false ) {
			$basename = wp_basename( $value );
			return $basename !== '' ? $basename : $value;
		}

		return $value;
	}
}
