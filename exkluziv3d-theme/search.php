<?php

/* Keresési találatok oldal */

get_header();

$search_term = get_search_query();
?>

<div class="container py-5 search-results-page">
    
    <!-- Főcím -->
    <div class="row mb-5 text-center">
        <div class="col-12">
            <h1 class="page-title display-5 fw-bold">
                <?php _e('Keresési találatok erre:', 'exkluziv3d-theme'); ?> 
                <span class="text-primary search-term-highlight"><?php echo esc_html($search_term); ?></span>
            </h1>
        </div>
    </div>

    <?php
    // Termékek lekérdezése
    $product_args = array(
        'post_type'      => 'product',
        's'              => $search_term,
        'posts_per_page' => -1, // Az összes találat megjelenítése
        'post_status'    => 'publish'
    );
    $product_query = new WP_Query($product_args);

    if ($product_query->have_posts()) : ?>
        
        <section class="search-results-products mb-5 pb-5 border-bottom">
            <h2 class="h4 fw-bold mb-4"><?php _e('Találatok a termékek között', 'exkluziv3d-theme'); ?></h2>
            
            <!-- 4 oszlopos Grid -->
            <div class="row g-4">
                <?php while ($product_query->have_posts()) : $product_query->the_post(); 
                    global $product;
                ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <article class="card h-100 product-card border-0 shadow-sm">
                            <!-- Termék kép -->
                            <a href="<?php the_permalink(); ?>" class="d-block overflow-hidden text-decoration-none">
                                <?php 
                                if (has_post_thumbnail()) {
                                    echo $product->get_image('woocommerce_thumbnail', array('class' => 'card-img-top img-fluid p-3', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => get_the_title()));
                                } else {
                                    echo '<img src="' . esc_url( wc_placeholder_img_src('woocommerce_thumbnail') ) . '" class="card-img-top img-fluid p-3" loading="lazy" decoding="async" alt="' . esc_attr( get_the_title() ) . '">';
                                }
                                ?>
                            </a>
                            
                            <div class="card-body d-flex flex-column text-center">
                                <!-- Cím -->
                                <h3 class="h5 fw-bold mb-3">
                                    <a href="<?php the_permalink(); ?>" class="text-dark text-decoration-none">
                                        <?php the_title(); ?>
                                    </a>
                                </h3>

                                <?php if ( function_exists( 'ex3d_product_has_customization' ) && ex3d_product_has_customization( $product ) ) : ?>
                                    <p class="small text-muted mb-2 d-flex justify-content-center align-items-center">
                                        <i class="bi bi-stars me-1" aria-hidden="true"></i>
                                        <span><?php esc_html_e( 'Egyedileg személyre szabható', 'exkluziv3d-theme' ); ?></span>
                                    </p>
                                <?php endif; ?>

                                <div class="mt-auto">
                                    <!-- Ár -->
                                    <p class="fw-bold fs-4 text-primary mb-3">
                                        <?php echo wp_kses_post( $product->get_price_html() ); ?>
                                    </p>
                                    
                                    <?php 
                                    $is_customizable = function_exists( 'ex3d_product_has_customization' ) ? ex3d_product_has_customization( $product ) : false;

                                    if ( $product->is_type('variable') ) : ?>
                                        <a href="<?php the_permalink(); ?>" class="btn btn-outline-primary w-100 fw-bold search-options-btn">
                                            <?php _e('Opciók választása', 'exkluziv3d-theme'); ?>
                                        </a>
                                    <?php elseif ( $is_customizable ) : ?>
                                        <a href="<?php the_permalink(); ?>" class="btn btn-primary w-100 fw-bold">
                                            <?php _e('Személyre szabom', 'exkluziv3d-theme'); ?>
                                        </a>
                                    <?php elseif ( $product->is_type('simple') && $product->is_purchasable() && $product->is_in_stock() ) : ?>
                                        <a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
                                           data-quantity="1"
                                           data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"
                                           data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                                           class="btn btn-primary w-100 fw-bold add_to_cart_button ajax_add_to_cart"
                                           rel="nofollow">
                                            <?php _e('Kosárba teszem', 'exkluziv3d-theme'); ?>
                                        </a>
                                    <?php else : ?>
                                        <a href="<?php the_permalink(); ?>" class="btn btn-outline-dark w-100 fw-bold">
                                            <?php _e('Részletek', 'exkluziv3d-theme'); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endwhile; ?>
            </div>
        </section>

    <?php 
    endif; 
    wp_reset_postdata(); 
    ?>

    <?php
    // Cikkek lekérdezése
    $post_args = array(
        'post_type'      => 'post',
        's'              => $search_term,
        'posts_per_page' => -1,
        'post_status'    => 'publish'
    );
    $post_query = new WP_Query($post_args);

    if ($post_query->have_posts()) : ?>
        
        <section class="search-results-posts mt-4">
            <h2 class="h4 fw-bold mb-4"><?php _e('Találatok a cikkek között', 'exkluziv3d-theme'); ?></h2>
            
            <!-- 4 oszlopos Grid -->
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                <?php while ($post_query->have_posts()) : $post_query->the_post(); ?>
                    <div class="col">
                        <div class="card h-100 border-0 shadow-sm" style="background-color: #f8f9fa;">
                            <!-- Cikk kép -->
                            <a href="<?php the_permalink(); ?>" class="d-block overflow-hidden rounded-top position-relative" style="height: 200px;">
                                <?php if (has_post_thumbnail()) : ?>
                                    <?php the_post_thumbnail('medium', array('class' => 'w-100 h-100 object-fit-cover')); ?>
                                <?php else : ?>
                                    <img src="<?php echo get_template_directory_uri(); ?>/assets/images/fallback-image.png" class="w-100 h-100 object-fit-cover" alt="Placeholder">
                                <?php endif; ?>
                            </a>
                            
                            <div class="card-body d-flex flex-column p-4">
                                <!-- Cím -->
                                <h5 class="card-title h6 fw-bold mb-3">
                                    <a href="<?php the_permalink(); ?>" class="text-dark text-decoration-none">
                                        <?php the_title(); ?>
                                    </a>
                                </h5>
                                
                                <!-- Kivonat -->
                                <div class="card-text small text-muted mb-4 flex-grow-1">
                                    <?php echo wp_trim_words(get_the_excerpt(), 15); ?>
                                </div>
                                
                                <!-- Gomb -->
                                <a href="<?php the_permalink(); ?>" class="btn btn-primary text-white fw-bold w-100 mt-auto">
                                    <?php _e('Tovább olvasom', 'exkluziv3d-theme'); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </section>

    <?php 
    endif;
    wp_reset_postdata();
    ?>

    <?php 
    // Nincs találat sem termékekre, sem cikkekre
    if (!$product_query->have_posts() && !$post_query->have_posts()) : ?>
        <div class="alert alert-warning text-center py-5 rounded-3 shadow-sm">
            <i class="bi bi-search fs-1 mb-3 d-block text-secondary"></i>
            <h3 class="h5 fw-bold"><?php _e('Sajnos nincs találat erre:', 'exkluziv3d-theme'); ?> "<?php echo esc_html($search_term); ?>"</h3>
            <p class="text-muted"><?php _e('Próbálj meg más kulcsszavakkal keresni, vagy nézz szét a kategóriáink között.', 'exkluziv3d-theme'); ?></p>
            <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="btn btn-primary mt-3 px-4"><?php _e('Irány a Bolt', 'exkluziv3d-theme'); ?></a>
        </div>
    <?php endif; ?>

</div>

<?php get_footer(); ?>