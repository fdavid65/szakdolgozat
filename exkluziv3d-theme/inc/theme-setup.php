<?php
defined( 'ABSPATH' ) || exit;

function exkluziv3d_setup() {
    // Fordíthatóság előkészítése
    load_theme_textdomain( 'exkluziv3d-theme', get_template_directory() . '/languages' );

    // Alapvető WP funkciók
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    
    // HTML5 támogatás
    add_theme_support( 'html5', array(
        'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'
    ) );

    // WooCommerce támogatás
    add_theme_support( 'woocommerce' );
    add_theme_support( 'wc-product-gallery-zoom' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );

    // Menük regisztrálása
    register_nav_menus( array(
        'primary'            => __( 'Főmenü', 'exkluziv3d-theme' ),
        'footer_legal'       => __( 'Lábléc - Jogi menü', 'exkluziv3d-theme' ),
        'footer_information' => __( 'Lábléc - Információs menü', 'exkluziv3d-theme' ),
    ) );
}
add_action( 'after_setup_theme', 'exkluziv3d_setup' );

// Widget zónák regisztrálása
function exkluziv3d_widgets_init() {
    register_sidebar( array(
        'name'          => __( 'Bolt Oldalsáv', 'exkluziv3d-theme' ),
        'id'            => 'shop-sidebar',
        'description'   => __( 'Widgetek a bolt és termék kategória oldalakhoz.', 'exkluziv3d-theme' ),
        'before_widget' => '<section id="%1$s" class="widget %2$s mb-4">',
        'after_widget'  => '</section>',
        'before_title'  => '<h4 class="widget-title">',
        'after_title'   => '</h4>',
    ) );
}
add_action( 'widgets_init', 'exkluziv3d_widgets_init' );