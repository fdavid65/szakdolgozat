<?php

/* Egyedi bejegyzés sablonja (Single Post)*/

get_header(); ?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mb-5 mb-lg-0">
            <?php while ( have_posts() ) : the_post(); ?>
                
                <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                    
                    <!-- Header -->
                    <header class="entry-header text-center mb-5">
                        <h1 class="entry-title display-5 fw-bold mb-3"><?php the_title(); ?></h1>
                        
                        <div class="entry-meta text-muted small d-flex justify-content-center align-items-center flex-wrap gap-2">
                            <span class="posted-on">
                                <?php echo get_the_date( 'Y. F j.' ); ?>
                            </span>
                            <span class="meta-separator">&bull;</span>
                            <span class="reading-time">
                                <?php echo 'Körülbelül ' . exkluziv3d_reading_time(); ?>
                            </span>
                        </div>
                    </header>

                    <!-- Kiemelt kép -->
                    <?php if ( has_post_thumbnail() ) : ?>
                        <div class="entry-thumbnail mb-5 rounded overflow-hidden shadow-sm">
                            <?php the_post_thumbnail( 'large', array( 'class' => 'img-fluid w-100' ) ); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Tartalom -->
                    <div class="entry-content lead-text-style">
                        <?php the_content(); ?>
                    </div>

                    <!-- Footer -->
                    <footer class="entry-footer mt-5 pt-4 border-top">
                        
                        <!-- Címkék -->
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <?php
                            $tags = get_the_tags();
                            if ( $tags ) {
                                foreach ( $tags as $tag ) {
                                    echo '<a href="' . esc_url( get_tag_link( $tag->term_id ) ) . '" class="badge bg-light text-secondary text-decoration-none border px-3 py-2 fw-normal">#' . esc_html( $tag->name ) . '</a>';
                                }
                            }
                            ?>
                        </div>

                        <!-- Megosztás Gombok -->
                        <div class="share-buttons">
                            <h5 class="fw-bold mb-3"><?php esc_html_e('Tetszett? Oszd meg másokkal is:', 'exkluziv3d-theme'); ?></h5>
                            <div class="d-flex gap-2">
                                <!-- Facebook -->
                                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode( get_permalink() ); ?>" 
                                   target="_blank" 
                                   class="btn btn-outline-primary btn-sm d-flex align-items-center gap-2"
                                   title="Megosztás Facebookon">
                                    <i class="bi bi-facebook"></i> Facebook
                                </a>

                                <!-- X-->
                                <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode( get_the_title() ); ?>&url=<?php echo urlencode( get_permalink() ); ?>" 
                                   target="_blank" 
                                   class="btn btn-outline-dark btn-sm d-flex align-items-center gap-2"
                                   title="Megosztás X-en">
                                    <i class="bi bi-twitter-x"></i> X
                                </a>

                                <!-- Email -->
                                <a href="mailto:?subject=<?php echo urlencode( get_the_title() ); ?>&body=<?php echo urlencode( 'Olvasd el ezt a cikket: ' . get_permalink() ); ?>" 
                                   class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2"
                                   title="Küldés Emailben">
                                    <i class="bi bi-envelope"></i> Email
                                </a>
                            </div>
                        </div>

                    </footer>

                </article>

                <!-- Hozzászólások -->
                <?php
                if ( comments_open() || get_comments_number() ) :
                    comments_template();
                endif;
                ?>

            <?php endwhile; ?>
        </div>

        <div class="col-lg-4">
            <aside class="sidebar ps-lg-4">
                
                <!-- Legfrissebb Bejegyzések -->
                <div class="widget mb-4 p-4 bg-white rounded-3 shadow-sm border border-light">
                    <h4 class="widget-title h5 fw-bold mb-3"><?php esc_html_e( 'Legfrissebbek', 'exkluziv3d-theme' ); ?></h4>
                    <ul class="list-unstyled mb-0">
                        <?php
                        $recent_posts = new WP_Query( array(
                            'posts_per_page' => 5,
                            'post_status'    => 'publish',
                            'ignore_sticky_posts' => 1,
                            'post__not_in'   => array( get_the_ID() )
                        ) );

                        if ( $recent_posts->have_posts() ) :
                            while ( $recent_posts->have_posts() ) : $recent_posts->the_post(); ?>
                                <li class="mb-3 border-bottom pb-2 last-border-0">
                                    <a href="<?php the_permalink(); ?>" class="text-decoration-none text-dark fw-medium d-block mb-1 hover-primary">
                                        <?php the_title(); ?>
                                    </a>
                                    <small class="text-muted"><?php echo get_the_date(); ?></small>
                                </li>
                            <?php endwhile;
                            wp_reset_postdata();
                        else : ?>
                            <li class="text-muted"><?php esc_html_e( 'Nincs más bejegyzés.', 'exkluziv3d-theme' ); ?></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Kategóriák -->
                <div class="widget mb-4 p-4 bg-white rounded-3 shadow-sm border border-light">
                    <h4 class="widget-title h5 fw-bold mb-3"><?php esc_html_e( 'Kategóriák', 'exkluziv3d-theme' ); ?></h4>
                    <ul class="list-unstyled mb-0">
                        <?php
                        $categories = get_categories();
                        foreach ( $categories as $category ) {
                            echo '<li class="mb-2 d-flex justify-content-between align-items-center">';
                            echo '<a href="' . esc_url( get_category_link( $category->term_id ) ) . '" class="text-decoration-none text-secondary hover-primary">' . esc_html( $category->name ) . '</a>';
                            echo '<span class="badge bg-light text-secondary border rounded-pill">' . esc_html( $category->count ) . '</span>';
                            echo '</li>';
                        }
                        ?>
                    </ul>
                </div>

                <!-- Promóció -->
                <div class="widget mb-4 p-4 bg-primary text-white rounded-3 text-center shadow-sm">
                    <h4 class="h5 fw-bold mb-3"><?php esc_html_e( 'Egyedi Ajándékot Keresel?', 'exkluziv3d-theme' ); ?></h4>
                    <p class="small mb-4 opacity-75"><?php esc_html_e( 'Nézz szét webshopunkban és találd meg a tökéletes meglepetést!', 'exkluziv3d-theme' ); ?></p>
                    <?php
                        $shop_url = add_query_arg(
                            [
                                'utm_source'   => 'website',
                                'utm_medium'   => 'internal',
                                'utm_campaign' => 'shop_promo',
                                'utm_content'  => 'orange_cta',
                            ],
                            wc_get_page_permalink( 'shop' )
                        );
                        ?>

                        <a href="<?php echo esc_url( $shop_url ); ?>" 
                        class="btn btn-light w-100 fw-bold text-primary">
                            <?php esc_html_e( 'Irány a Bolt', 'exkluziv3d-theme' ); ?>
                        </a>
                </div>
            </aside>
        </div>
    </div>
</div>

<?php get_footer(); ?>