<?php
/**
 * A kezdőlap sablonja (Front Page)
 */

get_header(); ?>

<!-- =============================================== -->
<!-- 1. HERO SZEKCIÓ (Carousel) -->
<!-- =============================================== -->
<section id="hero" class="hero-carousel">
    <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
        <!-- Indikátorok -->
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="1. dia"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1" aria-label="2. dia"></button>
            <!-- <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button> -->
        </div>

        <!-- Slide-ok -->
        <div class="carousel-inner">
            <!-- Slide 1 -->
            <div class="carousel-item active">
                <picture class="position-absolute top-0 start-0 w-100 h-100">
                    <source srcset="<?php echo esc_url( get_template_directory_uri() . '/assets/images/hero-placeholder-4.webp' ); ?>" type="image/webp">
                    <img
                        src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/hero-placeholder-4.png' ); ?>"
                        class="w-100 h-100 object-fit-cover"
                        alt="3D nyomtatott targyak kezdolap hero kep"
                        fetchpriority="high"
                        decoding="async"
                    >
                </picture>
                <div class="carousel-caption container">
                    <h1 class="hero-title" data-aos="fade-right" data-aos-delay="200"><?php esc_html_e('Amikor az ötlet életre kel', 'exkluziv3d-theme'); ?></h1>
                    <p data-aos="fade-right" data-aos-delay="400"><?php esc_html_e('3D nyomtatott tárgyak, amelyekből projektek, ajándékok és történetek születnek.', 'exkluziv3d-theme'); ?></p>
                    <?php if ( class_exists( 'WooCommerce' ) ) : ?>
                        <a href="<?php echo esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ); ?>" class="btn btn-primary mt-3" data-aos="fade-right" data-aos-delay="600">
                            <?php esc_html_e('Nézd meg a termékeket!', 'exkluziv3d-theme'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Slide 2 -->
            <!-- <div class="carousel-item" style="background-image: url('<?php // echo get_template_directory_uri(); ?>/assets/images/hero-placeholder-2.png');">
                <div class="carousel-caption container">
                    <h2 class="h1"><?php // esc_html_e('Kreativitás Határok Nélkül', 'exkluziv3d-theme'); ?></h2>
                    <p><?php // esc_html_e('Tervezd meg, mi kinyomtatjuk. A legmodernebb technológiával dolgozunk.', 'exkluziv3d-theme'); ?></p>
                    <a href="#" class="btn btn-primary mt-3"><?php // esc_html_e('Ismerj meg minket', 'exkluziv3d-theme'); ?></a>
                </div>
            </div> -->

            <!-- Slide 3 -->
            <div class="carousel-item">
                <picture class="position-absolute top-0 start-0 w-100 h-100">
                    <source srcset="<?php echo esc_url( get_template_directory_uri() . '/assets/images/hero-placeholder-3.webp' ); ?>" type="image/webp">
                    <img
                        src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/hero-placeholder-3.png' ); ?>"
                        class="w-100 h-100 object-fit-cover"
                        alt="Egyedi 3D nyomtatas hero kep"
                        loading="lazy"
                        decoding="async"
                    >
                </picture>
                <div class="carousel-caption container">
                    <h2 class="hero-title"><?php esc_html_e('Van egy ötleted?', 'exkluziv3d-theme'); ?></h2>
                    <p><?php esc_html_e('Megtervezzük és kinyomtatjuk.', 'exkluziv3d-theme'); ?></p>
                    <a href="/egyedi-ajanlatkeres" class="btn btn-primary mt-3"><?php esc_html_e('Egyedi ajánlatkérés', 'exkluziv3d-theme'); ?></a>
                </div>
            </div>
        </div>

        <!-- Nyilak -->
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden"><?php esc_html_e('Előző', 'exkluziv3d-theme'); ?></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden"><?php esc_html_e('Következő', 'exkluziv3d-theme'); ?></span>
        </button>
    </div>
</section>

<?php if (class_exists('WooCommerce')) : ?>
<!-- =============================================== -->
<!-- 2. KIEMELT TERMÉKEK (WooCommerce) -->
<!-- =============================================== -->
<section id="featured-products" class="section-padding">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center" data-aos="fade-up">
                <h2 class="mb-4"><?php esc_html_e('Népszerű Termékeink', 'exkluziv3d-theme'); ?></h2>
                <p class="lead mb-5"><?php esc_html_e('Válogass vásárlóink kedvencei közül!', 'exkluziv3d-theme'); ?></p>
            </div>
        </div>
        <div class="row">
            <div class="col-12">
                <?php
                $featured_products_query = new WP_Query(
                    array(
                        'post_type'      => 'product',
                        'post_status'    => 'publish',
                        'posts_per_page' => 4,
                        'orderby'        => 'date',
                        'order'          => 'DESC',
                        'tax_query'      => array(
                            array(
                                'taxonomy' => 'product_visibility',
                                'field'    => 'name',
                                'terms'    => array( 'featured' ),
                                'operator' => 'IN',
                            ),
                        ),
                    )
                );
                ?>

                <?php if ( $featured_products_query->have_posts() ) : ?>
                    <div class="row g-4">
                        <?php $featured_index = 0; ?>
                        <?php while ( $featured_products_query->have_posts() ) : $featured_products_query->the_post(); ?>
                            <?php $product = wc_get_product( get_the_ID() ); ?>
                            <?php if ( ! $product ) { continue; } ?>
                            <div class="col-12 col-sm-6 col-lg-3" data-aos="fade-up" data-aos-delay="<?php echo esc_attr( $featured_index * 100 ); ?>">
                                <article class="card h-100 border-0 shadow-sm product-card">
                                    <a href="<?php the_permalink(); ?>" class="text-decoration-none">
                                        <?php if ( has_post_thumbnail() ) : ?>
                                            <?php the_post_thumbnail( 'woocommerce_thumbnail', array( 'class' => 'card-img-top img-fluid p-3', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => get_the_title() ) ); ?>
                                        <?php else : ?>
                                            <img src="<?php echo esc_url( wc_placeholder_img_src( 'woocommerce_thumbnail' ) ); ?>" class="card-img-top img-fluid p-3" loading="lazy" decoding="async" alt="<?php echo esc_attr( get_the_title() ); ?>">
                                        <?php endif; ?>
                                    </a>

                                    <div class="card-body d-flex flex-column text-center">
                                        <h3 class="h5 fw-bold mb-3">
                                            <a href="<?php the_permalink(); ?>" class="text-dark text-decoration-none"><?php the_title(); ?></a>
                                        </h3>

                                        <?php if ( function_exists( 'ex3d_product_has_customization' ) && ex3d_product_has_customization( $product ) ) : ?>
                                            <p class="small text-muted mb-2 d-flex justify-content-center align-items-center">
                                                <i class="bi bi-stars me-1" aria-hidden="true"></i>
                                                <span><?php esc_html_e( 'Egyedileg személyre szabható', 'exkluziv3d-theme' ); ?></span>
                                            </p>
                                        <?php endif; ?>

                                        <div class="mt-auto">
                                            <p class="fw-bold fs-4 text-primary mb-3"><?php echo wp_kses_post( $product->get_price_html() ); ?></p>

                                            <?php 
                                            $is_customizable = function_exists( 'ex3d_product_has_customization' ) ? ex3d_product_has_customization( $product ) : false;

                                            if ( $is_customizable ) : ?>
                                                <a href="<?php the_permalink(); ?>" class="btn btn-primary w-100 fw-bold">
                                                    <?php esc_html_e( 'Személyre szabom', 'exkluziv3d-theme' ); ?>
                                                </a>
                                            <?php elseif ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) : ?>
                                                <a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
                                                   data-quantity="1"
                                                   data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"
                                                   data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                                                   class="btn btn-primary w-100 fw-bold add_to_cart_button ajax_add_to_cart"
                                                   rel="nofollow">
                                                    <?php esc_html_e( 'Kosárba teszem', 'exkluziv3d-theme' ); ?>
                                                </a>
                                            <?php else : ?>
                                                <a href="<?php the_permalink(); ?>" class="btn btn-outline-dark w-100 fw-bold"><?php esc_html_e( 'Részletek', 'exkluziv3d-theme' ); ?></a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </article>
                            </div>
                            <?php $featured_index++; ?>
                        <?php endwhile; ?>
                    </div>
                    <?php wp_reset_postdata(); ?>
                <?php else : ?>
                    <p class="text-muted text-center mb-0"><?php esc_html_e( 'Jelenleg nincs kiemelt termék.', 'exkluziv3d-theme' ); ?></p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</section>
<?php endif; ?>

<!-- =============================================== -->
<!-- 3. FŐBB JELLEMZŐK (Features) -->
<!-- =============================================== -->
<section id="features" class="features-bar section-padding bg-light">
    <div class="container">
        <div class="col-12 text-center" data-aos="fade-up">
            <h2 class="mb-4"><?php esc_html_e('Miért válassz minket?', 'exkluziv3d-theme'); ?></h2>
            <p class="lead mb-5"><?php esc_html_e('Gyors szállítás, biztos garancia és közvetlen kapcsolat.', 'exkluziv3d-theme'); ?></p>
        </div>
        <div class="row text-center">
            
            <div class="col-lg-4 mb-4 mb-lg-0" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-item">
                    <div class="icon-wrapper">
                        <i class="bi bi-truck"></i>
                    </div>
                    <h3 class="mt-3 h5"><?php esc_html_e('Gyors Szállítás', 'exkluziv3d-theme'); ?></h3>
                    <p class="text-muted mb-0"><?php esc_html_e('Rendelésed 2–4 munkanap alatt megérkezik.', 'exkluziv3d-theme'); ?></p>
                </div>
            </div>

            <div class="col-lg-4 mb-4 mb-lg-0" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-item">
                    <div class="icon-wrapper">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </div>
                    <h3 class="mt-3 h5"><?php esc_html_e('14 Napos Elállás', 'exkluziv3d-theme'); ?></h3>
                    <p class="text-muted mb-0"><?php esc_html_e('Kivéve az egyedi, személyre szabott termékeket.', 'exkluziv3d-theme'); ?></p>
                </div>
            </div>

            <div class="col-lg-4" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-item">
                    <div class="icon-wrapper">
                        <i class="bi bi-chat-dots"></i>
                    </div>
                    <h3 class="mt-3 h5"><?php esc_html_e('Kérdésed Van?', 'exkluziv3d-theme'); ?></h3>
                    <p class="text-muted mb-0"><?php esc_html_e('Írj nekünk bátran az elérhetőségeinken.', 'exkluziv3d-theme'); ?></p>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- =============================================== -->
<!-- 4. PARALLAX SZEKCIÓ -->
<!-- =============================================== -->
<?php
$parallax_png_uri  = get_template_directory_uri() . '/assets/images/parallax-placeholder.png';
$parallax_webp_uri = get_template_directory_uri() . '/assets/images/parallax-placeholder.webp';
$parallax_webp_fs  = get_template_directory() . '/assets/images/parallax-placeholder.webp';
$has_parallax_webp = file_exists( $parallax_webp_fs );
$parallax_bg_uri   = $has_parallax_webp ? $parallax_webp_uri : $parallax_png_uri;
?>
<section class="parallax-section section-padding" style="background-image: url('<?php echo esc_url( $parallax_bg_uri ); ?>');">
    <div class="overlay"></div>
    <div class="container content text-center" data-aos="fade-in">
        <h2 class="h1"><?php esc_html_e('Prémium Minőség', 'exkluziv3d-theme'); ?></h2>
        <p class="lead mt-3"><?php esc_html_e('Minden alkotásban a legapróbb részletekre is odafigyelünk.', 'exkluziv3d-theme'); ?></p>
        <a href="<?php echo esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ); ?>" class="btn btn-primary btn-lg mt-4">
            <?php esc_html_e('Irány a bolt', 'exkluziv3d-theme'); ?>
        </a>
    </div>
</section>
        
<?php if (class_exists('WooCommerce')) : ?>
<!-- =============================================== -->
<!-- 5. KATEGÓRIÁK -->
<!-- =============================================== -->
<section id="categories" class="section-padding bg-white">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center" data-aos="fade-up">
                <h2 class="mb-5"><?php esc_html_e('Kategóriáink', 'exkluziv3d-theme'); ?></h2>
            </div>
        </div>
        <?php
        $ex3d_categories = get_terms(
              array(
                  'taxonomy'   => 'product_cat',
                  'hide_empty' => true,
                  'parent'     => 0,
                  'number'     => 8,
                  'orderby'    => 'menu_order',
                  'order'      => 'ASC',
              )
          );

        // Csak a kézzel megadott kategóriák jelennek meg (slug szerint):
        // $ex3d_category_slugs = array( 'cefet-joska' );

        // $ex3d_categories = get_terms(
        //     array(
        //         'taxonomy'   => 'product_cat',
        //         'hide_empty' => true,
        //         'slug'       => $ex3d_category_slugs,
        //         'orderby'    => 'slug__in',
        //     )
        // );
        ?>

        <?php if ( ! is_wp_error( $ex3d_categories ) && ! empty( $ex3d_categories ) ) : ?>
            <div class="row g-4 ex3d-category-grid">
                <?php foreach ( $ex3d_categories as $category ) : ?>
                    <?php
                    $category_link = get_term_link( $category );
                    if ( is_wp_error( $category_link ) ) {
                        continue;
                    }

                    $thumbnail_id = (int) get_term_meta( $category->term_id, 'thumbnail_id', true );
                    $image_src    = '';

                    if ( $thumbnail_id > 0 ) {
                        $image_src = wp_get_attachment_image_url( $thumbnail_id, 'woocommerce_thumbnail' );

                        if ( ! $image_src ) {
                            $image_src = wp_get_attachment_image_url( $thumbnail_id, 'medium_large' );
                        }

                        if ( ! $image_src ) {
                            $image_src = wp_get_attachment_url( $thumbnail_id );
                        }
                    }

                    if ( ! $image_src ) {
                        $image_src = wc_placeholder_img_src( 'woocommerce_thumbnail' );
                    }

                    ?>
                    <div class="col-12 col-sm-6 col-lg-3" data-aos="fade-up">
                        <article class="category-card">
                            <a class="category-card-link" href="<?php echo esc_url( $category_link ); ?>" aria-label="<?php echo esc_attr( $category->name ); ?>">
                                <div class="category-image-wrap">
                                    <img
                                        class="category-image"
                                        src="<?php echo esc_url( $image_src ); ?>"
                                        alt="<?php echo esc_attr( sprintf( 'Termekkategoria: %s', $category->name ) ); ?>"
                                        loading="lazy"
                                        decoding="async"
                                    />
                                </div>
                                <div class="category-overlay">
                                    <h3 class="category-title mb-0"><?php echo esc_html( $category->name ); ?></h3>
                                    <span class="category-count"><?php echo esc_html( number_format_i18n( $category->count ) ); ?>&nbsp;termék</span>
                                </div>
                            </a>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <div class="row">
                <div class="col-12 text-center text-muted">
                    <?php esc_html_e( 'Jelenleg nincs megjeleníthető kategória.', 'exkluziv3d-theme' ); ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php get_footer(); ?>