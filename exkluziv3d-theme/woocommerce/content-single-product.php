<?php
defined( 'ABSPATH' ) || exit;
global $product;

$video_data = ( function_exists( 'ex3d_get_product_video_meta' ) && $product )
    ? ex3d_get_product_video_meta( $product->get_id() )
    : array();

$has_video = ! empty( $video_data['type'] ) && ! empty( $video_data['url'] );
?>

<div id="product-<?php the_ID(); ?>" <?php wc_product_class( '', $product ); ?>>

    <!-- 1. MORZSAMENÜ FELÜL (Teljes szélességben) -->
    <div class="row mb-4" data-aos="fade-down" data-aos-duration="600">
        <div class="col-12">
            <nav class="breadcrumb-nav"><?php woocommerce_breadcrumb(); ?></nav>
        </div>
    </div>

    <div class="row g-5">
        
        <!-- 2. BAL OLDAL: Galéria -->
        <div class="col-lg-6" data-aos="fade-right" data-aos-duration="800" data-aos-delay="80">
            <div class="product-gallery-sticky" style="top: 100px;">
                <?php 
                $main_image_id = $product->get_image_id();
                $full_url      = $main_image_id ? wp_get_attachment_image_url( $main_image_id, 'full' ) : '';
                ?>

                <?php if ( $full_url ) : ?>
                <a href="<?php echo esc_url( $full_url ); ?>" class="glightbox d-block mb-3 rounded-4 overflow-hidden border shadow-sm bg-white" data-gallery="product-gallery" data-aos="zoom-in" data-aos-duration="700" data-aos-delay="140">
                    <?php echo $product->get_image( 'large', array( 'class' => 'img-fluid w-100' ) ); ?>
                </a>
                <?php endif; ?>

                <?php $gallery_ids = $product->get_gallery_image_ids(); ?>
                <?php if ( $gallery_ids || $has_video ) : ?>
                <div class="row g-2">
                    <?php if ( $has_video ) : ?>
                        <?php $video_thumb = ! empty( $video_data['thumb'] ) ? $video_data['thumb'] : $full_url; ?>
                        <div class="col-3" data-aos="fade-up" data-aos-duration="550" data-aos-delay="140">
                            <a href="<?php echo esc_url( $video_data['url'] ); ?>" 
                               class="glightbox d-block rounded-3 overflow-hidden border h-100 position-relative ex3d-product-video-thumb"
                               data-gallery="product-gallery" 
                               data-type="video"<?php if ( 'youtube' === $video_data['type'] ) : ?> data-source="youtube"<?php endif; ?>>
                                <?php if ( $video_thumb ) : ?>
                                    <img src="<?php echo esc_url( $video_thumb ); ?>" class="img-fluid object-fit-cover w-100 h-100" alt="<?php esc_attr_e( 'Termék videó', 'exkluziv3d-theme' ); ?>" />
                                <?php endif; ?>
                                <span class="ex3d-video-overlay d-flex align-items-center justify-content-center">
                                    <span class="ex3d-video-play rounded-circle shadow">
                                        <i class="bi bi-play-fill"></i>
                                    </span>
                                </span>
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if ( $gallery_ids ) : ?>
                        <?php foreach ( $gallery_ids as $index => $id ) : ?>
                        <div class="col-3" data-aos="fade-up" data-aos-duration="550" data-aos-delay="<?php echo esc_attr( 140 + ( (int) $index * 60 ) ); ?>">
                            <a href="<?php echo esc_url( wp_get_attachment_image_url( $id, 'full' ) ); ?>" class="glightbox d-block rounded-3 overflow-hidden border h-100" data-gallery="product-gallery">
                                <?php echo wp_get_attachment_image( $id, 'thumbnail', false, array( 'class' => 'img-fluid object-fit-cover w-100 h-100' ) ); ?>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 3. JOBB OLDAL: Adatok -->
        <div class="col-lg-6" data-aos="fade-left" data-aos-duration="800" data-aos-delay="120">
            <div class="summary-content">
                <h1 class="product_title display-5 fw-bold mb-3" data-aos="fade-up" data-aos-duration="650" data-aos-delay="160"><?php the_title(); ?></h1>

                <div class="short-desc mb-3 text-muted fs-5" data-aos="fade-up" data-aos-duration="650" data-aos-delay="220">
                    <?php echo apply_filters( 'woocommerce_short_description', $post->post_excerpt ); ?>
                </div>

                <div class="product-price-block mb-4" data-aos="fade-up" data-aos-duration="650" data-aos-delay="280">
                    <?php echo $product->get_price_html(); ?>
                </div>

                <div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-4" data-aos="fade-up" data-aos-duration="700" data-aos-delay="340">
                    <?php woocommerce_template_single_add_to_cart(); ?>
                </div>

                <div data-aos="fade-up" data-aos-duration="700" data-aos-delay="380">
                    <?php ex3d_render_customizable_variant_cta( $product ); ?>
                </div>

                <div class="product-meta small text-muted border-top pt-3" data-aos="fade-up" data-aos-duration="700" data-aos-delay="400">
                    <span class="d-block mb-1"><strong>Készleten:</strong> <?php echo esc_html( ex3d_get_single_product_stock_label( $product ) ); ?></span>
                    <span class="d-block mb-1"><strong>Cikkszám:</strong> <?php echo $product->get_sku() ?: 'N/A'; ?></span>
                    <span class="d-block"><strong>Kategória:</strong> <?php echo wc_get_product_category_list($product->get_id(), ', '); ?></span>
                </div>

                <div class="product-disclaimer alert alert-warning mt-3 mb-0" role="note" data-aos="fade-up" data-aos-duration="700" data-aos-delay="460">
                    <p class="mb-2"><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Fontos:</strong> A termékkép illusztráció, a valóságban a szín és a felület enyhén eltérhet.</p>
                    <p class="mb-0"><i class="bi bi-layers-fill me-2"></i>A termék 3D nyomtatással készül, ezért nincs két teljesen egyforma darab.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <div class="row mt-5" data-aos="fade-up" data-aos-duration="800" data-aos-delay="120">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                <?php 
                $tabs = apply_filters( 'woocommerce_product_tabs', array() );
                if ( ! empty( $tabs ) ) : ?>
                    <ul class="nav nav-tabs bg-light border-0" id="productTab" role="tablist">
                        <?php $i = 0; foreach ( $tabs as $key => $tab ) : $i++; ?>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link border-0 fw-bold py-3 px-4 <?php echo $i === 1 ? 'active' : ''; ?>" 
                                        id="<?php echo esc_attr( $key ); ?>-tab" data-bs-toggle="tab" 
                                        data-bs-target="#tab-pane-<?php echo esc_attr( $key ); ?>" type="button" role="tab">
                                    <?php echo esc_html( $tab['title'] ); ?>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="tab-content p-4 p-md-5" id="productTabContent">
                        <?php $i = 0; foreach ( $tabs as $key => $tab ) : $i++; ?>
                            <div class="tab-pane fade <?php echo $i === 1 ? 'show active' : ''; ?>" 
                                 id="tab-pane-<?php echo esc_attr( $key ); ?>" role="tabpanel">
                                <?php if ( isset( $tab['callback'] ) ) { call_user_func( $tab['callback'], $key, $tab ); } ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- KAPCSOLÓDÓ TERMÉKEK (Tisztított wrapperrel) -->
    <div class="related-products-wrapper pt-5" data-aos="fade-up" data-aos-duration="850" data-aos-delay="160">
        <?php woocommerce_output_related_products(); ?>
    </div>

</div>