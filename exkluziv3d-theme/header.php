<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header>
    <nav class="navbar navbar-expand-lg sticky-top bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                Exkluzív<span style="color: var(--primary-color);">3D</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="<?php esc_attr_e( 'Menü megnyitása', 'exkluziv3d-theme' ); ?>">
                <span class="navbar-toggler-icon"></span>
            </button>

            <?php
            wp_nav_menu( array(
                'theme_location'  => 'primary',
                'depth'           => 2,
                'container'       => 'div',
                'container_class' => 'collapse navbar-collapse',
                'container_id'    => 'navbarNav',
                'menu_class'      => 'navbar-nav mx-auto',
                'fallback_cb'     => 'WP_Bootstrap_Navwalker::fallback',
                'walker'          => new WP_Bootstrap_Navwalker(),
            ) );
            ?>

            <div class="navbar-icons d-flex align-items-center gap-3">
                <?php if ( class_exists( 'WooCommerce' ) ) : ?>
                    <?php if ( is_user_logged_in() ) : ?>
                        <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"
                           data-bs-toggle="tooltip"
                           data-bs-placement="bottom"
                           title="<?php esc_attr_e( 'Fiók', 'exkluziv3d-theme' ); ?>"
                           aria-label="<?php esc_attr_e( 'Fiókom', 'exkluziv3d-theme' ); ?>">
                            <i class="bi bi-person-check"></i>
                        </a>
                    <?php else : ?>
                        <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"
                           id="ex3d-header-login"
                           data-bs-toggle="tooltip"
                           data-bs-placement="bottom"
                           title="<?php esc_attr_e( 'Bejelentkezés', 'exkluziv3d-theme' ); ?>"
                           aria-label="<?php esc_attr_e( 'Bejelentkezés', 'exkluziv3d-theme' ); ?>">
                            <i class="bi bi-box-arrow-in-right"></i>
                        </a>
                    <?php endif; ?>

                    <a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="cart-icon-wrapper position-relative ex3d-header-cart-link" data-bs-toggle="tooltip" data-bs-placement="bottom" title="<?php esc_attr_e( 'Kosár', 'exkluziv3d-theme' ); ?>">
                        <i class="bi bi-cart3"></i>
                        <?php 
                        $count = WC()->cart->get_cart_contents_count();
                        if ( $count > 0 ) : ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                                <?php echo esc_html( $count ); ?>
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
                
                <a href="#" id="search-icon-trigger" class="search-trigger" role="button" data-bs-toggle="tooltip" data-bs-placement="bottom" title="<?php esc_attr_e( 'Keresés', 'exkluziv3d-theme' ); ?>">
                    <i class="bi bi-search"></i>
                </a>
            </div>
        </div>
    </nav>
</header>

<main id="main" class="site-main">