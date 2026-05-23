<?php
/**
 * My Account Page - Horizontal Layout
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="container py-5">
    
    <!-- Cím -->
    <div class="row mb-4">
        <div class="col-12 text-center">
            <h1 class="fw-bold mb-4"><?php esc_html_e( 'Fiókom', 'woocommerce' ); ?></h1>
        </div>
    </div>

    <!-- Menü (Felül, vízszintesen) -->
    <div class="account-navigation-wrapper mb-5">
        <?php do_action( 'woocommerce_account_navigation' ); ?>
    </div>

    <!-- Tartalom -->
    <div class="woocommerce-MyAccount-content">
        <?php do_action( 'woocommerce_account_content' ); ?>
    </div>

</div>