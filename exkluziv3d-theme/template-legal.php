<?php
/**
 * Template Name: Jogi Oldal Sablon
 */

get_header(); ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <!-- col-lg-8: Megszabjuk a szélességet, hogy ne legyen túl hosszú a sor -->
        <div class="col-lg-8 col-md-10">
            
            <article id="post-<?php the_ID(); ?>" <?php post_class('legal-content-box bg-white p-4 p-md-5 shadow-sm rounded-4 border'); ?>>
                
                <!-- Cím -->
                <div class="entry-header mb-5 border-bottom pb-4 text-center">
                    <h1 class="entry-title display-5 fw-bold"><?php the_title(); ?></h1>
                    <p class="text-muted small mb-0">
                        <?php esc_html_e( 'Utoljára frissítve:', 'exkluziv3d-theme' ); ?> <?php the_modified_date('Y. F j.'); ?>
                    </p>
                </div>

                <!-- Tartalom (Itt jelenik meg minden, amit az Adminban beírtál) -->
                <div class="entry-content legal-text-formatting">
                    <?php
                    while ( have_posts() ) :
                        the_post();
                        the_content();
                    endwhile;
                    ?>
                </div>

            </article>

        </div>
    </div>
</div>

<?php get_footer(); ?>