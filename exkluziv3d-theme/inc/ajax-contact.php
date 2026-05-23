<?php
/**
 * AJAX Kapcsolat űrlap feldolgozó
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function exkluziv3d_send_contact_mail_handler() {
    check_ajax_referer( 'exkluziv3d_contact_nonce', 'security' );

    $name    = sanitize_text_field( wp_unslash( $_POST['contact_name'] ?? '' ) );
    $email   = sanitize_email( wp_unslash( $_POST['contact_email'] ?? '' ) );
    $subject = sanitize_text_field( wp_unslash( $_POST['contact_subject'] ?? '' ) );
    $message = sanitize_textarea_field( wp_unslash( $_POST['contact_message'] ?? '' ) );

    if ( empty( $name ) || empty( $email ) || empty( $message ) ) {
        wp_send_json_error( array( 'message' => 'Kérjük, töltsd ki az összes mezőt!' ) );
    }

    if ( ! is_email( $email ) ) {
        wp_send_json_error( array( 'message' => 'Helytelen e-mail cím formátum.' ) );
    }

    $to = get_option( 'admin_email' );
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo( 'name' ) . ' <' . $to . '>',
        'Reply-To: ' . $name . ' <' . $email . '>'
    );
    
    $email_subject = '[Weboldal Üzenet] ' . $subject;
    
    $body  = '<h3>Új üzenet érkezett a weboldalról:</h3>';
    $body .= '<p><strong>Név:</strong> ' . esc_html( $name ) . '</p>';
    $body .= '<p><strong>E-mail:</strong> ' . esc_html( $email ) . '</p>';
    $body .= '<p><strong>Tárgy:</strong> ' . esc_html( $subject ) . '</p>';
    $body .= '<hr>';
    $body .= '<p>' . nl2br( esc_html( $message ) ) . '</p>';

    if ( wp_mail( $to, $email_subject, $body, $headers ) ) {
        wp_send_json_success( array( 'message' => 'Köszönjük! Üzenetedet sikeresen elküldtük.' ) );
    } else {
        wp_send_json_error( array( 'message' => 'Hiba történt a küldés során. Ellenőrizd az SMTP beállításokat!' ) );
    }

    wp_die();
}

add_action( 'wp_ajax_exkluziv3d_send_contact_mail', 'exkluziv3d_send_contact_mail_handler' );
add_action( 'wp_ajax_nopriv_exkluziv3d_send_contact_mail', 'exkluziv3d_send_contact_mail_handler' );