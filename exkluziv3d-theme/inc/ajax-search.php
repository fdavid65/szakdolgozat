<?php
/**
 * AJAX Élő Kereső Logika
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function exkluziv3d_live_search_handler() {
    check_ajax_referer('exkluziv3d_search_nonce', 'security');

    $term = isset($_POST['term']) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';

    if (empty($term)) {
        wp_die();
    }

    $args = array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 5,
        's'              => $term,
        'tax_query'      => array(
            array(
                'taxonomy' => 'product_visibility',
                'field'    => 'name',
                'terms'    => 'exclude-from-search',
                'operator' => 'NOT IN',
            ),
        ),
    );

    $query = new WP_Query($args);

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            global $product;
            ?>
            <a href="<?php echo esc_url( get_permalink() ); ?>" class="search-result-item d-flex align-items-center p-3 border-bottom text-decoration-none text-dark">
                <div class="result-image me-3">
                    <?php echo wp_kses_post( $product->get_image('thumbnail', array('class' => 'rounded', 'style' => 'width: 50px; height: 50px; object-fit: cover;')) ); ?>
                </div>
                <div class="result-details">
                    <h6 class="result-title mb-1 fw-bold"><?php echo esc_html( get_the_title() ); ?></h6>
                    <div class="result-price text-primary fw-bold small">
                        <?php echo wp_kses_post( $product->get_price_html() ); ?>
                    </div>
                </div>
            </a>
            <?php
        }
        echo '<a href="' . esc_url( home_url( '/?s=' . rawurlencode( $term ) ) ) . '" class="search-result-item view-all-results d-block text-center p-3 fw-bold text-primary">Összes találat megtekintése &raquo;</a>';
    } else {
        echo '<div class="search-no-results p-4 text-center text-muted">Nincs találat erre: "<strong>' . esc_html($term) . '</strong>"</div>';
    }

    wp_reset_postdata();
    wp_die();
}

add_action('wp_ajax_exkluziv3d_live_search', 'exkluziv3d_live_search_handler');
add_action('wp_ajax_nopriv_exkluziv3d_live_search', 'exkluziv3d_live_search_handler');