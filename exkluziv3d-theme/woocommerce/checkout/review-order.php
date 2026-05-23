<?php
/**
 * Review order table – Bootstrap 5 responsive override
 * Exkluziv3D theme
 *
 * @package WooCommerce\Templates
 * @version 5.2.0
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="ex3d-review-order woocommerce-checkout-review-order-table">

	<?php do_action( 'woocommerce_review_order_before_cart_contents' ); ?>

	<!-- Termékek -->
	<div class="ex3d-review-header d-none d-sm-flex">
		<span class="ex3d-review-col-product"><?php esc_html_e( 'Termék', 'exkluziv3d-theme' ); ?></span>
		<span class="ex3d-review-col-total"><?php esc_html_e( 'Részösszeg', 'exkluziv3d-theme' ); ?></span>
	</div>

	<div class="ex3d-review-items">
		<?php
		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
			$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );

			if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				continue;
			}

			$product_name = apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key );
			$item_data    = wc_get_formatted_cart_item_data( $cart_item );
			$qty_html     = apply_filters( 'woocommerce_checkout_cart_item_quantity', '<span class="ex3d-review-qty">&times;&nbsp;' . $cart_item['quantity'] . '</span>', $cart_item, $cart_item_key );
			$subtotal     = apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key );
			?>
			<div class="ex3d-review-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
				<div class="ex3d-review-item-name">
					<?php echo wp_kses_post( $product_name ); ?>
					<?php echo $qty_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php if ( $item_data ) : ?>
						<div class="ex3d-review-item-data"><?php echo $item_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<?php endif; ?>
				</div>
				<div class="ex3d-review-item-total">
					<span class="d-sm-none ex3d-review-mobile-label"><?php esc_html_e( 'Részösszeg:', 'exkluziv3d-theme' ); ?></span>
					<?php echo $subtotal; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<?php do_action( 'woocommerce_review_order_after_cart_contents' ); ?>

	<!-- Összesítő sorok -->
	<div class="ex3d-review-totals">
		<?php
		$cart_fees = WC()->cart->get_fees();
		$has_shipping_section = ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) || ! empty( $cart_fees );
		?>

		<!-- Részösszeg -->
		<div class="ex3d-review-totals-row">
			<span><?php esc_html_e( 'Részösszeg', 'exkluziv3d-theme' ); ?></span>
			<span><?php wc_cart_totals_subtotal_html(); ?></span>
		</div>

		<!-- Kuponok -->
		<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
			<div class="ex3d-review-totals-row ex3d-review-coupon coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
				<span><?php wc_cart_totals_coupon_label( $coupon ); ?></span>
				<span><?php wc_cart_totals_coupon_html( $coupon ); ?></span>
			</div>
		<?php endforeach; ?>

		<?php if ( $has_shipping_section ) : ?>
			<div class="ex3d-review-section-title">
				<span><?php esc_html_e( 'Szállítás', 'exkluziv3d-theme' ); ?></span>
			</div>
		<?php endif; ?>

		<!-- Szállítás -->
		<?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>
			<?php
			do_action( 'woocommerce_review_order_before_shipping' );

			$shipping_label = '';
			$shipping_cost  = '';
			$pickup_label   = '';
			$packages       = WC()->shipping()->get_packages();
			$chosen_methods = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods' ) : array();

			if ( ! empty( $packages ) && isset( $packages[0]['rates'] ) ) {
				$chosen_id = isset( $chosen_methods[0] ) ? $chosen_methods[0] : '';
				if ( $chosen_id && isset( $packages[0]['rates'][ $chosen_id ] ) ) {
					$chosen_rate    = $packages[0]['rates'][ $chosen_id ];
					$shipping_label = $chosen_rate->get_label();
					$shipping_cost  = wc_price( $chosen_rate->get_cost() );
				}
			}

			if ( $shipping_label ) :
				$pickup_label = preg_replace( '/^\s*Átvevőhely\s*:\s*/u', '', $shipping_label );
				if ( '' === trim( (string) $pickup_label ) ) {
					$pickup_label = $shipping_label;
				}
				?>
				<div class="ex3d-review-totals-row ex3d-review-shipping-row">
					<span><?php echo esc_html( sprintf( 'Átvevőhely: %s', $pickup_label ) ); ?></span>
					<span class="ex3d-review-shipping-value"><?php echo wp_kses_post( $shipping_cost ); ?></span>
				</div>
				<?php
			else :
				wc_cart_totals_shipping_html();
			endif;

			do_action( 'woocommerce_review_order_after_shipping' );
			?>
		<?php endif; ?>

		<!-- Díjak -->
		<?php foreach ( $cart_fees as $fee ) : ?>
			<div class="ex3d-review-totals-row ex3d-review-fee">
				<span><?php echo esc_html( $fee->name ); ?></span>
				<span><?php wc_cart_totals_fee_html( $fee ); ?></span>
			</div>
		<?php endforeach; ?>

		<!-- Adó (ha szükséges) -->
		<?php if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) : ?>
			<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
				<?php foreach ( WC()->cart->get_tax_totals() as $code => $tax ) : ?>
					<div class="ex3d-review-totals-row ex3d-review-tax tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
						<span><?php echo esc_html( $tax->label ); ?></span>
						<span><?php echo wp_kses_post( $tax->formatted_amount ); ?></span>
					</div>
				<?php endforeach; ?>
			<?php else : ?>
				<div class="ex3d-review-totals-row ex3d-review-tax">
					<span><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></span>
					<span><?php wc_cart_totals_taxes_total_html(); ?></span>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>

		<!-- Végösszeg -->
		<div class="ex3d-review-totals-row ex3d-review-grand-total">
			<span><?php esc_html_e( 'Összeg', 'exkluziv3d-theme' ); ?></span>
			<span><?php wc_cart_totals_order_total_html(); ?></span>
		</div>

		<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>

	</div>

</div>
