<?php

/* Alapértelmezett oldal sablon */

get_header(); ?>

<main class="site-content">
    <?php
    while ( have_posts() ) :
        the_post();
        the_content();
    endwhile;
    ?>
</main>

<?php get_footer(); ?>