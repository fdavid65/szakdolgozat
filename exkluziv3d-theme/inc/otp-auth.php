<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Exkluziv3D - Email OTP Auth (login + checkout)
 *
 * Fő cél: jelszó nélküli 6 jegyű kódos azonosítás, WooCommerce checkout kompatibilitással.
 */

/**
 * Logger helper (Woo logger + debug.log).
 */
function ex3d_otp_log( $event, $data = array() ) {
    if ( ! function_exists( 'wc_get_logger' ) ) {
        return;
    }

    $logger  = wc_get_logger();
    $payload = array(
        'event'   => $event,
        'data'    => $data,
        'ip'      => ex3d_otp_get_ip(),
        'ua'      => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '',
        'time'    => time(),
    );

    $logger->info( wp_json_encode( $payload ), array( 'source' => 'ex3d-otp' ) );
}

function ex3d_otp_get_ip() {
    $keys = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
    foreach ( $keys as $key ) {
        if ( ! empty( $_SERVER[ $key ] ) ) {
            $ip_list = explode( ',', (string) $_SERVER[ $key ] );
            $ip      = trim( $ip_list[0] );
            if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                return $ip;
            }
        }
    }
    return '';
}

/**
 * OTP generálása (6 számjegy, 000000–999999, space nélkül).
 */
function ex3d_otp_generate_code() {
    $num = wp_rand( 0, 999999 );
    return str_pad( (string) $num, 6, '0', STR_PAD_LEFT );
}

function ex3d_otp_hash_code( $code ) {
    $code = preg_replace( '/\D+/', '', (string) $code );
    return wp_hash_password( $code );
}

function ex3d_otp_check_code( $code, $hash ) {
    $code = preg_replace( '/\D+/', '', (string) $code );
    return wp_check_password( $code, $hash );
}

/**
 * Transient-alapú token storage (email + context kulcsonként egy aktív OTP).
 */
function ex3d_otp_build_key( $email, $context ) {
    $email   = strtolower( trim( (string) $email ) );
    $context = $context ? strtolower( trim( (string) $context ) ) : 'generic';
    return 'ex3d_otp_' . md5( $email . '|' . $context );
}

function ex3d_otp_store_token( $email, $context, $user_id, $hash, $expires_ts ) {
    $key   = ex3d_otp_build_key( $email, $context );
    $token = array(
        'user_id'      => $user_id ? (int) $user_id : 0,
        'hash'         => $hash,
        'expires_at'   => (int) $expires_ts,
        'attempts'     => 0,
        'max_attempts' => 5,
        'locked_until' => 0,
        'requested_at' => time(),
        'ip'           => ex3d_otp_get_ip(),
        'ua'           => isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '',
        'context'      => $context,
    );

    // TTL: expiry + pár perc puffer (max 20 perc).
    $ttl = max( 600, min( 1200, ( $expires_ts - time() ) + 300 ) );
    set_transient( $key, $token, $ttl );
}

function ex3d_otp_get_token( $email, $context ) {
    $key   = ex3d_otp_build_key( $email, $context );
    $token = get_transient( $key );
    if ( ! is_array( $token ) ) {
        return null;
    }
    return $token;
}

function ex3d_otp_delete_token( $email, $context ) {
    $key = ex3d_otp_build_key( $email, $context );
    delete_transient( $key );
}

function ex3d_otp_update_token( $email, $context, $token ) {
    $key = ex3d_otp_build_key( $email, $context );
    if ( ! is_array( $token ) ) {
        delete_transient( $key );
        return;
    }
    $ttl = max( 60, min( 1200, ( isset( $token['expires_at'] ) ? ( (int) $token['expires_at'] - time() ) : 600 ) ) );
    set_transient( $key, $token, $ttl );
}

/**
 * Rate limiting (OTP kérés / validáció).
 */
function ex3d_otp_is_rate_limited( $type, $email, $max_per_window = 5, $window_seconds = 600 ) {
    $email_key = 'ex3d_otp_rl_' . $type . '_e_' . md5( strtolower( trim( (string) $email ) ) );
    $ip_key    = 'ex3d_otp_rl_' . $type . '_i_' . md5( ex3d_otp_get_ip() );

    $now       = time();
    $limit_hit = false;

    foreach ( array( $email_key, $ip_key ) as $key ) {
        $entry = get_transient( $key );
        if ( ! is_array( $entry ) || empty( $entry['reset_at'] ) || $entry['reset_at'] < $now ) {
            $entry = array(
                'count'    => 1,
                'reset_at' => $now + $window_seconds,
            );
        } else {
            $entry['count']++;
            if ( $entry['count'] > $max_per_window ) {
                $limit_hit = true;
            }
        }
        set_transient( $key, $entry, $window_seconds );
    }

    return $limit_hit;
}

/**
 * Email küldése (rövid, mobilbarát sablon).
 */
function ex3d_otp_send_email( $email, $code ) {
    $email = sanitize_email( $email );
    if ( ! is_email( $email ) ) {
        return false;
    }

    $subject = sprintf( __( 'Bejelentkezési kód - %s', 'exkluziv3d-theme' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );

    $code_display = substr( $code, 0, 3 ) . ' ' . substr( $code, 3 );

    $lines = array(
        __( 'Bejelentkezési kérelmet indítottál ezzel az email címmel.', 'exkluziv3d-theme' ),
        '',
        sprintf( __( 'Az egyszer használatos kódod: %s', 'exkluziv3d-theme' ), $code_display ),
        __( 'A kód néhány percig érvényes, és csak egyszer használható.', 'exkluziv3d-theme' ),
        '',
        __( 'Ha nem te indítottad a kérést, hagyd figyelmen kívül ezt az emailt.', 'exkluziv3d-theme' ),
    );

    $message = implode( "\n", $lines );

    $headers = array( 'Content-Type: text/plain; charset=UTF-8' );

    $sent = wp_mail( $email, $subject, $message, $headers );

    ex3d_otp_log( 'email_sent', array( 'success' => (bool) $sent, 'email_hash' => md5( strtolower( $email ) ) ) );

    return $sent;
}

/**
 * Fő OTP request handler (AJAX) - kód küldése.
 */
function ex3d_otp_ajax_request() {
    nocache_headers();

    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'ex3d_otp_request' ) ) {
        ex3d_otp_log( 'csrf_fail_request', array() );
        wp_send_json_error( array( 'message' => __( 'A kérés nem érvényes. Próbáld újra.', 'exkluziv3d-theme' ) ), 400 );
    }

    $email_raw = isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '';
    $email     = sanitize_email( $email_raw );
    $context   = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : 'checkout';

    if ( ! is_email( $email ) ) {
        // Enumeration védelem: nem részletezzük.
        ex3d_otp_log( 'invalid_email_request', array( 'email_hash' => md5( strtolower( $email_raw ) ) ) );
        wp_send_json_error( array( 'message' => __( 'A kód küldése most nem sikerült. Próbáld újra.', 'exkluziv3d-theme' ) ), 400 );
    }

    if ( ex3d_otp_is_rate_limited( 'request', $email, 5, 600 ) ) {
        ex3d_otp_log( 'rate_limited_request', array( 'email_hash' => md5( strtolower( $email ) ) ) );
        wp_send_json_error( array( 'message' => __( 'Túl sok próbálkozás. Próbáld újra később.', 'exkluziv3d-theme' ) ), 429 );
    }

    $user = get_user_by( 'email', $email );
    $uid  = $user ? (int) $user->ID : 0;

    $code      = ex3d_otp_generate_code();
    $hash      = ex3d_otp_hash_code( $code );
    $expires   = time() + 10 * MINUTE_IN_SECONDS;

    ex3d_otp_store_token( $email, $context, $uid, $hash, $expires );
    ex3d_otp_log( 'otp_requested', array( 'email_hash' => md5( strtolower( $email ) ), 'context' => $context, 'user_exists' => (bool) $uid ) );

    $sent = ex3d_otp_send_email( $email, $code );

    if ( ! $sent ) {
        // Nem áruljuk el a hibát a felhasználónak.
        ex3d_otp_log( 'email_send_failed', array( 'email_hash' => md5( strtolower( $email ) ) ) );
    }

    wp_send_json_success( array(
        'message'      => __( 'Elküldtük a belépési kódot. Ha nem érkezik meg pár percen belül, nézd meg a spam és promóciók mappát is.', 'exkluziv3d-theme' ),
        'expires_in'   => 10 * MINUTE_IN_SECONDS,
        'resend_after' => 60,
        'user_exists'  => (bool) $uid,
    ) );
}
add_action( 'wp_ajax_ex3d_otp_request', 'ex3d_otp_ajax_request' );
add_action( 'wp_ajax_nopriv_ex3d_otp_request', 'ex3d_otp_ajax_request' );

/**
 * OTP validálás + login / regisztráció.
 */
function ex3d_otp_ajax_verify() {
    nocache_headers();

    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'ex3d_otp_verify' ) ) {
        ex3d_otp_log( 'csrf_fail_verify', array() );
        wp_send_json_error( array( 'message' => __( 'A kód ellenőrzése nem sikerült. Próbáld újra.', 'exkluziv3d-theme' ) ), 400 );
    }

    $email_raw = isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '';
    $email     = sanitize_email( $email_raw );
    $context   = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : 'checkout';
    $code_raw  = isset( $_POST['code'] ) ? wp_unslash( $_POST['code'] ) : '';
    $code      = preg_replace( '/\D+/', '', (string) $code_raw );

    if ( ! is_email( $email ) || strlen( $code ) < 6 ) {
        ex3d_otp_log( 'verify_invalid_input', array( 'email_hash' => md5( strtolower( $email_raw ) ) ) );
        wp_send_json_error( array( 'message' => __( 'A kód ellenőrzése nem sikerült. Próbáld újra.', 'exkluziv3d-theme' ) ), 400 );
    }

    if ( ex3d_otp_is_rate_limited( 'verify', $email, 8, 900 ) ) {
        ex3d_otp_log( 'rate_limited_verify', array( 'email_hash' => md5( strtolower( $email ) ) ) );
        wp_send_json_error( array( 'message' => __( 'Túl sok próbálkozás. Próbáld újra később.', 'exkluziv3d-theme' ) ), 429 );
    }

    $token = ex3d_otp_get_token( $email, $context );
    $now   = time();

    if ( ! is_array( $token ) ) {
        ex3d_otp_log( 'verify_no_token', array( 'email_hash' => md5( strtolower( $email ) ) ) );
        wp_send_json_error( array( 'message' => __( 'A kód nem érvényes vagy lejárt.', 'exkluziv3d-theme' ) ), 400 );
    }

    if ( ! empty( $token['locked_until'] ) && (int) $token['locked_until'] > $now ) {
        ex3d_otp_log( 'verify_locked', array( 'email_hash' => md5( strtolower( $email ) ) ) );
        wp_send_json_error( array( 'message' => __( 'Túl sok hibás próbálkozás. Próbáld újra később.', 'exkluziv3d-theme' ) ), 429 );
    }

    if ( empty( $token['hash'] ) || empty( $token['expires_at'] ) || $token['expires_at'] < $now ) {
        ex3d_otp_delete_token( $email, $context );
        ex3d_otp_log( 'verify_expired', array( 'email_hash' => md5( strtolower( $email ) ) ) );
        wp_send_json_error( array( 'message' => __( 'A kód nem érvényes vagy lejárt.', 'exkluziv3d-theme' ) ), 400 );
    }

    $attempts     = isset( $token['attempts'] ) ? (int) $token['attempts'] : 0;
    $max_attempts = isset( $token['max_attempts'] ) ? (int) $token['max_attempts'] : 5;

    if ( ! ex3d_otp_check_code( $code, $token['hash'] ) ) {
        $attempts++;
        $token['attempts'] = $attempts;
        if ( $attempts >= $max_attempts ) {
            $token['locked_until'] = $now + 15 * MINUTE_IN_SECONDS;
        }
        ex3d_otp_update_token( $email, $context, $token );
        ex3d_otp_log( 'verify_failed', array( 'email_hash' => md5( strtolower( $email ) ), 'attempts' => $attempts ) );
        wp_send_json_error( array( 'message' => __( 'A kód nem érvényes vagy lejárt.', 'exkluziv3d-theme' ) ), 400 );
    }

    // Siker: egyszer használatos – töröljük.
    ex3d_otp_delete_token( $email, $context );

    // User lookup / creation (race condition-safe) + GDPR hozzájárulás új fiókhoz.
    $user = get_user_by( 'email', $email );
    $creating_new = ! $user;

    if ( $creating_new ) {
        $consent_raw = isset( $_POST['consent'] ) ? wp_unslash( $_POST['consent'] ) : '';
        $consent     = sanitize_text_field( $consent_raw );

        if ( '1' !== $consent ) {
            ex3d_otp_log( 'missing_consent_for_signup', array( 'email_hash' => md5( strtolower( $email ) ), 'context' => $context ) );
            wp_send_json_error( array( 'message' => __( 'A fiók létrehozásához kérlek, fogadd el az adatkezelési tájékoztatót.', 'exkluziv3d-theme' ) ), 400 );
        }

        $login   = sanitize_user( current( explode( '@', $email ) ), true );
        $suffix  = '';
        $counter = 1;
        while ( username_exists( $login . $suffix ) ) {
            $suffix = '_' . $counter;
            $counter++;
        }
        $password = wp_generate_password( 20, true, true );
        $user_id  = wp_create_user( $login . $suffix, $password, $email );
        if ( is_wp_error( $user_id ) ) {
            // Ha közben létrejött a user, próbáljuk újra lekérni.
            $user = get_user_by( 'email', $email );
        } else {
            $user = get_user_by( 'id', $user_id );
            if ( $user && ! $user->roles ) {
                $user->set_role( 'customer' );
            }
            // Jelöljük, hogy a felhasználó még nem állított be saját jelszót (OTP-vel jött létre).
            update_user_meta( $user_id, 'ex3d_password_never_set', '1' );
            ex3d_otp_log( 'user_created', array( 'user_id' => (int) $user_id, 'email_hash' => md5( strtolower( $email ) ) ) );
        }
    }

    if ( ! $user ) {
        ex3d_otp_log( 'user_missing_after_create', array( 'email_hash' => md5( strtolower( $email ) ) ) );
        wp_send_json_error( array( 'message' => __( 'A bejelentkezés most nem sikerült. Próbáld újra.', 'exkluziv3d-theme' ) ), 500 );
    }

    // Session hardening: auth cookie regenerálása.
    wp_clear_auth_cookie();
    wp_set_current_user( $user->ID );
    wp_set_auth_cookie( $user->ID, false, is_ssl() );

    if ( function_exists( 'wc_set_customer_auth_cookie' ) ) {
        wc_set_customer_auth_cookie( $user->ID );
    }

    ex3d_otp_log( 'login_success', array( 'user_id' => (int) $user->ID, 'context' => $context ) );

    $redirect_raw = isset( $_POST['redirect_to'] ) ? wp_unslash( $_POST['redirect_to'] ) : '';

    if ( 'checkout' === $context || empty( $redirect_raw ) ) {
        $redirect = wc_get_checkout_url();
    } else {
        $redirect = wp_validate_redirect( $redirect_raw, wc_get_checkout_url() );
    }

    wp_send_json_success( array(
        'message'  => __( 'Sikeres azonosítás.', 'exkluziv3d-theme' ),
        'redirect' => $redirect,
    ) );
}
add_action( 'wp_ajax_ex3d_otp_verify', 'ex3d_otp_ajax_verify' );
add_action( 'wp_ajax_nopriv_ex3d_otp_verify', 'ex3d_otp_ajax_verify' );

/**
 * Jelszavas bejelentkezés AJAX-szal (checkout modalhoz).
 */
function ex3d_password_login_ajax() {
    nocache_headers();

    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'ex3d_password_login' ) ) {
        wp_send_json_error( array( 'message' => __( 'A bejelentkezés nem sikerült. Próbáld újra.', 'exkluziv3d-theme' ) ), 400 );
    }

    $login_raw = isset( $_POST['login'] ) ? wp_unslash( $_POST['login'] ) : '';
    $password  = isset( $_POST['password'] ) ? (string) $_POST['password'] : '';
    $redirect_raw = isset( $_POST['redirect_to'] ) ? wp_unslash( $_POST['redirect_to'] ) : '';

    $login = trim( sanitize_text_field( $login_raw ) );
    if ( empty( $login ) || empty( $password ) ) {
        wp_send_json_error( array( 'message' => __( 'Kérlek, add meg az email címedet / felhasználónevedet és a jelszavadat.', 'exkluziv3d-theme' ) ), 400 );
    }

    // Rate limit a jelszavas próbálkozásokra (email / felhasználónév + IP alapján)
    if ( ex3d_otp_is_rate_limited( 'password', $login, 8, 900 ) ) {
        ex3d_otp_log( 'rate_limited_password_login', array( 'login_hash' => md5( strtolower( $login ) ) ) );
        wp_send_json_error( array( 'message' => __( 'Túl sok próbálkozás. Próbáld újra később.', 'exkluziv3d-theme' ) ), 429 );
    }

    // Email → felhasználónév konvertálás, ha szükséges.
    if ( is_email( $login ) ) {
        $user_obj = get_user_by( 'email', $login );
        if ( $user_obj ) {
            $login = $user_obj->user_login;
        }
    }

    $creds = array(
        'user_login'    => $login,
        'user_password' => $password,
        'remember'      => true,
    );

    $user = wp_signon( $creds, is_ssl() );
    if ( is_wp_error( $user ) ) {
        wp_send_json_error( array( 'message' => __( 'A bejelentkezés nem sikerült. Ellenőrizd az adatokat.', 'exkluziv3d-theme' ) ), 401 );
    }

    // WooCommerce session + auth cookie beállítás.
    wp_set_current_user( $user->ID );
    if ( function_exists( 'wc_set_customer_auth_cookie' ) ) {
        wc_set_customer_auth_cookie( $user->ID );
    } else {
        wp_set_auth_cookie( $user->ID, true, is_ssl() );
    }

    $checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/' );
    $redirect     = $checkout_url;
    if ( ! empty( $redirect_raw ) ) {
        $redirect = wp_validate_redirect( $redirect_raw, $checkout_url );
    }

    wp_send_json_success( array(
        'message'  => __( 'Sikeres bejelentkezés.', 'exkluziv3d-theme' ),
        'redirect' => $redirect,
    ) );
}
add_action( 'wp_ajax_nopriv_ex3d_password_login', 'ex3d_password_login_ajax' );
