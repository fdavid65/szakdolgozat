<?php
/**
 * Empty cart page - Modern Bootstrap Layout
 */

defined( 'ABSPATH' ) || exit;

?>

<div class="container py-5 my-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6 text-center">
            
            <div class="empty-cart-wrapper bg-white p-5 rounded-4 shadow-sm border border-light">
                <!-- Ikon -->
                <div class="mb-4 text-muted" style="opacity: 0.2;">
                    <i class="bi bi-cart-x" style="font-size: 6rem;"></i>
                </div>

                <!-- Cím -->
                <h1 class="h2 fw-bold mb-3"><?php esc_html_e( 'A kosarad jelenleg üres', 'woocommerce' ); ?></h1>
                
                <!-- Szöveg -->
                <p class="text-muted mb-5 fs-5">
                    <?php esc_html_e( 'Úgy tűnik, még nem választottál semmit. Nézz szét termékeink között, biztosan találsz valami kedvedre valót!', 'exkluziv3d-theme' ); ?>
                </p>

                <!-- Gomb -->
                <p class="return-to-shop">
                    <a class="btn btn-primary btn-lg px-5 rounded-pill fw-bold shadow-sm button wc-backward" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>">
                        <?php esc_html_e( 'Vásárlás folytatása', 'woocommerce' ); ?>
                    </a>
                </p>
            </div>

        </div>
    </div>
</div>