<?php

/* Main Blog oldalsablon */

get_header(); ?>

<div class="container py-5">
    
    <!-- Cím -->
    <div class="row mb-5">
        <div class="col-12 text-center">
            <h1 class="display-4 fw-bold mb-3"><?php single_post_title(); ?></h1>
            <p class="lead text-muted"><?php esc_html_e( 'Hírek, érdekességek és tippek a 3D nyomtatás világából.', 'exkluziv3d-theme' ); ?></p>
        </div>
    </div>

    <div class="row g-4">
        
        <?php if ( have_posts() ) : ?>
            <?php while ( have_posts() ) : the_post(); ?>
                
                <div class="col-md-6 col-lg-4">
                    <article id="post-<?php the_ID(); ?>" <?php post_class( 'card h-100 border-0 shadow-sm' ); ?>>
                        
                        <!-- Kiemelt kép -->
                        <a href="<?php the_permalink(); ?>" class="post-thumbnail-link overflow-hidden rounded-top">
                            <?php if ( has_post_thumbnail() ) : ?>
                                <?php the_post_thumbnail( 'medium_large', array( 'class' => 'card-img-top object-fit-cover', 'style' => 'height: 250px;' ) ); ?>
                            <?php else : ?>
                                <!-- Fallback -->
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/images/fallback-image.png" alt="<?php the_title_attribute(); ?>" class="card-img-top object-fit-cover" style="height: 250px;">
                            <?php endif; ?>
                        </a>

                        <div class="card-body p-4 d-flex flex-column">
                            <!-- Kategória -->
                            <div class="mb-2">
                                <?php
                                $categories = get_the_category();
                                if ( ! empty( $categories ) ) {
                                    echo '<a href="' . esc_url( get_category_link( $categories[0]->term_id ) ) . '" class="badge bg-light text-primary text-decoration-none border border-primary-subtle">' . esc_html( $categories[0]->name ) . '</a>';
                                }
                                ?>
                            </div>

                            <!-- Cím -->
                            <h3 class="card-title h5 mb-3">
                                <a href="<?php the_permalink(); ?>" class="text-dark text-decoration-none stretched-link post-title-link">
                                    <?php the_title(); ?>
                                </a>
                            </h3>

                            <!-- Kivonat -->
                            <div class="card-text text-muted mb-4 small">
                                <?php the_excerpt(); ?>
                            </div>

                            <!-- Lábléc -->
                            <div class="mt-auto d-flex justify-content-between align-items-center small text-secondary border-top pt-3">
                                <div>
                                    <i class="bi bi-calendar3 me-1"></i> <?php echo get_the_date(); ?>
                                </div>
                                <div>
                                    <i class="bi bi-clock me-1"></i> <?php echo exkluziv3d_reading_time(); ?>
                                </div>
                            </div>
                        </div>

                    </article>
                </div>

            <?php endwhile; ?>

            <!-- Lapozó -->
            <div class="col-12 mt-5">
                <div class="pagination-wrapper d-flex justify-content-center">
                    <?php
                    the_posts_pagination( array(
                        'mid_size'  => 2,
                        'prev_text' => __( '&laquo; Előző', 'exkluziv3d-theme' ),
                        'next_text' => __( 'Következő &raquo;', 'exkluziv3d-theme' ),
                        'class'     => 'pagination',
                    ) );
                    ?>
                </div>
            </div>

        <?php else : ?>
            <div class="col-12">
                <p><?php esc_html_e( 'Nincsenek megjeleníthető bejegyzések.', 'exkluziv3d-theme' ); ?></p>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php get_footer(); ?>