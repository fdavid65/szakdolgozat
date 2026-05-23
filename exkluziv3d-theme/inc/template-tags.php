<?php
/**
 * Olvasási idő kiszámítása.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function exkluziv3d_reading_time( $post_id = null ) {
    $post = get_post( $post_id );
    if ( ! $post ) {
        return '';
    }

    $words   = str_word_count( strip_tags( $post->post_content ) );
    $minutes = ceil( $words / 200 ); // 200 szó/perc átlag

    /* Fordítható szöveg visszaadása */
    return sprintf( 
        _n( '%d perc olvasás', '%d perc olvasás', $minutes, 'exkluziv3d-theme' ), 
        $minutes 
    );
}


/**
 * Hozzászólás űrlap mezőinek Bootstrapesítése.
 */
function exkluziv3d_bootstrap_comment_form_fields( $fields ) {
    $commenter = wp_get_current_commenter();
    $req       = get_option( 'require_name_email' );
    $aria_req  = ( $req ? " aria-required='true'" : '' );
    $html_req  = ( $req ? " required='required'" : '' );

    $fields =  array(
        'author' => '<div class="comment-form-author mb-3">' . '<label for="author" class="form-label">' . __( 'Név' ) . ( $req ? ' <span class="required">*</span>' : '' ) . '</label> ' .
                    '<input id="author" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" size="30" class="form-control" ' . $aria_req . $html_req . ' /></div>',
        'email'  => '<div class="comment-form-email mb-3"><label for="email" class="form-label">' . __( 'E-mail cím' ) . ( $req ? ' <span class="required">*</span>' : '' ) . '</label> ' .
                    '<input id="email" name="email" type="email" value="' . esc_attr(  $commenter['comment_author_email'] ) . '" size="30" class="form-control" ' . $aria_req . $html_req . ' /></div>',
        'url'    => '<div class="comment-form-url mb-3"><label for="url" class="form-label">' . __( 'Honlap' ) . '</label>' .
                    '<input id="url" name="url" type="url" value="' . esc_attr( $commenter['comment_author_url'] ) . '" size="30" class="form-control" /></div>',
        'cookies' => '<div class="comment-form-cookies-consent form-check mb-3">' .
                     '<input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes" class="form-check-input"' . ( empty( $commenter['comment_author_email'] ) ? '' : ' checked="checked"' ) . ' />' .
                     '<label for="wp-comment-cookies-consent" class="form-check-label">' . __( 'A nevem, e-mail címem, és weboldalcímem mentése a böngészőben a következő hozzászólásomhoz.' ) . '</label></div>',
    );
    return $fields;
}
add_filter( 'comment_form_default_fields', 'exkluziv3d_bootstrap_comment_form_fields' );

/**
 * Morzsamenü elválasztó és konténer testreszabása
 */
function exkluziv3d_woocommerce_breadcrumb_defaults( $defaults ) {
    $defaults['delimiter']   = ' <span class="mx-2 text-muted opacity-50 small"><i class="bi bi-chevron-right"></i></span> ';
    
    $defaults['wrap_before'] = '<nav class="woocommerce-breadcrumb mb-4">';
    $defaults['wrap_after']  = '</nav>';
    
    return $defaults;
}
add_filter( 'woocommerce_breadcrumb_defaults', 'exkluziv3d_woocommerce_breadcrumb_defaults' );

/**
 * Egyedi, tiszta keresési URL-ek kezelése (/kereses/keresett-szo)
 */

// 1. Átírási szabály regisztrálása
function exkluziv3d_search_rewrite_rule() {
    add_rewrite_rule(
        '^kereses/([^/]*)/?',
        'index.php?s=$matches[1]',
        'top'
    );
}
add_action( 'init', 'exkluziv3d_search_rewrite_rule' );

// 2. Átirányítás
function exkluziv3d_redirect_search() {
    if ( is_search() && ! empty( $_GET['s'] ) ) {
        $search_term = sanitize_title( wp_unslash( $_GET['s'] ) );
        
        wp_safe_redirect( home_url( '/kereses/' . rawurlencode( $search_term ) ) );
        exit();
    }
}
add_action( 'template_redirect', 'exkluziv3d_redirect_search' );