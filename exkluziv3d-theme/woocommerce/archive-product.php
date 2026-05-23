<?php
/**
 * The Template for displaying product archives, including the main shop page which is a post type archive
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );
?>

<div class="container py-5">
    
    <!-- Cím és morzsamenü sáv -->
    <div class="row mb-4 align-items-center" data-aos="fade-up">
        <div class="col-12">
            <h1 class="woocommerce-products-header__title page-title text-center mb-3">
                <?php woocommerce_page_title(); ?>
            </h1>
            <?php do_action( 'woocommerce_archive_description' ); ?>
        </div>
    </div>

    <!-- Mobil Szűrő Gomb (Csak mobilon látszik) -->
    <div class="row d-lg-none mb-4" data-aos="fade-up" data-aos-delay="80">
        <div class="col-12">
            <button class="btn btn-primary w-100 d-flex justify-content-between align-items-center" type="button" data-bs-toggle="offcanvas" data-bs-target="#shopSidebar" aria-controls="shopSidebar">
                <span><i class="bi bi-funnel-fill me-2"></i> Szűrők és Kategóriák</span>
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>

    <div class="row">
        
        <!-- =============================================== -->
        <!-- OLDALSÁV (Sidebar) -->
        <!-- Az 'offcanvas-lg' teszi lehetővé, hogy mobilon modal legyen, desktopon oszlop -->
        <!-- =============================================== -->
        <div class="col-lg-3">
            <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="shopSidebar" aria-labelledby="shopSidebarLabel">
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title" id="shopSidebarLabel">Szűrés</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#shopSidebar" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body d-block p-4 p-lg-0">
    
                    <!-- 1. KATEGÓRIÁK -->
                    <div class="widget mb-4 p-4 bg-white rounded shadow-sm border border-light">
                        <h5 class="widget-title mb-3 fw-bold border-bottom pb-2"><?php esc_html_e('Kategóriák', 'exkluziv3d-theme'); ?></h5>
                        <ul class="list-unstyled mb-0 shop-categories-list">
                            <?php
                            // Lekérjük a fő kategóriákat
                            $categories = get_terms( array(
                                'taxonomy'   => 'product_cat',
                                'hide_empty' => true,
                                'parent'     => 0, // Csak a szülők
                            ) );

                            if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
                                foreach ( $categories as $category ) {
                                    // Megnézzük, hogy ez-e az aktív kategória
                                    $active_class = ( is_product_category( $category->slug ) ) ? 'text-primary fw-bold' : 'text-dark';
                                    
                                    echo '<li class="mb-2 d-flex justify-content-between align-items-center">';
                                    echo '<a href="' . esc_url( get_term_link( $category ) ) . '" class="text-decoration-none ' . esc_attr( $active_class ) . '">' . esc_html( $category->name ) . '</a>';
                                    echo '<span class="badge bg-light text-secondary rounded-pill">' . esc_html( $category->count ) . '</span>';
                                    echo '</li>';
                                }
                            } else {
                                echo '<li class="text-muted small">Nincsenek kategóriák.</li>';
                            }
                            ?>
                        </ul>
                    </div>

                    <!-- 2. ÁRSZŰRŐ (WooCommerce Shortcode) -->
                    <!-- Mivel ez komplex logika, a legjobb a gyári logikát használni, de a saját konténerünkben -->
                    <!-- <div class="widget mb-4 p-4 bg-white rounded shadow-sm border border-light">
                        <h5 class="widget-title mb-3 fw-bold border-bottom pb-2"><?php esc_html_e('Ár', 'exkluziv3d-theme'); ?></h5>
                        <?php 
                            // A widget_price_filter osztály fontos a JS működéséhez!
                            // the_widget( 'WC_Widget_Price_Filter', array( 'title' => '' ) ); 
                        ?>
                    </div> -->

                    <!-- 3. SZÍNEK (Hardcoded Attribute List) -->
                    <!-- <div class="widget mb-4 p-4 bg-white rounded shadow-sm border border-light">
                        <h5 class="widget-title mb-3 fw-bold border-bottom pb-2"><?php esc_html_e('Szín', 'exkluziv3d-theme'); ?></h5>
                        <div class="color-swatches d-flex flex-wrap gap-2">
                            <?php
                            // 'pa_szin' az attribútum slugja. Ellenőrizd az adminban! Ha nálad más, írd át.
                            // $colors = get_terms( array(
                            //     'taxonomy'   => 'pa_szin',
                            //     'hide_empty' => true,
                            // ) );

                            // if ( ! empty( $colors ) && ! is_wp_error( $colors ) ) {
                            //     foreach ( $colors as $color ) {
                            //         // Itt trükközünk: a leírásban vagy meta adatban tárolhatnánk a hex kódot.
                            //         // Ha nincs meta, a név alapján próbálunk színt adni (pl. 'piros' -> 'red'), 
                            //         // vagy egy alapértelmezett színt használunk.
                                    
                            //         // Most egyszerűsítve: kiírjuk a nevét badge-ként, de stílusozhatjuk később pöttyé.
                                    
                            //         // Ellenőrizzük, hogy aktív-e a szűrő
                            //         $is_active = isset( $_GET['filter_szin'] ) && in_array( $color->slug, explode( ',', $_GET['filter_szin'] ) );
                            //         $active_class = $is_active ? 'border-primary bg-primary text-white' : 'border-light bg-light text-dark';

                            //         // Link összeállítása a szűréshez
                            //         $link = add_query_arg( 'filter_szin', $color->slug ); // Ez egy nagyon alap link, a Woo ennél okosabb, de startnak jó.
                                    
                            //         echo '<a href="' . esc_url( $link ) . '" class="badge ' . $active_class . ' text-decoration-none p-2 border" title="' . esc_attr( $color->name ) . '">' . esc_html( $color->name ) . '</a>';
                            //     }
                            // }
                            ?>
                        </div>
                    </div> -->

                    <!-- 4. CÍMKÉK -->
                    <!-- <div class="widget mb-4 p-4 bg-white rounded shadow-sm border border-light">
                        <h5 class="widget-title mb-3 fw-bold border-bottom pb-2"><?php esc_html_e('Címkék', 'exkluziv3d-theme'); ?></h5>
                        <div class="tagcloud d-flex flex-wrap gap-2">
                            <?php
                            // $tags = get_terms( array(
                            //     'taxonomy'   => 'product_tag',
                            //     'hide_empty' => true,
                            //     'number'     => 10, 
                            // ) );

                            // if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) {
                            //     foreach ( $tags as $tag ) {
                            //         echo '<a href="' . esc_url( get_term_link( $tag ) ) . '" class="badge bg-light text-secondary border border-light text-decoration-none fw-normal p-2">' . esc_html( $tag->name ) . '</a>';
                            //     }
                            // }
                            ?>
                        </div>
                    </div> -->

                </div>
            </div>
        </div>

        <!-- =============================================== -->
        <!-- TERMÉK RÁCS (Product Grid) -->
        <!-- =============================================== -->
        <div class="col-lg-9">
            
            <div id="main-product-grid">
                <?php if ( woocommerce_product_loop() ) : ?>

                    <!-- Felső sáv: Találatok száma + Rendezés -->
                    <div class="shop-toolbar d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 p-3 bg-light rounded">
                        <div class="result-count mb-2 mb-md-0" data-aos="fade-up" data-aos-delay="80">
                            <?php
                            $result_total = (int) wc_get_loop_prop( 'total' );

                            // Magyar nevelo a szam elott: gyakori esetekre javitva (pl. 1 -> az, 3 -> a, 5 -> az).
                            $article = 'a';
                            if ( $result_total < 10 && in_array( $result_total, array( 1, 5 ), true ) ) {
                                $article = 'az';
                            }
                            ?>

                            <?php if ( $result_total > 0 ) : ?>
                                <span><?php echo esc_html( sprintf( 'Mind %s %d találat megjelenítve', $article, $result_total ) ); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="ordering" data-aos="fade-up" data-aos-delay="140">
                            <?php woocommerce_catalog_ordering(); ?>
                        </div>
                    </div>

                    <!-- Termékek Loop -->
                    <?php
                    woocommerce_product_loop_start();

                    if ( wc_get_loop_prop( 'total' ) ) {
                        $ex3d_aos_index = 0;
                        while ( have_posts() ) {
                            the_post();
                            wc_set_loop_prop( 'ex3d_aos_index', $ex3d_aos_index );
                            $ex3d_aos_index++;
                            do_action( 'woocommerce_shop_loop' );
                            wc_get_template_part( 'content', 'product' );
                        }
                    }

                    woocommerce_product_loop_end();
                    ?>

                    <!-- Lapozó -->
                    <div class="shop-pagination mt-5 d-flex justify-content-center" data-aos="fade-up" data-aos-delay="120">
                        <?php woocommerce_pagination(); ?>
                    </div>

                <?php else : ?>
                    <?php do_action( 'woocommerce_no_products_found' ); ?>
                <?php endif; ?>
            </div>

            <!-- Loader animáció (AJAX-hoz) -->
            <div id="shop-loader" class="text-center py-5 d-none">
                <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                    <span class="visually-hidden">Betöltés...</span>
                </div>
            </div>

        </div>
    </div>
</div>

<?php
get_footer( 'shop' );