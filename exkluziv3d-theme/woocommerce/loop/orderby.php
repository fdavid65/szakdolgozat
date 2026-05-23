<?php
/**
 * Show options for ordering using Bootstrap Dropdown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Aktuális rendezési mód lekérése a felirathoz
$catalog_orderby_options = apply_filters( 'woocommerce_catalog_orderby', array(
    'menu_order' => __( 'Alapértelmezett rendezés', 'woocommerce' ),
    'popularity' => __( 'Rendezés népszerűség szerint', 'woocommerce' ),
    'rating'     => __( 'Rendezés átlag értékelés szerint', 'woocommerce' ),
    'date'       => __( 'Rendezés legújabb alapján', 'woocommerce' ),
    'price'      => __( 'Rendezés: ár szerint növekvő', 'woocommerce' ),
    'price-desc' => __( 'Rendezés: ár szerint csökkenő', 'woocommerce' ),
) );

$orderby = isset( $_GET['orderby'] ) ? wc_clean( wp_unslash( $_GET['orderby'] ) ) : 'menu_order';
$current_label = isset( $catalog_orderby_options[$orderby] ) ? $catalog_orderby_options[$orderby] : $catalog_orderby_options['menu_order'];
?>

<div class="dropdown woocommerce-ordering-dropdown mb-4 text-end">
    <button class="btn btn-orderby dropdown-toggle shadow-sm" type="button" id="orderbyDropdown" data-bs-toggle="dropdown" aria-expanded="false">
        <?php echo esc_html( $current_label ); ?>
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="orderbyDropdown">
        <?php foreach ( $catalog_orderby_options as $id => $name ) : ?>
            <li>
                <a class="dropdown-item <?php echo ( $orderby === $id ) ? 'active' : ''; ?>" 
                   href="<?php echo esc_url( add_query_arg( 'orderby', $id ) ); ?>">
                    <?php echo esc_html( $name ); ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>