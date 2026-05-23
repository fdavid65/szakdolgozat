<?php
/**
 * Valentin-napi Kérdőív és Nyereményjáték
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action('wp_ajax_submit_valentine_survey', 'exkluziv3d_valentine_survey_handler');
add_action('wp_ajax_nopriv_submit_valentine_survey', 'exkluziv3d_valentine_survey_handler');

function exkluziv3d_valentine_survey_handler() {
    check_ajax_referer('valentine_survey_nonce', 'security');

    // Adatok begyűjtése
    $answers      = isset($_POST['survey']) && is_array($_POST['survey']) ? wc_clean( wp_unslash( $_POST['survey'] ) ) : [];
    $user_info    = isset($_POST['user']) && is_array($_POST['user']) ? wc_clean( wp_unslash( $_POST['user'] ) ) : [];
    $gdpr_consent = isset($_POST['gdpr']) && 'true' === sanitize_text_field( wp_unslash( $_POST['gdpr'] ) );

    // Alapvető validáció
    if (empty($answers)) {
        wp_send_json_error(['message' => 'Kérjük, válaszolj a kérdésekre!']);
    }

    $participant_email = ! empty( $user_info['email'] ) ? sanitize_email( $user_info['email'] ) : '';
    $participant_name  = ! empty( $user_info['name'] ) ? sanitize_text_field( $user_info['name'] ) : '';

    if ( ! empty( $participant_email ) && ! $gdpr_consent ) {
        wp_send_json_error(['message' => 'A nyereményjátékhoz el kell fogadnod az adatkezelési tájékoztatót!']);
    }

    $to = get_option('admin_email');
    $subject = 'Új Valentin-napi kérdőív kitöltés!';
    
    $message = "Új kitöltés érkezett:\n\n";
    $message .= "--- PIACKUTATÁS ---\n";
    foreach($answers as $q => $a) {
        $message .= esc_html($q) . ": " . esc_html($a) . "\n";
    }
    
    if ( ! empty( $participant_email ) ) {
        $message .= "\n--- NYEREMÉNYJÁTÉK RÉSZTVEVŐ ---\n";
        $message .= "Nev: " . $participant_name . "\n";
        $message .= "Email: " . $participant_email . "\n";
    }

    wp_mail($to, $subject, $message);
    
    wp_send_json_success(['message' => 'Köszönjük a válaszaidat! Sikeresen részt veszel a játékban.']);
}