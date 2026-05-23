<?php
/**
 * Cart totals
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart-totals.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.9.0
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="cart_totals b1st-cart-totals card <?php echo ( WC()->customer->has_calculated_shipping() ) ? 'calculated_shipping' : ''; ?>">
    <div class="card-body">
        <?php do_action( 'woocommerce_before_cart_totals' ); ?>

        <h2 class="b1st-cart-totals-title" style="margin-top: 1.25rem;"><?php esc_html_e( 'Kosár összesítő', 'exkluziv3d-theme' ); ?></h2>

        <div class="b1st-cart-totals-row">
            <span><?php esc_html_e( 'Részösszeg', 'exkluziv3d-theme' ); ?></span>
            <strong><?php wc_cart_totals_subtotal_html(); ?></strong>
        </div>

        <?php if ( WC()->cart->needs_shipping() ) : ?>
            <div class="b1st-cart-totals-row b1st-cart-shipping-placeholder-row">
                <span><?php esc_html_e( 'Szállítás', 'exkluziv3d-theme' ); ?></span>
                <strong><?php esc_html_e( 'A következő oldalon kerül hozzáadásra', 'exkluziv3d-theme' ); ?></strong>
            </div>
        <?php endif; ?>

        <?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
            <div class="b1st-cart-totals-row b1st-cart-coupon-row coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
                <span><?php wc_cart_totals_coupon_label( $coupon ); ?></span>
                <strong><?php wc_cart_totals_coupon_html( $coupon ); ?></strong>
            </div>
        <?php endforeach; ?>

        <?php if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) : ?>
            <?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
                <?php foreach ( WC()->cart->get_tax_totals() as $code => $tax ) : ?>
                    <div class="b1st-cart-totals-row b1st-cart-tax-row tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
                        <span><?php echo esc_html( $tax->label ); ?></span>
                        <strong><?php echo wp_kses_post( $tax->formatted_amount ); ?></strong>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="b1st-cart-totals-row b1st-cart-tax-row tax-total">
                    <span><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></span>
                    <strong><?php wc_cart_totals_taxes_total_html(); ?></strong>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="b1st-cart-totals-row b1st-cart-grand-total">
            <span><?php esc_html_e( 'Termékek végösszege', 'exkluziv3d-theme' ); ?></span>
            <strong>
                <?php
                $b1st_product_total = (float) WC()->cart->get_cart_contents_total() + (float) WC()->cart->get_cart_contents_tax();
                echo wp_kses_post( wc_price( $b1st_product_total ) );
                ?>
            </strong>
        </div>

        <p class="b1st-cart-shipping-note my-3">
            <?php esc_html_e( 'A szállítási díj a pénztár következő lépésében kerül hozzáadásra.', 'exkluziv3d-theme' ); ?>
        </p>

        <div class="wc-proceed-to-checkout b1st-proceed-wrap">
            <?php do_action( 'woocommerce_proceed_to_checkout' ); ?>
        </div>

        <?php do_action( 'woocommerce_after_cart_totals' ); ?>
    </div>
</div>