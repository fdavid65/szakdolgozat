<?php
/**
 * The template for displaying product content within loops
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Ellenőrizzük, hogy a termék nem üres-e
if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}

$ex3d_aos_index = (int) wc_get_loop_prop( 'ex3d_aos_index', 0 );
$loop_delay     = $ex3d_aos_index * 120;
?>

<!-- Bootstrap Grid Oszlop -->
<li <?php wc_product_class( 'col-12 col-sm-6 col-lg-4 mb-4 px-lg-2', $product ); ?> data-aos="fade-up" data-aos-delay="<?php echo esc_attr( $loop_delay ); ?>">
	
    <div class="card h-100 product-card border-0 shadow-sm text-center">
        
        <!-- Akciós plecsni -->
        <?php if ( $product->is_on_sale() ) : ?>
            <span class="badge bg-danger position-absolute top-0 end-0 m-3 rounded-pill">
                <?php esc_html_e( 'Akció!', 'exkluziv3d-theme' ); ?>
            </span>
        <?php endif; ?>

        <!-- Termék Link (Képhez) -->
        <a href="<?php the_permalink(); ?>" class="d-block overflow-hidden">
            <?php 
                // Kép megjelenítése
                echo $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'card-img-top' ) ); 
            ?>
        </a>

        <div class="card-body d-flex flex-column">
            
            <!-- Cím -->
            <h5 class="card-title product-title">
                <a href="<?php the_permalink(); ?>" class="text-decoration-none text-dark">
                    <?php the_title(); ?>
                </a>
            </h5>

            <?php if ( function_exists( 'ex3d_product_has_customization' ) && ex3d_product_has_customization( $product ) ) : ?>
                <p class="small text-muted mb-2 d-flex justify-content-center align-items-center">
                    <i class="bi bi-stars me-1" aria-hidden="true"></i>
                    <span><?php esc_html_e( 'Egyedileg személyre szabható', 'exkluziv3d-theme' ); ?></span>
                </p>
            <?php endif; ?>

            <!-- Értékelés (Csillagok) -->
            <?php if ( wc_review_ratings_enabled() ) : ?>
                <div class="mb-2 d-flex justify-content-center">
                    <?php 
                    $rating_count = $product->get_rating_count();
                    $review_count = $product->get_review_count();
                    $average      = $product->get_average_rating();

                    if ( $rating_count > 0 ) :
                        echo wc_get_rating_html( $average, $rating_count );
                    endif; 
                    ?>
                </div>
            <?php endif; ?>

            <!-- Ár -->
            <div class="mt-auto">
                <p class="card-text price fw-bold text-primary fs-5 mb-3">
                    <?php echo $product->get_price_html(); ?>
                </p>
                
                <!-- Gomb -->
                <?php woocommerce_template_loop_add_to_cart(); ?>
            </div>

        </div>
    </div>
</li>