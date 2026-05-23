<?php
defined( 'ABSPATH' ) || exit;

/**
 * Kvikk csomagcímke (Create Shipment) kezelés.
 *
 * - Payload építés rendelésből
 * - API hívás
 * - Admin felületi akciók (próba + éles címkegenerálás)
 */

/**
 * Kvikk Create Shipment payload építése egy Woo rendelésből.
 *
 * @param int|WC_Order $order_order
 * @return array|WP_Error
 */
function ex3d_kvikk_build_shipment_payload( $order_order ) {
    if ( is_numeric( $order_order ) ) {
        $order = wc_get_order( $order_order );
    } else {
        $order = $order_order;
    }

    if ( ! $order instanceof WC_Order ) {
        return new WP_Error( 'invalid_order', __( 'Érvénytelen rendelés.', 'exkluziv3d-theme' ) );
    }

    $order_id = $order->get_id();

    $point = get_post_meta( $order_id, '_selected_shipping_point', true );
    if ( ! is_array( $point ) || empty( $point['courier'] ) ) {
        return new WP_Error( 'missing_point', __( 'Ehhez a rendeléshez nem található Kvikk átvevőhely adat.', 'exkluziv3d-theme' ) );
    }

    $raw_courier = ! empty( $point['courier'] ) ? $point['courier'] : '';
    $courier     = strtolower( sanitize_text_field( (string) $raw_courier ) );

    $name = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
    if ( '' === $name ) {
        $name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
    }
    if ( '' === $name ) {
        $name = $order->get_formatted_billing_full_name();
    }

    $phone = $order->get_billing_phone();
    $email = $order->get_billing_email();

    if ( '' === $phone || '' === $email ) {
        return new WP_Error( 'missing_contact', __( 'A rendeléshez nem áll rendelkezésre telefonszám vagy e-mail cím.', 'exkluziv3d-theme' ) );
    }

    $delivery_point_type = isset( $point['type'] ) ? sanitize_text_field( (string) $point['type'] ) : '';
    $delivery_point_id   = isset( $point['id'] ) ? sanitize_text_field( (string) $point['id'] ) : '';

    $address  = $order->get_shipping_address_1();
    $city     = $order->get_shipping_city();
    $postcode = $order->get_shipping_postcode();
    $country  = $order->get_shipping_country();

    if ( '' === $country ) {
        $country = $order->get_billing_country();
    }

    if ( '' === $country ) {
        $country = 'HU';
    }

    $order_number = $order->get_order_number();
    $reference    = $order_number ? (string) $order_number : (string) $order_id;

    $payment_method = $order->get_payment_method();
    $cod_amount     = 0;
    if ( 'cod' === $payment_method ) {
        $cod_amount = (float) $order->get_total();
    }

    $weight_grams = 0;
    foreach ( $order->get_items() as $item ) {
        $product = $item->get_product();
        if ( ! $product ) {
            continue;
        }

        $qty = $item->get_quantity();
        $w   = (float) $product->get_weight();

        if ( $w > 0 && $qty > 0 ) {
            // WooCommerce alapértelmezésben kg-ot használunk – átváltás grammra.
            $weight_grams += (int) round( $w * 1000 * $qty );
        }
    }

    if ( $weight_grams <= 0 ) {
        $weight_grams = 1000;
    }

    $declared_value = (float) $order->get_total();

    $sender_id = defined( 'EX3D_KVIKK_SENDER_ID' ) ? (string) EX3D_KVIKK_SENDER_ID : '';

    if ( '' === $sender_id ) {
        return new WP_Error( 'missing_sender', __( 'A Kvikk senderID nincs beállítva (EX3D_KVIKK_SENDER_ID).', 'exkluziv3d-theme' ) );
    }

    $payload = array(
        'name'             => $name,
        'phone'            => $phone,
        'email'            => $email,
        'courier'          => $courier,
        'deliveryPointType'=> $delivery_point_type ?: null,
        'deliveryPointID'  => $delivery_point_id ?: null,
        'address'          => $address ?: null,
        'city'             => $city ?: null,
        'postcode'         => $postcode ?: null,
        'country'          => $country,
        'note'             => '',
        'remark'           => '',
        'referenceNumber'  => $reference,
        'orderID'          => (string) $order_id,
        'parcels'          => array(
            array(
                'weight'   => (int) $weight_grams,
                'value'    => (int) round( $declared_value ),
                'services' => array(),
            ),
        ),
        'cod'              => (int) round( $cod_amount ),
        'senderID'         => $sender_id,
    );

    // Null értékű opcionális mezők kiszűrése.
    foreach ( array( 'deliveryPointType', 'deliveryPointID', 'address', 'city', 'postcode' ) as $field ) {
        if ( null === $payload[ $field ] || '' === $payload[ $field ] ) {
            unset( $payload[ $field ] );
        }
    }

    if ( function_exists( 'ex3d_kvikk_log' ) ) {
        ex3d_kvikk_log( 'Payload built', array( 'order_id' => $order_id, 'payload' => $payload ) );
    }

    return $payload;
}

/**
 * Kvikk Create Shipment hívás végrehajtása.
 *
 * @param WC_Order $order
 * @param array    $payload
 * @return array|WP_Error
 */
function ex3d_kvikk_create_shipment( $order, $payload ) {
    if ( is_numeric( $order ) ) {
        $order = wc_get_order( $order );
    }

    if ( ! $order instanceof WC_Order ) {
        return new WP_Error( 'invalid_order', __( 'Érvénytelen rendelés.', 'exkluziv3d-theme' ) );
    }

    if ( ! function_exists( 'ex3d_kvikk_get_api_key' ) ) {
        return new WP_Error( 'missing_api_key', __( 'A Kvikk API kulcs nincs beállítva.', 'exkluziv3d-theme' ) );
    }

    $api_key = ex3d_kvikk_get_api_key();

    if ( ! $api_key ) {
        return new WP_Error( 'missing_api_key', __( 'A Kvikk API kulcs nincs beállítva.', 'exkluziv3d-theme' ) );
    }

    $response = wp_remote_post(
        'https://api.kvikk.hu/v1/shipment',
        array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'x-api-key'     => $api_key,
                'Accept'        => 'application/json',
                'Content-Type'  => 'application/json',
            ),
            'timeout' => 30,
            'body'    => wp_json_encode( $payload ),
        )
    );

    if ( is_wp_error( $response ) ) {
        if ( function_exists( 'ex3d_kvikk_log' ) ) {
            ex3d_kvikk_log( 'Create shipment HTTP error', array( 'error' => $response->get_error_message() ) );
        }
        return new WP_Error( 'http_error', __( 'A Kvikk API hívás sikertelen (HTTP hiba).', 'exkluziv3d-theme' ) );
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body        = wp_remote_retrieve_body( $response );
    $data        = json_decode( $body, true );

    if ( function_exists( 'ex3d_kvikk_log' ) ) {
        ex3d_kvikk_log( 'Create shipment response', array( 'status' => $status_code, 'body' => $data ) );
    }

    if ( ! is_array( $data ) ) {
        return new WP_Error( 'invalid_response', __( 'Érvénytelen Kvikk API válasz.', 'exkluziv3d-theme' ) );
    }

    if ( $status_code < 200 || $status_code >= 300 ) {
        $msg = isset( $data['message'] ) ? (string) $data['message'] : __( 'Ismeretlen hiba a Kvikk API válaszában.', 'exkluziv3d-theme' );
        return new WP_Error( 'api_error', $msg, $data );
    }

    $order_id = $order->get_id();

    if ( isset( $data['data'] ) && is_array( $data['data'] ) ) {
        update_post_meta( $order_id, '_kvikk_shipment_data', $data['data'] );
    } else {
        update_post_meta( $order_id, '_kvikk_shipment_data', $data );
    }

    // Rendelés megjegyzés a könnyebb követhetőségért.
    $note_parts = array();
    if ( isset( $data['code'] ) ) {
        $note_parts[] = 'code: ' . $data['code'];
    }
    if ( isset( $data['message'] ) ) {
        $note_parts[] = 'message: ' . $data['message'];
    }

    if ( ! empty( $note_parts ) ) {
        /* translators: %s: Kvikk API eredmény rövid leírása. */
        $order->add_order_note( sprintf( __( 'Kvikk címke létrehozva (%s).', 'exkluziv3d-theme' ), implode( ', ', $note_parts ) ) );
    } else {
        $order->add_order_note( __( 'Kvikk címke létrehozva.', 'exkluziv3d-theme' ) );
    }

    return $data;
}

/**
 * Admin-post handler: Kvikk címke generálás / próba nézet.
 */
add_action( 'admin_post_ex3d_kvikk_create_shipment', 'ex3d_kvikk_admin_handle_create_shipment' );

function ex3d_kvikk_admin_handle_create_shipment() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        wp_die( esc_html__( 'Nincs jogosultságod ehhez a művelethez.', 'exkluziv3d-theme' ) );
    }

    $order_id = isset( $_GET['order_id'] ) ? absint( wp_unslash( $_GET['order_id'] ) ) : 0;
    $mode     = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'preview';
    $nonce    = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

    if ( ! $order_id || ! wp_verify_nonce( $nonce, 'ex3d_kvikk_shipment_' . $order_id ) ) {
        wp_die( esc_html__( 'Érvénytelen hivatkozás.', 'exkluziv3d-theme' ) );
    }

    $order = wc_get_order( $order_id );

    if ( ! $order ) {
        wp_die( esc_html__( 'A rendelés nem található.', 'exkluziv3d-theme' ) );
    }

    $payload = ex3d_kvikk_build_shipment_payload( $order );

    if ( is_wp_error( $payload ) ) {
        wp_die( esc_html( $payload->get_error_message() ) );
    }

    if ( 'preview' === $mode ) {
        // Csak megjelenítjük, milyen body menne ki az API-ra.
        $back_url = admin_url( 'post.php?post=' . $order_id . '&action=edit' );

        echo '<div class="wrap">';
        echo '<h1>Kvikk címke – próba (dry-run)</h1>';
        echo '<p>Ez az adathalmaz menne ki a Kvikk Create Shipment API-ra ehhez a rendeléshez (#' . esc_html( $order->get_order_number() ) . '):</p>';
        echo '<pre style="background:#fff;border:1px solid #ccd0d4;padding:16px;max-width:100%;overflow:auto;">' . esc_html( wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</pre>';
        echo '<p><a href="' . esc_url( $back_url ) . '" class="button">Vissza a rendeléshez</a></p>';
        echo '</div>';
        exit;
    }

    $result = ex3d_kvikk_create_shipment( $order, $payload );

    if ( is_wp_error( $result ) ) {
        wp_die( esc_html( $result->get_error_message() ) );
    }

    wp_safe_redirect( admin_url( 'post.php?post=' . $order_id . '&action=edit' ) );
    exit;
}

/**
 * Automatikus Kvikk csomag generálás, ha a beállítás ezt engedélyezi.
 * Jelenleg: amikor a rendelés "feldolgozás alatt" státuszba kerül.
 */
add_action( 'woocommerce_order_status_processing', 'ex3d_kvikk_maybe_auto_create_shipment', 30, 1 );

function ex3d_kvikk_maybe_auto_create_shipment( $order_id ) {
    if ( ! function_exists( 'ex3d_kvikk_get_settings' ) ) {
        return;
    }

    $settings = ex3d_kvikk_get_settings();
    $mode     = isset( $settings['auto_mode'] ) ? $settings['auto_mode'] : 'manual';

    if ( 'auto_processing' !== $mode ) {
        return; // Manuális mód: nem csinálunk semmit.
    }

    $order = wc_get_order( $order_id );
    if ( ! $order ) {
        return;
    }

    // Ha már van csomagadat, ne generáljunk még egyet.
    if ( get_post_meta( $order_id, '_kvikk_shipment_data', true ) ) {
        return;
    }

    $point = get_post_meta( $order_id, '_selected_shipping_point', true );
    if ( ! is_array( $point ) || empty( $point['courier'] ) ) {
        return; // Nincs Kvikk adat ehhez a rendeléshez.
    }

    $payload = ex3d_kvikk_build_shipment_payload( $order );
    if ( is_wp_error( $payload ) ) {
        $order->add_order_note( 'Kvikk automatikus címke hiba (payload): ' . $payload->get_error_message() );
        return;
    }

    $result = ex3d_kvikk_create_shipment( $order, $payload );
    if ( is_wp_error( $result ) ) {
        $order->add_order_note( 'Kvikk automatikus címke hiba (API): ' . $result->get_error_message() );
    }
}

/**
 * Kvikk gombok a rendelés adatblokk ALATT (fő tartalom részben).
 * Így akkor is látható, ha a meta box valamiért nem jelenik meg.
 */
add_action( 'woocommerce_admin_order_data_after_order_details', 'ex3d_kvikk_render_order_buttons_in_main_panel' );

function ex3d_kvikk_render_order_buttons_in_main_panel( $order ) {
    if ( ! $order instanceof WC_Order ) {
        return;
    }

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }

    $point = get_post_meta( $order->get_id(), '_selected_shipping_point', true );
    if ( ! is_array( $point ) || empty( $point['courier'] ) ) {
        // Ha nincs Kvikk adat, ne jelenjen meg semmi, hogy ne zavarja a felületet.
        return;
    }

    $order_id = $order->get_id();

    $preview_url = wp_nonce_url(
        admin_url( 'admin-post.php?action=ex3d_kvikk_create_shipment&mode=preview&order_id=' . $order_id ),
        'ex3d_kvikk_shipment_' . $order_id
    );

    $create_url = wp_nonce_url(
        admin_url( 'admin-post.php?action=ex3d_kvikk_create_shipment&mode=create&order_id=' . $order_id ),
        'ex3d_kvikk_shipment_' . $order_id
    );

    echo '<div class="order_data_column kvikk-order-actions" style="margin-top:15px;">';
    echo '<p><strong>' . esc_html__( 'Kvikk csomagcímke', 'exkluziv3d-theme' ) . '</strong></p>';
    echo '<p>';
    echo '<a href="' . esc_url( $preview_url ) . '" class="button button-secondary" style="margin-right:6px;">' . esc_html__( 'Kvikk címke (próba)', 'exkluziv3d-theme' ) . '</a>';
    echo '<a href="' . esc_url( $create_url ) . '" class="button button-primary">' . esc_html__( 'Kvikk címke létrehozása', 'exkluziv3d-theme' ) . '</a>';
    echo '</p>';
    echo '</div>';
}

/**
 * Meta box a rendelés szerkesztő oldalon: Kvikk címke gombok.
 */
add_action( 'add_meta_boxes', 'ex3d_kvikk_add_order_metabox' );

function ex3d_kvikk_add_order_metabox() {
    add_meta_box(
        'ex3d-kvikk-labels',
        __( 'Kvikk csomagcímke', 'exkluziv3d-theme' ),
        'ex3d_kvikk_order_metabox_render',
        'shop_order',
        'side',
        'default'
    );
}

function ex3d_kvikk_order_metabox_render( $post ) {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        esc_html_e( 'Nincs jogosultságod ehhez a művelethez.', 'exkluziv3d-theme' );
        return;
    }

    $order = wc_get_order( $post->ID );
    if ( ! $order ) {
        esc_html_e( 'A rendelés nem található.', 'exkluziv3d-theme' );
        return;
    }

    $point = get_post_meta( $order->get_id(), '_selected_shipping_point', true );
    if ( ! is_array( $point ) || empty( $point['courier'] ) ) {
        esc_html_e( 'Ehhez a rendeléshez nincs Kvikk átvevőhely adat elmentve.', 'exkluziv3d-theme' );
        return;
    }

    $order_id = $order->get_id();

    $preview_url = wp_nonce_url(
        admin_url( 'admin-post.php?action=ex3d_kvikk_create_shipment&mode=preview&order_id=' . $order_id ),
        'ex3d_kvikk_shipment_' . $order_id
    );

    $create_url = wp_nonce_url(
        admin_url( 'admin-post.php?action=ex3d_kvikk_create_shipment&mode=create&order_id=' . $order_id ),
        'ex3d_kvikk_shipment_' . $order_id
    );

    echo '<p>';
    esc_html_e( 'Válaszd ki, mit szeretnél tenni a Kvikk csomaggal ehhez a rendeléshez.', 'exkluziv3d-theme' );
    echo '</p>';

    echo '<p><a href="' . esc_url( $preview_url ) . '" class="button button-secondary" style="margin-right:4px;">' . esc_html__( 'Kvikk címke (próba)', 'exkluziv3d-theme' ) . '</a></p>';
    echo '<p><a href="' . esc_url( $create_url ) . '" class="button button-primary">' . esc_html__( 'Kvikk címke létrehozása', 'exkluziv3d-theme' ) . '</a></p>';
}
