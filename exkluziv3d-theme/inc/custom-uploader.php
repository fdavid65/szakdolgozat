<?php
/**
 * Exkluziv3D egyedi kepfeltolto rendszer.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function ex3d_private_upload_base_dir() {
    return WP_CONTENT_DIR . '/private_uploads';
}

function ex3d_private_upload_ensure_dir() {
    $dir = ex3d_private_upload_base_dir();
    if ( ! file_exists( $dir ) ) {
        wp_mkdir_p( $dir );
    }
    $htaccess = trailingslashit( $dir ) . '.htaccess';
    if ( ! file_exists( $htaccess ) ) {
        file_put_contents( $htaccess, "Deny from all\n" );
    }
}

function ex3d_private_upload_allowed_mimes( $product_id ) {
    $allowed_map = array(
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
    );

    $saved_exts = (string) get_post_meta( $product_id, '_custom_upload_extensions', true );
    $exts       = array_filter( array_map( 'trim', explode( ',', strtolower( $saved_exts ) ) ) );
    if ( empty( $exts ) ) {
        $exts = array( 'jpg', 'png', 'jpeg' );
    }

    $mimes = array();
    foreach ( $exts as $ext ) {
        if ( isset( $allowed_map[ $ext ] ) ) {
            $mimes[ $ext ] = $allowed_map[ $ext ];
        }
    }

    return empty( $mimes ) ? array( 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png' ) : $mimes;
}

function ex3d_private_upload_session_files() {
    if ( ! function_exists( 'WC' ) || ! WC()->session ) {
        return array();
    }

    $files = WC()->session->get( 'ex3d_uploaded_files', array() );
    return is_array( $files ) ? $files : array();
}

function ex3d_private_upload_session_set_files( $files ) {
    if ( function_exists( 'WC' ) && WC()->session ) {
        WC()->session->set( 'ex3d_uploaded_files', array_values( array_unique( array_filter( array_map( 'sanitize_file_name', (array) $files ) ) ) ) );
    }
}

function ex3d_private_upload_session_add_file( $filename ) {
    $files   = ex3d_private_upload_session_files();
    $files[] = sanitize_file_name( $filename );
    ex3d_private_upload_session_set_files( $files );
}

function ex3d_private_upload_session_remove_file( $filename ) {
    $filename = sanitize_file_name( $filename );
    $files    = array_values( array_filter( ex3d_private_upload_session_files(), function( $existing ) use ( $filename ) {
        return sanitize_file_name( $existing ) !== $filename;
    } ) );
    ex3d_private_upload_session_set_files( $files );
}

function ex3d_private_upload_session_owns_file( $filename ) {
    $filename = sanitize_file_name( $filename );
    return in_array( $filename, ex3d_private_upload_session_files(), true );
}

function ex3d_private_upload_parse_files_csv( $files_str ) {
    $parts = array_filter( array_map( 'trim', explode( ',', (string) $files_str ) ) );
    return array_values( array_unique( array_map( 'sanitize_file_name', $parts ) ) );
}

/**
 * Fajlnevlista normalizalasa (CSV string vagy tomb).
 *
 * @param mixed $value CSV vagy tomb.
 * @return string[]
 */
function ex3d_private_upload_normalize_file_list( $value ) {
    if ( is_array( $value ) ) {
        $parts = $value;
    } else {
        $parts = ex3d_private_upload_parse_files_csv( $value );
    }

    return array_values( array_unique( array_filter( array_map( 'sanitize_file_name', $parts ) ) ) );
}

/**
 * Termekhez beallitott max. felbontas (px). Ures/ervenytelen -> 0 (nincs limit).
 *
 * @param int $product_id Termek ID.
 * @return int
 */
function ex3d_get_product_upload_max_resolution( $product_id ) {
    $raw = trim( (string) get_post_meta( absint( $product_id ), '_custom_upload_resolution', true ) );
    if ( '' === $raw || '0' === $raw ) {
        return 0;
    }

    if ( preg_match( '/^(\d+)\s*[xX×]\s*(\d+)$/', $raw, $matches ) ) {
        $w = absint( $matches[1] );
        $h = absint( $matches[2] );
        return max( $w, $h );
    }

    if ( preg_match( '/^\d+$/', $raw ) ) {
        return absint( $raw );
    }

    return 0;
}

/**
 * Kepfelbontas ellenorzese feltolteskor (csak ervenyes kepfajloknal).
 *
 * @param string $file_path Fajl eleresi ut.
 * @param int    $max_resolution Max. szelesseg/magassag px-ben.
 * @return true|WP_Error
 */
function ex3d_validate_uploaded_image_resolution( $file_path, $max_resolution ) {
    $max_resolution = absint( $max_resolution );
    if ( $max_resolution <= 0 || '' === (string) $file_path ) {
        return true;
    }

    if ( ! is_readable( $file_path ) ) {
        return true;
    }

    $image_size = @getimagesize( $file_path );
    if ( false === $image_size || empty( $image_size[0] ) || empty( $image_size[1] ) ) {
        return true;
    }

    $width  = (int) $image_size[0];
    $height = (int) $image_size[1];

    if ( $width > $max_resolution || $height > $max_resolution ) {
        return new WP_Error(
            'ex3d_resolution_too_large',
            sprintf(
                /* translators: %d: maximum width/height in pixels */
                __( 'A feltoltott kep felbontasa tul nagy. A megengedett maximalis meret: %d px.', 'exkluziv3d-theme' ),
                $max_resolution
            )
        );
    }

    return true;
}

/**
 * Biztonsagos abszolut ut a private_uploads mappan belul.
 *
 * @param string $filename Sanitizalt fajlnev.
 * @return string Ures, ha nem biztonsagos vagy nem letezik.
 */
function ex3d_private_upload_resolve_safe_path( $filename ) {
    $filename = sanitize_file_name( $filename );
    if ( '' === $filename ) {
        return '';
    }

    $base_dir  = ex3d_private_upload_base_dir();
    $file_path = trailingslashit( $base_dir ) . $filename;

    if ( ! file_exists( $file_path ) || ! is_file( $file_path ) ) {
        return '';
    }

    $real_base = realpath( $base_dir );
    $real_file = realpath( $file_path );

    if ( ! $real_base || ! $real_file || 0 !== strpos( $real_file, $real_base ) ) {
        return '';
    }

    return $real_file;
}

function ex3d_private_upload_file_in_session( $filename ) {
    return ex3d_private_upload_session_owns_file( $filename );
}

function ex3d_private_upload_file_in_cart( $filename ) {
    $filename = sanitize_file_name( $filename );
    if ( '' === $filename || ! function_exists( 'WC' ) || ! WC()->cart ) {
        return false;
    }

    foreach ( WC()->cart->get_cart() as $cart_item ) {
        if ( empty( $cart_item['ex3d_files'] ) ) {
            continue;
        }

        $files = ex3d_private_upload_normalize_file_list( $cart_item['ex3d_files'] );
        if ( in_array( $filename, $files, true ) ) {
            return true;
        }
    }

    return false;
}

/**
 * Bejelentkezett vasarlo sajat rendelesei kozott keres fajlnevet.
 *
 * @param string $filename Sanitizalt fajlnev.
 * @return bool
 */
function ex3d_private_upload_file_in_customer_orders( $filename ) {
    $filename = sanitize_file_name( $filename );
    if ( '' === $filename || ! is_user_logged_in() ) {
        return false;
    }

    $user_id = get_current_user_id();
    if ( $user_id <= 0 || ! function_exists( 'wc_get_orders' ) ) {
        return false;
    }

    $order_ids = wc_get_orders(
        array(
            'customer_id' => $user_id,
            'limit'       => 50,
            'status'      => array( 'pending', 'processing', 'on-hold', 'completed' ),
            'return'      => 'ids',
        )
    );

    if ( empty( $order_ids ) ) {
        return false;
    }

    foreach ( $order_ids as $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            continue;
        }

        foreach ( $order->get_items() as $item ) {
            $files_str = $item->get_meta( 'Feltoltott kepek' );
            if ( '' === (string) $files_str ) {
                continue;
            }

            $files = ex3d_private_upload_normalize_file_list( $files_str );
            if ( in_array( $filename, $files, true ) ) {
                return true;
            }
        }
    }

    return false;
}

/**
 * Privat kep megtekinthetosege (proxy): admin, session, kosar vagy sajat rendeles.
 *
 * @param string $filename Fajlnev.
 * @return bool
 */
function ex3d_private_upload_user_can_view( $filename ) {
    $filename = sanitize_file_name( $filename );
    if ( '' === $filename ) {
        return false;
    }

    if ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'edit_shop_orders' ) ) {
        return true;
    }

    if ( ex3d_private_upload_file_in_session( $filename ) ) {
        return true;
    }

    if ( ex3d_private_upload_file_in_cart( $filename ) ) {
        return true;
    }

    if ( is_user_logged_in() && ex3d_private_upload_file_in_customer_orders( $filename ) ) {
        return true;
    }

    return false;
}

function ex3d_private_upload_get_signed_url( $filename ) {
    $filename = sanitize_file_name( $filename );
    return add_query_arg(
        array(
            'ex3d_show_img' => rawurlencode( $filename ),
            '_ex3dnonce'    => wp_create_nonce( 'ex3d_show_img_' . $filename ),
        ),
        home_url( '/' )
    );
}

function ex3d_private_upload_render_gallery_html( $files, $size, $gallery, $inline = false ) {
    $files = array_filter( array_map( 'sanitize_file_name', (array) $files ) );
    if ( empty( $files ) ) {
        return '';
    }

    $wrapper_style = $inline ? 'display:flex; gap:10px; margin-top:10px; flex-wrap:wrap;' : 'display:block; margin-top:8px;';
    $html          = '<div style="' . esc_attr( $wrapper_style ) . '">';

    foreach ( $files as $file ) {
        $img_url = ex3d_private_upload_get_signed_url( $file );
        $html   .= '<a href="' . esc_url( $img_url ) . '" class="glightbox" data-gallery="' . esc_attr( $gallery ) . '" target="_blank" rel="noopener noreferrer">';
        $html   .= '<img src="' . esc_url( $img_url ) . '" alt="' . esc_attr__( 'Feltoltott kep', 'exkluziv3d-theme' ) . '" style="width:' . (int) $size . 'px; height:' . (int) $size . 'px; object-fit:cover; border:1px solid #ccc; border-radius:8px;"';
        $html   .= $inline ? '>' : ' class="me-1 shadow-sm">';
        $html   .= '</a>';
    }

    $html .= '</div>';
    return $html;
}

// 1. Admin felulet a termek szerkesztoben.
add_filter( 'woocommerce_product_data_tabs', function( $tabs ) {
    $tabs['ex3d_upload'] = array(
        'label'  => __( 'Egyedi kepfeltoltes', 'exkluziv3d-theme' ),
        'target' => 'ex3d_upload_panel',
        'class'  => array( 'show_if_simple', 'show_if_variable' ),
    );
    return $tabs;
} );

add_action( 'woocommerce_product_data_panels', function() {
    global $post;

    echo '<div id="ex3d_upload_panel" class="panel woocommerce_options_panel">';
    echo '<div class="options_group">';
    wp_nonce_field( 'ex3d_custom_uploader_meta', 'ex3d_custom_uploader_meta_nonce' );

    woocommerce_wp_checkbox( array( 'id' => '_enable_custom_upload', 'label' => __( 'Feltoltes engedelyezese', 'exkluziv3d-theme' ) ) );
    woocommerce_wp_checkbox( array( 'id' => '_custom_upload_required', 'label' => __( 'Feltoltes kotelezo?', 'exkluziv3d-theme' ), 'description' => __( 'A vasarlo nem teheti kosarba a termeket kep nelkul.', 'exkluziv3d-theme' ) ) );
    woocommerce_wp_text_input( array( 'id' => '_custom_upload_max_files', 'label' => __( 'Max. fajlok szama', 'exkluziv3d-theme' ), 'type' => 'number', 'value' => get_post_meta( $post->ID, '_custom_upload_max_files', true ) ?: '1' ) );
    woocommerce_wp_text_input( array( 'id' => '_custom_upload_max_size', 'label' => __( 'Max. fajlmeret (MB)', 'exkluziv3d-theme' ), 'type' => 'number', 'value' => get_post_meta( $post->ID, '_custom_upload_max_size', true ) ?: '5' ) );
    woocommerce_wp_text_input( array( 'id' => '_custom_upload_extensions', 'label' => __( 'Engedelyezett kiterjesztesek', 'exkluziv3d-theme' ), 'value' => get_post_meta( $post->ID, '_custom_upload_extensions', true ) ?: 'jpg, png, jpeg' ) );
    woocommerce_wp_text_input( array( 'id' => '_custom_upload_resolution', 'label' => __( 'Max. felbontas (pl: 2000x2000)', 'exkluziv3d-theme' ), 'value' => get_post_meta( $post->ID, '_custom_upload_resolution', true ) ) );

    echo '</div></div>';
} );

add_action( 'woocommerce_process_product_meta', function( $post_id ) {
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $nonce = isset( $_POST['ex3d_custom_uploader_meta_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ex3d_custom_uploader_meta_nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'ex3d_custom_uploader_meta' ) ) {
        return;
    }

    update_post_meta( $post_id, '_enable_custom_upload', isset( $_POST['_enable_custom_upload'] ) ? 'yes' : 'no' );
    update_post_meta( $post_id, '_custom_upload_required', isset( $_POST['_custom_upload_required'] ) ? 'yes' : 'no' );
    update_post_meta( $post_id, '_custom_upload_max_files', absint( $_POST['_custom_upload_max_files'] ?? 1 ) );
    update_post_meta( $post_id, '_custom_upload_max_size', absint( $_POST['_custom_upload_max_size'] ?? 5 ) );
    update_post_meta( $post_id, '_custom_upload_extensions', sanitize_text_field( wp_unslash( $_POST['_custom_upload_extensions'] ?? 'jpg, png, jpeg' ) ) );
    update_post_meta( $post_id, '_custom_upload_resolution', sanitize_text_field( wp_unslash( $_POST['_custom_upload_resolution'] ?? '' ) ) );
} );

// 2. Biztonsagi mappa es kep proxy.
add_action( 'init', function() {
    ex3d_private_upload_ensure_dir();

    if ( ! isset( $_GET['ex3d_show_img'] ) ) {
        return;
    }

    $filename = sanitize_file_name( wp_unslash( $_GET['ex3d_show_img'] ) );
    $nonce    = isset( $_GET['_ex3dnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_ex3dnonce'] ) ) : '';
    if ( '' === $filename || ! wp_verify_nonce( $nonce, 'ex3d_show_img_' . $filename ) ) {
        status_header( 403 );
        exit;
    }

    if ( ! ex3d_private_upload_user_can_view( $filename ) ) {
        status_header( 403 );
        exit;
    }

    $file_path = ex3d_private_upload_resolve_safe_path( $filename );
    if ( '' === $file_path ) {
        status_header( 404 );
        exit;
    }

    $mime = function_exists( 'mime_content_type' ) ? mime_content_type( $file_path ) : 'application/octet-stream';
    nocache_headers();
    header( 'X-Content-Type-Options: nosniff' );
    header( 'Content-Type: ' . sanitize_text_field( (string) $mime ) );
    header( 'Content-Length: ' . filesize( $file_path ) );
    readfile( $file_path );
    exit;
} );

// 3. Frontend megjelenites.
add_action( 'woocommerce_before_add_to_cart_button', function() {
    global $product;
    if ( ! $product || get_post_meta( $product->get_id(), '_enable_custom_upload', true ) !== 'yes' ) {
        return;
    }

    $is_required = get_post_meta( $product->get_id(), '_custom_upload_required', true ) === 'yes';
    $max_files   = max( 1, absint( get_post_meta( $product->get_id(), '_custom_upload_max_files', true ) ?: 1 ) );
    $max_size    = max( 1, absint( get_post_meta( $product->get_id(), '_custom_upload_max_size', true ) ?: 5 ) );
    $exts        = (string) get_post_meta( $product->get_id(), '_custom_upload_extensions', true );
    $exts        = '' !== $exts ? $exts : 'jpg, png, jpeg';
    ?>
    <div class="ex3d-upload-wrapper w-100 mb-4 p-3 border rounded-4 bg-light shadow-sm">
        <label class="fw-bold mb-3 d-block">
            <i class="bi bi-cloud-upload me-2 text-primary"></i>
            <?php esc_html_e( 'Tolts fel egyedi kepet', 'exkluziv3d-theme' ); ?>
            <?php if ( $is_required ) : ?>
                <span class="text-danger">*</span>
            <?php endif; ?>
        </label>
        <div id="ex3d-dropzone" class="dropzone d-flex flex-column align-items-center justify-content-center p-4 border-2 border-dashed rounded-3 bg-white position-relative"
             style="cursor:pointer; min-height: 150px;"
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             data-max-files="<?php echo esc_attr( $max_files ); ?>">
            <i class="bi bi-image display-6 text-muted mb-2"></i>
            <p class="small mb-0 text-center text-muted"><?php esc_html_e( 'Huzd ide a fajlokat vagy kattints ide', 'exkluziv3d-theme' ); ?></p>
            <span class="x-small text-muted" style="font-size: 11px;">
                <?php echo esc_html( sprintf( 'Max: %1$s kep, %2$sMB (%3$s)', $max_files, $max_size, $exts ) ); ?>
            </span>
            <input type="file" id="ex3d-file-input" style="display:none;" multiple accept="image/*">
        </div>
        <div id="ex3d-previews" class="row g-2 mt-3"></div>
        <input type="hidden" name="custom_uploaded_files" id="ex3d-hidden-input">
    </div>
    <?php
} );

// 4. AJAX feltoltes es torles.
add_action( 'wp_ajax_ex3d_upload', 'ex3d_handle_ajax_upload' );
add_action( 'wp_ajax_nopriv_ex3d_upload', 'ex3d_handle_ajax_upload' );
function ex3d_handle_ajax_upload() {
    check_ajax_referer( 'ex3d_upload_nonce', 'nonce' );

    if ( empty( $_FILES['file'] ) || ! is_array( $_FILES['file'] ) ) {
        wp_send_json_error( array( 'msg' => 'Hianyzik a feltoltendo fajl.' ), 400 );
    }

    $product_id = absint( $_POST['product_id'] ?? 0 );
    $product    = $product_id ? wc_get_product( $product_id ) : null;
    if ( ! $product || 'yes' !== get_post_meta( $product_id, '_enable_custom_upload', true ) ) {
        wp_send_json_error( array( 'msg' => 'Ervenytelen termek.' ), 400 );
    }

    $session_files = ex3d_private_upload_session_files();
    $max_files     = max( 1, absint( get_post_meta( $product_id, '_custom_upload_max_files', true ) ?: 1 ) );
    if ( count( $session_files ) >= $max_files ) {
        wp_send_json_error( array( 'msg' => 'Elerted a feltoltheto kepek maximalis szamat.' ), 400 );
    }

    $max_size_mb = max( 1, absint( get_post_meta( $product_id, '_custom_upload_max_size', true ) ?: 5 ) );
    $max_bytes   = $max_size_mb * 1024 * 1024;
    if ( ! empty( $_FILES['file']['size'] ) && (int) $_FILES['file']['size'] > $max_bytes ) {
        wp_send_json_error( array( 'msg' => 'A fajl tul nagy.' ), 400 );
    }

    ex3d_private_upload_ensure_dir();
    $mimes             = ex3d_private_upload_allowed_mimes( $product_id );
    $original_filename = sanitize_file_name( wp_unslash( $_FILES['file']['name'] ?? '' ) );
    $checked_filetype  = wp_check_filetype_and_ext( $_FILES['file']['tmp_name'], $original_filename, $mimes );
    if ( empty( $checked_filetype['ext'] ) || empty( $checked_filetype['type'] ) ) {
        wp_send_json_error( array( 'msg' => 'Nem tamogatott fajltipus.' ), 400 );
    }

    $max_resolution = ex3d_get_product_upload_max_resolution( $product_id );
    if ( $max_resolution > 0 && ! empty( $_FILES['file']['tmp_name'] ) ) {
        $resolution_check = ex3d_validate_uploaded_image_resolution( $_FILES['file']['tmp_name'], $max_resolution );
        if ( is_wp_error( $resolution_check ) ) {
            wp_send_json_error( array( 'msg' => $resolution_check->get_error_message() ), 400 );
        }
    }

    $upload_filter = function( $dirs ) {
        $dirs['subdir'] = '';
        $dirs['basedir'] = ex3d_private_upload_base_dir();
        $dirs['baseurl'] = '';
        $dirs['path'] = $dirs['basedir'];
        $dirs['url'] = '';
        return $dirs;
    };
    add_filter( 'upload_dir', $upload_filter );
    $uploaded = wp_handle_upload(
        $_FILES['file'],
        array(
            'test_form' => false,
            'mimes'     => $mimes,
        )
    );
    remove_filter( 'upload_dir', $upload_filter );

    if ( $uploaded && ! isset( $uploaded['error'] ) && ! empty( $uploaded['file'] ) ) {
        $filename = basename( $uploaded['file'] );
        @chmod( $uploaded['file'], 0640 );
        ex3d_private_upload_session_add_file( $filename );
        wp_send_json_success( array( 'filename' => sanitize_file_name( $filename ) ) );
    }

    $message = isset( $uploaded['error'] ) ? sanitize_text_field( $uploaded['error'] ) : 'Hiba tortent.';
    wp_send_json_error( array( 'msg' => $message ), 400 );
}

add_action( 'wp_ajax_ex3d_delete_file', 'ex3d_handle_ajax_delete' );
add_action( 'wp_ajax_nopriv_ex3d_delete_file', 'ex3d_handle_ajax_delete' );
function ex3d_handle_ajax_delete() {
    check_ajax_referer( 'ex3d_upload_nonce', 'nonce' );

    $filename = sanitize_file_name( wp_unslash( $_POST['filename'] ?? '' ) );
    if ( '' === $filename || ! ex3d_private_upload_session_owns_file( $filename ) ) {
        wp_send_json_error( array( 'msg' => 'A fajl nem torolheto.' ), 403 );
    }

    $file_path = trailingslashit( ex3d_private_upload_base_dir() ) . $filename;
    if ( file_exists( $file_path ) && is_file( $file_path ) ) {
        @unlink( $file_path );
    }

    ex3d_private_upload_session_remove_file( $filename );
    wp_send_json_success();
}

// 5. Validacio.
add_filter( 'woocommerce_add_to_cart_validation', 'exkluziv3d_validate_custom_upload', 10, 3 );
function exkluziv3d_validate_custom_upload( $passed, $product_id, $quantity ) {
    if ( get_post_meta( $product_id, '_enable_custom_upload', true ) !== 'yes' ) {
        return $passed;
    }

    $files = ex3d_private_upload_parse_files_csv( wp_unslash( $_POST['custom_uploaded_files'] ?? '' ) );
    $max   = max( 1, absint( get_post_meta( $product_id, '_custom_upload_max_files', true ) ?: 1 ) );

    if ( get_post_meta( $product_id, '_custom_upload_required', true ) === 'yes' && empty( $files ) ) {
        wc_add_notice( __( 'Kerjuk, tolts fel legalabb egy kepet a termek kosarba helyezesehez!', 'exkluziv3d-theme' ), 'error' );
        return false;
    }

    if ( count( $files ) > $max ) {
        wc_add_notice( __( 'Tul sok feltoltott kepet adtal meg.', 'exkluziv3d-theme' ), 'error' );
        return false;
    }

    foreach ( $files as $file ) {
        if ( ! ex3d_private_upload_session_owns_file( $file ) ) {
            wc_add_notice( __( 'Ervenytelen vagy mar nem elerheto feltoltott fajl.', 'exkluziv3d-theme' ), 'error' );
            return false;
        }
    }

    return $passed;
}

// 6. Kosar integracio es lightbox.
add_filter( 'woocommerce_add_cart_item_data', function( $cart_data, $pid ) {
    $files = ex3d_private_upload_parse_files_csv( wp_unslash( $_POST['custom_uploaded_files'] ?? '' ) );
    if ( ! empty( $files ) ) {
        $owned = array_values( array_filter( $files, 'ex3d_private_upload_session_owns_file' ) );
        if ( ! empty( $owned ) ) {
            $cart_data['ex3d_files']      = implode( ', ', $owned );
            $cart_data['ex3d_upload_key'] = wp_generate_uuid4();
        }
    }
    return $cart_data;
}, 10, 2 );

add_filter( 'woocommerce_get_item_data', function( $data, $cart_item ) {
    if ( isset( $cart_item['ex3d_files'] ) ) {
        $files        = ex3d_private_upload_parse_files_csv( $cart_item['ex3d_files'] );
        $display_html = ex3d_private_upload_render_gallery_html( $files, 60, 'cart-gallery', true );
        $data[]       = array(
            'name'    => __( 'Feltoltott kep', 'exkluziv3d-theme' ),
            'display' => wp_kses_post( $display_html ),
        );
    }
    return $data;
}, 10, 2 );

// 7. Automatikus torles.
add_action( 'woocommerce_cart_item_removed', 'exkluziv3d_delete_uploads_on_cart_remove', 10, 2 );
function exkluziv3d_delete_uploads_on_cart_remove( $cart_item_key, $cart ) {
    $removed_item = $cart->removed_cart_contents[ $cart_item_key ] ?? array();
    if ( ! empty( $removed_item['ex3d_files'] ) ) {
        $files      = ex3d_private_upload_parse_files_csv( $removed_item['ex3d_files'] );
        $upload_dir = trailingslashit( ex3d_private_upload_base_dir() );
        foreach ( $files as $file ) {
            $file_path = $upload_dir . sanitize_file_name( $file );
            if ( file_exists( $file_path ) && is_file( $file_path ) ) {
                @unlink( $file_path );
            }
            ex3d_private_upload_session_remove_file( $file );
        }
    }
}

// 8. Rendeles integracio.
add_action( 'woocommerce_checkout_create_order_line_item', function( $item, $key, $values ) {
    if ( isset( $values['ex3d_files'] ) ) {
        $item->add_meta_data( 'Feltoltott kepek', sanitize_text_field( $values['ex3d_files'] ) );
    }
}, 10, 3 );

add_filter( 'woocommerce_display_item_meta', function( $html, $item, $args ) {
    $files_str = $item->get_meta( 'Feltoltott kepek' );
    if ( ! $files_str ) {
        return $html;
    }

    $files   = ex3d_private_upload_parse_files_csv( $files_str );
    $gallery = is_admin() ? 'admin-gallery' : 'checkout-gallery';
    $size    = is_admin() ? 80 : 50;
    $extra   = ex3d_private_upload_render_gallery_html( $files, $size, $gallery, true );

    return $html . wp_kses_post( $extra );
}, 10, 3 );