<?php
/**
 * Ajanlatkeresek CPT admin oldali tarolashoz.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_post_ex3d_quote_download_file', 'ex3d_quote_download_file_handler' );

function ex3d_quote_get_download_url( $post_id, $file_index ) {
    $post_id    = (int) $post_id;
    $file_index = (int) $file_index;
    $nonce      = wp_create_nonce( 'ex3d_quote_download_' . $post_id . '_' . $file_index );

    return add_query_arg(
        [
            'action' => 'ex3d_quote_download_file',
            'post'   => $post_id,
            'file'   => $file_index,
            'nonce'  => $nonce,
        ],
        admin_url( 'admin-post.php' )
    );
}

function ex3d_quote_download_file_handler() {
    if ( ! is_user_logged_in() ) {
        wp_die( 'Nincs jogosultsag.', 403 );
    }

    $post_id    = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
    $file_index = isset( $_GET['file'] ) ? (int) $_GET['file'] : -1;
    $nonce      = isset( $_GET['nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['nonce'] ) ) : '';

    if ( ! $post_id || $file_index < 0 ) {
        wp_die( 'Hibas kereses.', 400 );
    }

    if ( ! wp_verify_nonce( $nonce, 'ex3d_quote_download_' . $post_id . '_' . $file_index ) ) {
        wp_die( 'Ervenytelen token.', 403 );
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        wp_die( 'Nincs jogosultsag.', 403 );
    }

    $meta = get_post_meta( $post_id, '_ex3d_quote_data', true );
    if ( ! is_array( $meta ) || empty( $meta['files'] ) || ! is_array( $meta['files'] ) ) {
        wp_die( 'Nincs fajl ehhez az ajanlatkereshez.', 404 );
    }

    if ( ! isset( $meta['files'][ $file_index ] ) || ! is_array( $meta['files'][ $file_index ] ) ) {
        wp_die( 'A kert fajl nem talalhato.', 404 );
    }

    $file_item = $meta['files'][ $file_index ];
    $path      = isset( $file_item['absolute_path'] ) ? (string) $file_item['absolute_path'] : '';
    $rel_path  = isset( $file_item['relative_path'] ) ? (string) $file_item['relative_path'] : '';
    $name      = isset( $file_item['name'] ) ? (string) $file_item['name'] : basename( $path );

    // Regi rekordoknal lehet, hogy csak relative_path van eltarolva.
    if ( '' === $path && '' !== $rel_path ) {
        $rel_path = ltrim( str_replace( [ '\\\\', '\\' ], '/', $rel_path ), '/' );
        if ( 0 === strpos( $rel_path, 'private_uploads/' ) ) {
            $path = WP_CONTENT_DIR . '/' . $rel_path;
        }
    }

    if ( '' === $path || ! file_exists( $path ) || ! is_file( $path ) ) {
        wp_die( 'A fajl mar nem erheto el.', 404 );
    }

    $real_file = wp_normalize_path( realpath( $path ) );
    $real_base = wp_normalize_path( realpath( WP_CONTENT_DIR . '/private_uploads/ajanlatkeresek' ) );
    if ( ! $real_file || ! $real_base || 0 !== strpos( $real_file, $real_base ) ) {
        wp_die( 'Ervenytelen fajl utvonal.', 403 );
    }

    nocache_headers();
    header( 'Content-Description: File Transfer' );
    header( 'Content-Type: application/octet-stream' );
    header( 'Content-Disposition: attachment; filename="' . rawurlencode( sanitize_file_name( $name ) ) . '"' );
    header( 'Content-Length: ' . filesize( $path ) );

    readfile( $path );
    exit;
}

add_action( 'init', 'ex3d_register_quote_request_cpt' );
function ex3d_register_quote_request_cpt() {
    $labels = [
        'name'               => 'Ajánlatkeresek',
        'singular_name'      => 'Ajánlatkeres',
        'menu_name'          => 'Ajánlatkérések',
        'name_admin_bar'     => 'Ajánlatkeres',
        'add_new'            => 'Új',
        'add_new_item'       => 'Új ajánlatkérés',
        'new_item'           => 'Új ajánlatkérés',
        'edit_item'          => 'Ajánlatkérés szerkesztése',
        'view_item'          => 'Ajánlatkérés megtekintése',
        'all_items'          => 'Összes ajánlatkérés',
        'search_items'       => 'Ajánlatkérés keresése',
        'not_found'          => 'Nincs ajánlatkérés.',
        'not_found_in_trash' => 'Nincs ajánlatkérés a lomtárban.',
    ];

    register_post_type(
        'ex3d_quote_request',
        [
            'labels'              => $labels,
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'menu_position'       => 26,
            'menu_icon'           => 'dashicons-email-alt2',
            'supports'            => [ 'title' ],
            'capability_type'     => 'post',
            'map_meta_cap'        => true,
            'has_archive'         => false,
            'exclude_from_search' => true,
            'show_in_rest'        => false,
        ]
    );
}

add_action( 'add_meta_boxes', 'ex3d_quote_request_add_meta_box' );
function ex3d_quote_request_add_meta_box() {
    add_meta_box(
        'ex3d-quote-request-data',
        'Ajanlatkeres adatai',
        'ex3d_quote_request_render_meta_box',
        'ex3d_quote_request',
        'normal',
        'high'
    );
}

function ex3d_quote_request_render_meta_box( $post ) {
    $meta = get_post_meta( $post->ID, '_ex3d_quote_data', true );
    if ( ! is_array( $meta ) ) {
        $meta = [];
    }

    $name        = isset( $meta['name'] ) ? $meta['name'] : '';
    $email       = isset( $meta['email'] ) ? $meta['email'] : '';
    $phone       = isset( $meta['phone'] ) ? $meta['phone'] : '';
    $form_type   = isset( $meta['form_type'] ) ? $meta['form_type'] : '';
    $message     = isset( $meta['message'] ) ? $meta['message'] : '';
    $detail      = isset( $meta['detail_fields'] ) && is_array( $meta['detail_fields'] ) ? $meta['detail_fields'] : [];
    $links       = isset( $meta['links'] ) && is_array( $meta['links'] ) ? $meta['links'] : [];
    $files       = isset( $meta['files'] ) && is_array( $meta['files'] ) ? $meta['files'] : [];
    $folder_rel  = isset( $meta['storage_folder_rel'] ) ? $meta['storage_folder_rel'] : '';

    echo '<table class="widefat striped" style="max-width:100%;">';
    echo '<tbody>';
    echo '<tr><td style="width:220px;"><strong>Név</strong></td><td>' . esc_html( $name ) . '</td></tr>';
    echo '<tr><td><strong>E-mail</strong></td><td><a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a></td></tr>';
    echo '<tr><td><strong>Telefon</strong></td><td>' . esc_html( $phone ) . '</td></tr>';
    echo '<tr><td><strong>Típus</strong></td><td>' . esc_html( $form_type ) . '</td></tr>';
    echo '<tr><td><strong>Tárhely mappa</strong></td><td>' . esc_html( $folder_rel ) . '</td></tr>';
    echo '</tbody>';
    echo '</table>';

    if ( ! empty( $links ) ) {
        echo '<h4 style="margin-top:16px;">Linkek</h4><ul>';
        foreach ( $links as $link ) {
            echo '<li><a href="' . esc_url( $link ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $link ) . '</a></li>';
        }
        echo '</ul>';
    }

    if ( ! empty( $detail ) ) {
        echo '<h4 style="margin-top:16px;">Részletes adatok</h4>';
        echo '<table class="widefat striped" style="max-width:100%;"><tbody>';
        foreach ( $detail as $label => $value ) {
            echo '<tr><td style="width:220px;"><strong>' . esc_html( $label ) . '</strong></td><td>' . esc_html( $value ) . '</td></tr>';
        }
        echo '</tbody></table>';
    }

    if ( '' !== $message ) {
        echo '<h4 style="margin-top:16px;">Megjegyzés</h4>';
        echo '<p style="white-space:pre-wrap;">' . esc_html( $message ) . '</p>';
    }

    if ( ! empty( $files ) ) {
        echo '<h4 style="margin-top:16px;">Feltöltött fájlok</h4><ul>';
        foreach ( $files as $idx => $file_item ) {
            $name = isset( $file_item['name'] ) ? $file_item['name'] : '';
            $rel  = isset( $file_item['relative_path'] ) ? $file_item['relative_path'] : '';
            $url  = ex3d_quote_get_download_url( (int) $post->ID, (int) $idx );
            echo '<li><strong>' . esc_html( $name ) . '</strong> - <a href="' . esc_url( $url ) . '">Letöltés</a><br><code>' . esc_html( $rel ) . '</code></li>';
        }
        echo '</ul>';
    }
}

add_filter( 'manage_ex3d_quote_request_posts_columns', 'ex3d_quote_request_columns' );
function ex3d_quote_request_columns( $columns ) {
    return [
        'cb'          => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
        'title'       => 'Azonosito',
        'ex3d_name'   => 'Nev',
        'ex3d_email'  => 'E-mail',
        'ex3d_phone'  => 'Telefon',
        'ex3d_type'   => 'Tipus',
        'date'        => 'Datum',
    ];
}

add_action( 'manage_ex3d_quote_request_posts_custom_column', 'ex3d_quote_request_column_content', 10, 2 );
function ex3d_quote_request_column_content( $column, $post_id ) {
    $meta = get_post_meta( $post_id, '_ex3d_quote_data', true );
    if ( ! is_array( $meta ) ) {
        $meta = [];
    }

    if ( 'ex3d_name' === $column ) {
        echo esc_html( isset( $meta['name'] ) ? $meta['name'] : '' );
    }

    if ( 'ex3d_email' === $column ) {
        $email = isset( $meta['email'] ) ? $meta['email'] : '';
        if ( '' !== $email ) {
            echo '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
        }
    }

    if ( 'ex3d_phone' === $column ) {
        echo esc_html( isset( $meta['phone'] ) ? $meta['phone'] : '' );
    }

    if ( 'ex3d_type' === $column ) {
        echo esc_html( isset( $meta['form_type'] ) ? $meta['form_type'] : '' );
    }
}
