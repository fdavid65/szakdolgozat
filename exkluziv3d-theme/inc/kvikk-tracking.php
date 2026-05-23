<?php
defined( 'ABSPATH' ) || exit;

/**
 * Egységes Kvikk API kulcs lekérése a beállításokból.
 * Ha nincs beállítva, visszaesik a korábbi hardcoded kulcsra (hogy ne törjön el semmi).
 */
function ex3d_kvikk_get_api_key() {
    if ( function_exists( 'ex3d_kvikk_get_settings' ) ) {
        $settings = ex3d_kvikk_get_settings();
        if ( ! empty( $settings['api_key'] ) ) {
            return (string) $settings['api_key'];
        }
    }

	// Nincs hardcode-olt kulcs a sablonban; ha nincs beállítva, térjünk vissza üresen.
	return '';
}

/**
 * Egyszerű Kvikk logoló WooCommerce loggerbe.
 */
function ex3d_kvikk_log( $message, $context = array() ) {
    if ( ! function_exists( 'wc_get_logger' ) ) {
        return;
    }

    $logger  = wc_get_logger();
    $payload = array(
        'message' => $message,
        'context' => $context,
    );

    $line = wp_json_encode( $payload );
    $logger->debug( $line, array( 'source' => 'ex3d-kvikk' ) );

    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        error_log( '[ex3d-kvikk] ' . $line );
    }
}

function ex3d_foxpost_fetch_tracking( $tracking_id ) {

    $api_key = ex3d_kvikk_get_api_key();

    $response = wp_remote_get(
        'https://api.kvikk.hu/v1/shipment/' . urlencode( $tracking_id ),
        [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'x-api-key'     => $api_key,
                'Accept'        => 'application/json',
            ],
            'timeout' => 20,
        ]
    );

    if ( is_wp_error( $response ) ) {
        return [
            'data'  => null,
            'error' => 'API kapcsolat sikertelen.',
        ];
    }

    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );

    if ( empty( $data ) ) {
        return [
            'data'  => null,
            'error' => 'Érvénytelen API válasz.',
        ];
    }

    if ( isset( $data['error'] ) ) {
        return [
            'data'  => null,
            'error' => $data['error'],
        ];
    }

    if ( empty( $data['events'] ) || ! is_array( $data['events'] ) ) {
        return [
            'data'  => null,
            'error' => 'Nem található esemény a csomaghoz.',
        ];
    }

    $traces = [];

    foreach ( $data['events'] as $event ) {

        $traces[] = [
            'status'     => $event['status'] ?? '',
            'longName'   => $event['description'] ?? '',
            'statusDate' => $event['eventDate'] ?? '',
        ];
    }

    return [
        'data'  => [
            'parcelType' => 'NORMAL',
            'traces'     => $traces,
        ],
        'error' => '',
    ];
}
