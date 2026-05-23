<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function exkluziv3d_scripts() {
    $theme = wp_get_theme();
    $ver = $theme ? $theme->get( 'Version' ) : '1.0.0';
    
    // 1. Google Fonts (Poppins) lokálisan
    wp_enqueue_style( 'exkluziv3d-fonts', get_template_directory_uri() . '/assets/css/fonts.css', array(), $ver );

    // 2. Bootstrap 5 CSS
    wp_enqueue_style( 'bootstrap', get_template_directory_uri() . '/assets/css/bootstrap.min.css', array(), '5.3.3' );

    // 3. Bootstrap Icons
    wp_enqueue_style( 'bootstrap-icons', get_template_directory_uri() . '/assets/css/bootstrap-icons.css', array(), '1.11.3' );

    // 4. AOS CSS
    wp_enqueue_style( 'aos', get_template_directory_uri() . '/assets/css/aos.css', array(), '2.3.1' );

    // 5. GLightbox CSS
    wp_enqueue_style( 'glightbox', get_template_directory_uri() . '/assets/css/glightbox.min.css', array(), '3.2.0' );

    // 6. Plyr CSS (videólejátszó a termék galériához)
    wp_enqueue_style( 'plyr', 'https://cdn.plyr.io/3.7.8/plyr.css', array(), '3.7.8' );

    // 7. Fő stíluslap
    wp_enqueue_style( 'exkluziv3d-style', get_stylesheet_uri(), array( 'bootstrap' ), $ver );



    // 1. Bootstrap Bundle (Popper.js-t tartalmazza)
    wp_enqueue_script( 'bootstrap', get_template_directory_uri() . '/assets/js/bootstrap.bundle.min.js', array('jquery'), '5.3.3', true );

    // 2. AOS JS
    wp_enqueue_script( 'aos', get_template_directory_uri() . '/assets/js/aos.js', array(), '2.3.1', true );

    // GLightbox JS
    wp_enqueue_script( 'glightbox', get_template_directory_uri() . '/assets/js/glightbox.min.js', array(), '3.2.0', true );

    // Plyr JS (videólejátszó)
    wp_enqueue_script( 'plyr', 'https://cdn.plyr.io/3.7.8/plyr.polyfilled.js', array(), '3.7.8', true );

    $main_js_path = get_template_directory() . '/assets/js/main.js';
    if ( file_exists( $main_js_path ) ) {
        wp_enqueue_script( 'exkluziv3d-main', get_template_directory_uri() . '/assets/js/main.js', array( 'jquery', 'bootstrap', 'aos', 'glightbox', 'plyr' ), (string) filemtime( $main_js_path ), true );

        wp_localize_script( 'exkluziv3d-main', 'ajax_search_params', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'security' => wp_create_nonce( 'exkluziv3d_search_nonce' )
        ));

        $otp_context = 'generic';
        if ( function_exists( 'is_checkout' ) && is_checkout() ) {
            $otp_context = 'checkout';
        } elseif ( function_exists( 'is_account_page' ) && is_account_page() ) {
            $otp_context = 'account';
        }

        wp_localize_script( 'exkluziv3d-main', 'ex3dOtpParams', array(
            'ajax_url'        => admin_url( 'admin-ajax.php' ),
            'request_nonce'   => wp_create_nonce( 'ex3d_otp_request' ),
            'verify_nonce'    => wp_create_nonce( 'ex3d_otp_verify' ),
            'password_nonce'  => wp_create_nonce( 'ex3d_password_login' ),
            'context'         => $otp_context,
            'resend_seconds'  => 60,
            'expiry_minutes'  => 10,
        ));
    }

    wp_add_inline_script( 'aos', 'AOS.init({ duration: 800, once: true });' );
}
add_action( 'wp_enqueue_scripts', 'exkluziv3d_scripts' );

/**
 * Kvikk Map Widget és Handler betöltése
 */
function exkluziv3d_kvikk_map_enqueue() {
    if ( is_account_page() || is_checkout() ) {
        $kvikk_handler_path = get_template_directory() . '/assets/js/kvikk-map-handler.js';
        $kvikk_handler_ver  = file_exists( $kvikk_handler_path ) ? (string) filemtime( $kvikk_handler_path ) : '1.0.0';
        wp_enqueue_script( 'kvikk-map-widget', 'https://cdn.kvikk.hu/map/kvikkMapWidget.js', array(), null, true );
        wp_enqueue_script( 'exkluziv3d-kvikk-handler', get_template_directory_uri() . '/assets/js/kvikk-map-handler.js', array('jquery'), $kvikk_handler_ver, true );
        $shipping_prices = array(
            'foxpost' => 1490,
            'mpl'     => 1490,
        );

        if ( function_exists( 'ex3d_kvikk_get_settings' ) ) {
            $kvikk_settings = ex3d_kvikk_get_settings();
            if ( ! empty( $kvikk_settings['shipping_prices'] ) && is_array( $kvikk_settings['shipping_prices'] ) ) {
                $shipping_prices = array_merge( $shipping_prices, $kvikk_settings['shipping_prices'] );
            }
        }

        wp_localize_script( 'exkluziv3d-kvikk-handler', 'exkluziv3d_kvikk_params', array(
            'ajax_url'         => admin_url( 'admin-ajax.php' ),
            'nonce'            => wp_create_nonce( 'kvikk_map_nonce' ),
            'shipping_prices'  => $shipping_prices,
            'map_api_key'      => '',
        ));
    }
}
add_action( 'wp_enqueue_scripts', 'exkluziv3d_kvikk_map_enqueue' );
add_filter('script_loader_tag', function($tag, $handle, $src) {
    if ( 'kvikk-map-widget' !== $handle ) {
        return $tag;
    }
    return '<script type="module" src="' . esc_url( $src ) . '"></script>';
}, 10, 3);

function exkluziv3d_uploader_enqueue() {
    if ( is_product() ) {
        wp_enqueue_script( 'ex3d-uploader', get_template_directory_uri() . '/assets/js/custom-uploader.js', array('jquery'), '1.1.0', true );
        wp_localize_script( 'ex3d-uploader', 'exkluziv3d_uploader_params', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('ex3d_upload_nonce')
        ));
    }
}
add_action( 'wp_enqueue_scripts', 'exkluziv3d_uploader_enqueue' );