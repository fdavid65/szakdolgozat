<?php
/**
 * Egyedi Ajánlatkérés Feldolgozó
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'wp_ajax_submit_custom_quote',        'exkluziv3d_custom_quote_handler' );
add_action( 'wp_ajax_nopriv_submit_custom_quote', 'exkluziv3d_custom_quote_handler' );

function ex3d_quote_allowed_extensions() {
    return [
        'stl', 'obj', '3mf', 'step', 'stp', 'iges', 'igs',
        'zip', '7z', 'rar',
        'pdf', 'jpg', 'jpeg', 'png',
    ];
}

function ex3d_quote_get_user_folder_slug( $email ) {
    $slug = sanitize_title( str_replace( [ '@', '.' ], '-', strtolower( (string) $email ) ) );
    if ( '' === $slug ) {
        $slug = 'unknown-user';
    }
    return $slug;
}

function ex3d_quote_php_upload_error_text( $error_code ) {
    $code = (int) $error_code;
    if ( UPLOAD_ERR_INI_SIZE === $code || UPLOAD_ERR_FORM_SIZE === $code ) {
        return 'Meretlimit tullepve.';
    }
    if ( UPLOAD_ERR_PARTIAL === $code ) {
        return 'A fajl csak reszlegesen toltodott fel.';
    }
    if ( UPLOAD_ERR_NO_FILE === $code ) {
        return 'Nem erkezett fajl.';
    }
    if ( UPLOAD_ERR_NO_TMP_DIR === $code ) {
        return 'Hianyzik a szerver ideiglenes mappaja.';
    }
    if ( UPLOAD_ERR_CANT_WRITE === $code ) {
        return 'A szerver nem tudta lemezre irni a fajlt.';
    }
    if ( UPLOAD_ERR_EXTENSION === $code ) {
        return 'Egy PHP kiegeszito megszakitotta a feltoltest.';
    }
    return 'Ismeretlen feltoltesi hiba.';
}

function ex3d_quote_ensure_private_dirs( $email ) {
    $base_abs = WP_CONTENT_DIR . '/private_uploads/ajanlatkeresek';
    $base_rel = 'private_uploads/ajanlatkeresek';

    wp_mkdir_p( $base_abs );

    $htaccess_path = $base_abs . '/.htaccess';
    if ( ! file_exists( $htaccess_path ) ) {
        file_put_contents( $htaccess_path, "Deny from all\n" );
    }

    $user_folder  = ex3d_quote_get_user_folder_slug( $email );
    $target_abs   = trailingslashit( $base_abs ) . $user_folder;
    $target_rel   = trailingslashit( $base_rel ) . $user_folder;

    wp_mkdir_p( $target_abs );

    return [
        'base_abs'   => $base_abs,
        'base_rel'   => $base_rel,
        'target_abs' => $target_abs,
        'target_rel' => $target_rel,
    ];
}

function ex3d_quote_store_uploaded_files( $files_input, $email ) {
    $stored_files   = [];
    $upload_errors  = [];
    $max_files      = 10;
    $max_total_size = 200 * 1024 * 1024;

    if (
        ! is_array( $files_input ) ||
        empty( $files_input['name'] ) ||
        ! is_array( $files_input['name'] ) ||
        empty( $files_input['name'][0] )
    ) {
        return [ $stored_files, $upload_errors, '' ];
    }

    $dirs       = ex3d_quote_ensure_private_dirs( $email );
    $files      = $files_input;
    $file_count = count( array_filter( $files['name'] ) );
    $total_size = array_sum( $files['size'] );

    if ( $file_count > $max_files ) {
        return [ [], [ "Maximum {$max_files} fajlt kuldhetsz." ], $dirs['target_rel'] ];
    }

    if ( $total_size > $max_total_size ) {
        return [ [], [ 'A feltoltott fajlok osszesitett merete meghaladja a 200 MB-os limitet.' ], $dirs['target_rel'] ];
    }

    $allowed_ext = ex3d_quote_allowed_extensions();

    foreach ( $files['name'] as $key => $original_name ) {
        if ( empty( $original_name ) ) {
            continue;
        }

        if ( ! isset( $files['error'][ $key ] ) || UPLOAD_ERR_OK !== (int) $files['error'][ $key ] ) {
            $error_code      = isset( $files['error'][ $key ] ) ? (int) $files['error'][ $key ] : -1;
            $upload_errors[] = $original_name . ' (' . ex3d_quote_php_upload_error_text( $error_code ) . ')';
            continue;
        }

        $tmp_name = isset( $files['tmp_name'][ $key ] ) ? $files['tmp_name'][ $key ] : '';
        if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
            $upload_errors[] = $original_name . ' (Atmeneti fajl nem ervenyes)';
            continue;
        }

        $sanitized_name = sanitize_file_name( $original_name );
        $extension      = strtolower( pathinfo( $sanitized_name, PATHINFO_EXTENSION ) );
        if ( '' === $extension || ! in_array( $extension, $allowed_ext, true ) ) {
            $upload_errors[] = $original_name . ' (Nem tamogatott kiterjesztes)';
            continue;
        }

        $final_name = wp_unique_filename( $dirs['target_abs'], $sanitized_name );
        $dest_abs   = trailingslashit( $dirs['target_abs'] ) . $final_name;

        if ( ! @move_uploaded_file( $tmp_name, $dest_abs ) ) {
            $upload_errors[] = $original_name . ' (Szerver oldali mentes sikertelen)';
            continue;
        }

        @chmod( $dest_abs, 0640 );

        $stored_files[] = [
            'name'          => $original_name,
            'stored_name'   => $final_name,
            'absolute_path' => $dest_abs,
            'relative_path' => trailingslashit( $dirs['target_rel'] ) . $final_name,
            'size'          => (int) $files['size'][ $key ],
        ];
    }

    return [ $stored_files, $upload_errors, $dirs['target_rel'] ];
}

function ex3d_quote_create_post( $payload ) {
    if ( ! post_type_exists( 'ex3d_quote_request' ) ) {
        return 0;
    }

    $name      = isset( $payload['name'] ) ? $payload['name'] : 'Ismeretlen';
    $form_type = isset( $payload['form_type'] ) && 'detailed' === $payload['form_type'] ? 'Reszletes' : 'Gyors';

    $post_id = wp_insert_post(
        [
            'post_type'   => 'ex3d_quote_request',
            'post_status' => 'publish',
            'post_title'  => sprintf( '%s - %s - %s', $name, $form_type, current_time( 'Y-m-d H:i' ) ),
        ],
        true
    );

    if ( is_wp_error( $post_id ) || ! $post_id ) {
        return 0;
    }

    update_post_meta( $post_id, '_ex3d_quote_data', $payload );

    return (int) $post_id;
}

function exkluziv3d_custom_quote_handler() {
    check_ajax_referer( 'quote_request_nonce', 'security' );

    $form_type = sanitize_text_field( wp_unslash( (string) ( $_POST['form_type'] ?? 'simple' ) ) );
    $name      = sanitize_text_field( wp_unslash( (string) ( $_POST['name'] ?? '' ) ) );
    $email     = sanitize_email( wp_unslash( (string) ( $_POST['email'] ?? '' ) ) );
    $phone     = sanitize_text_field( wp_unslash( (string) ( $_POST['phone'] ?? '' ) ) );
    $message   = sanitize_textarea_field( wp_unslash( (string) ( $_POST['message'] ?? '' ) ) );

    if ( empty( $name ) || ! is_email( $email ) ) {
        wp_send_json_error( [ 'message' => 'Kérjük, add meg a neved és érvényes e-mail címed!' ] );
    }

    // Linkek JSON-ból
    $raw_links = isset( $_POST['model_links_json'] ) ? wp_unslash( (string) $_POST['model_links_json'] ) : '[]';
    $links     = json_decode( $raw_links, true );
    if ( ! is_array( $links ) ) { $links = []; }
    $links = array_filter( $links, function( $l ) {
        $url = esc_url_raw( (string) $l );
        return '' !== $url && filter_var( $url, FILTER_VALIDATE_URL ) !== false;
    } );
    $links = array_values( array_map( 'esc_url_raw', $links ) );

    // Részletes mezők
    $detail_fields = [];
    if ( 'detailed' === $form_type ) {
        $detail_map = [
            'technology' => 'Nyomtatási technológia',
            'material'   => 'Anyagtípus',
            'quality'    => 'Minőség / Rétegvastagság',
            'infill'     => 'Kitöltöttség (%)',
            'quantity'   => 'Darabszám',
            'color'      => 'Szín',
            'finish'     => 'Utókezelés',
            'purpose'    => 'Felhasználás célja',
            'deadline'   => 'Hatarido',
        ];
        foreach ( $detail_map as $key => $label ) {
            $val = sanitize_text_field( wp_unslash( (string) ( $_POST[ $key ] ?? '' ) ) );
            if ( '' !== $val ) {
                $detail_fields[ $label ] = $val;
            }
        }
    }

    // Fajlok private tarolasba (private_uploads/ajanlatkeresek/felhasznalo)
    $files_input = isset( $_FILES['files'] ) && is_array( $_FILES['files'] ) ? $_FILES['files'] : [];
    list( $stored_files, $upload_errors, $storage_folder_rel ) = ex3d_quote_store_uploaded_files( $files_input, $email );

    if ( ! empty( $upload_errors ) && 1 === count( $upload_errors ) && false !== strpos( $upload_errors[0], 'Maximum ' ) ) {
        wp_send_json_error( [ 'message' => $upload_errors[0] ] );
    }
    if ( ! empty( $upload_errors ) && 1 === count( $upload_errors ) && false !== strpos( $upload_errors[0], 'A feltoltott fajlok osszesitett merete' ) ) {
        wp_send_json_error( [ 'message' => $upload_errors[0] ] );
    }

    $had_files_input = ! empty( $files_input['name'][0] );
    if ( $had_files_input && empty( $stored_files ) && ! empty( $upload_errors ) ) {
        wp_send_json_error( [ 'message' => 'A fajlfeltoltes sikertelen: ' . implode( '; ', $upload_errors ) ] );
    }

    $quote_payload = [
        'form_type'          => $form_type,
        'name'               => $name,
        'email'              => $email,
        'phone'              => $phone,
        'message'            => $message,
        'links'              => $links,
        'detail_fields'      => $detail_fields,
        'files'              => $stored_files,
        'storage_folder_rel' => $storage_folder_rel,
    ];

    $quote_post_id = ex3d_quote_create_post( $quote_payload );

    // Email összeállítása
    $to      = get_option( 'admin_email' );
    $subject = 'Új ajánlatkérés (' . ( 'detailed' === $form_type ? 'Részletes' : 'Gyors' ) . '): ' . $name;

    $body  = '<h2 style="color:#334155;">Új ajánlatkérés érkezett</h2>';
    $body .= '<table style="border-collapse:collapse;width:100%;font-family:sans-serif;font-size:14px;">';

    $rows = [
        'Név'         => esc_html( $name ),
        'E-mail'      => '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>',
        'Telefon'     => esc_html( $phone ?: '–' ),
        'Típus'       => 'detailed' === $form_type ? 'Részletes specifikáció' : 'Gyors ajánlat',
    ];

    foreach ( $rows as $label => $value ) {
        $body .= '<tr><td style="padding:8px 12px;background:#f8f9fa;font-weight:600;width:32%;border-bottom:1px solid #e9ecef;">' . esc_html( $label ) . '</td>';
        $body .= '<td style="padding:8px 12px;border-bottom:1px solid #e9ecef;">' . $value . '</td></tr>';
    }

    if ( ! empty( $links ) ) {
        $link_html = implode( '<br>', array_map( function( $l ) {
            return '<a href="' . esc_url( $l ) . '">' . esc_html( $l ) . '</a>';
        }, $links ) );
        $body .= '<tr><td style="padding:8px 12px;background:#f8f9fa;font-weight:600;border-bottom:1px solid #e9ecef;">Linkek</td>';
        $body .= '<td style="padding:8px 12px;border-bottom:1px solid #e9ecef;">' . $link_html . '</td></tr>';
    }

    foreach ( $detail_fields as $label => $value ) {
        $body .= '<tr><td style="padding:8px 12px;background:#f8f9fa;font-weight:600;border-bottom:1px solid #e9ecef;">' . esc_html( $label ) . '</td>';
        $body .= '<td style="padding:8px 12px;border-bottom:1px solid #e9ecef;">' . esc_html( $value ) . '</td></tr>';
    }

    if ( ! empty( $message ) ) {
        $body .= '<tr><td style="padding:8px 12px;background:#f8f9fa;font-weight:600;border-bottom:1px solid #e9ecef;vertical-align:top;">Megjegyzés</td>';
        $body .= '<td style="padding:8px 12px;border-bottom:1px solid #e9ecef;">' . nl2br( esc_html( $message ) ) . '</td></tr>';
    }

    $body .= '</table>';

    if ( ! empty( $stored_files ) ) {
        $body .= '<h3 style="margin-top:16px;">Feltoltott fajlok</h3><ul>';
        foreach ( $stored_files as $idx => $file_item ) {
            $line = esc_html( $file_item['name'] ) . ' - <code>' . esc_html( $file_item['relative_path'] ) . '</code>';
            if ( $quote_post_id && function_exists( 'ex3d_quote_get_download_url' ) ) {
                $dl_url = ex3d_quote_get_download_url( (int) $quote_post_id, (int) $idx );
                $line  .= ' - <a href="' . esc_url( $dl_url ) . '">Letoltes</a>';
            }
            $body .= '<li>' . $line . '</li>';
        }
        $body .= '</ul>';
    }

    if ( ! empty( $upload_errors ) ) {
        $body .= '<p style="color:#dc2626;margin-top:12px;">Nem sikerult feltolteni: ' . esc_html( implode( ', ', $upload_errors ) ) . '</p>';
    }

    if ( $quote_post_id ) {
        $edit_link = admin_url( 'post.php?post=' . (int) $quote_post_id . '&action=edit' );
        $body     .= '<p style="margin-top:12px;">Admin rekord: <a href="' . esc_url( $edit_link ) . '">Ajanlatkeres #' . (int) $quote_post_id . '</a></p>';
    }

    $headers = [ 'Content-Type: text/html; charset=UTF-8' ];
    $sent    = wp_mail( $to, $subject, $body, $headers );

    if ( $sent ) {
        wp_send_json_success( [ 'message' => 'Ajánlatkérésedet sikeresen elküldtük! Hamarosan felvesszük veled a kapcsolatot.' ] );
    } else {
        wp_send_json_error( [ 'message' => 'Az e-mail küldése nem sikerült. Kérlek, próbáld újra, vagy lépj kapcsolatba velünk közvetlenül.' ] );
    }
}