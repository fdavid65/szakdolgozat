<?php
/**
 * Pénztár Átvevőhely Választó
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function exkluziv3d_sanitize_shipping_point_value( $value ) {
    if ( is_array( $value ) ) {
        $sanitized = [];

        foreach ( $value as $key => $item ) {
            $clean_key = is_string( $key ) ? sanitize_key( $key ) : absint( $key );
            if ( '' === (string) $clean_key ) {
                continue;
            }

            $sanitized[ $clean_key ] = exkluziv3d_sanitize_shipping_point_value( $item );
        }

        return $sanitized;
    }

    if ( is_bool( $value ) ) {
        return $value;
    }

    if ( is_numeric( $value ) ) {
        return (string) $value;
    }

    return sanitize_text_field( (string) $value );
}

function exkluziv3d_sanitize_shipping_point_payload( $point_data ) {
    if ( ! is_array( $point_data ) ) {
        return [];
    }

    $sanitized = exkluziv3d_sanitize_shipping_point_value( $point_data );

    if ( empty( $sanitized['id'] ) || empty( $sanitized['courier'] ) ) {
        return [];
    }

    return $sanitized;
}

add_action( 'woocommerce_checkout_before_order_review', 'exkluziv3d_checkout_point_selector' );

function exkluziv3d_checkout_point_selector() {
    // Csak ha a pénztárnál vagyunk
    if ( ! is_checkout() || is_wc_endpoint_url( 'order-received' ) ) return;

    $user_id = get_current_user_id();
    $saved_points = get_user_meta($user_id, '_saved_shipping_points', true) ?: [];
    if ( ! is_array( $saved_points ) ) {
        $saved_points = [];
    }
    ?>
    <div id="checkout-shipping-point-wrapper" class="p-4 bg-light rounded-4 mb-4 border shadow-sm">
        <h5 class="fw-bold mb-3"><i class="bi bi-geo-alt-fill text-primary"></i> Átvevőhely kiválasztása</h5>
        
        <div class="mb-3">
            <select id="saved-points-dropdown" class="form-select form-select-lg rounded-3">
                <option value=""><?php _e('-- Válassz átvevőhelyet --', 'exkluziv3d-theme'); ?></option>
                
                <?php if ( !empty($saved_points) ) : ?>
                    <optgroup label="Mentett helyeid">
                        <?php foreach ($saved_points as $uid => $data) : ?>
                            <?php $data = exkluziv3d_sanitize_shipping_point_payload( $data ); ?>
                            <?php if ( empty( $data ) ) { continue; } ?>
                            <option value="saved" data-point="<?php echo esc_attr( wp_json_encode( $data ) ); ?>">
                                <?php echo esc_html( strtoupper( (string) $data['courier'] ) . ': ' . ( $data['name'] ?? '' ) . ' (' . ( $data['city'] ?? '' ) . ')' ); ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endif; ?>
                
                <option value="new_map"><?php _e('Új átvevőhely választása térképen...', 'exkluziv3d-theme'); ?></option>
            </select>
        </div>

        <div id="selected-point-display" class="d-none alert alert-white border bg-white rounded-3 mb-3">
            <div class="d-flex align-items-center">
                <div class="flex-grow-1">
                    <strong id="display-point-name" class="d-block text-dark"></strong>
                    <small id="display-point-address" class="text-muted"></small>
                </div>
                <div id="display-point-carrier" class="badge bg-primary"></div>
            </div>
        </div>

        <?php if ( is_user_logged_in() ) : ?>
        <div id="save-point-option" class="form-check d-none">
            <input class="form-check-input" type="checkbox" name="save_point_to_account" id="save_point_to_account" value="1">
            <label class="form-check-label small text-muted" for="save_point_to_account">
                Mentés a kedvenc átvevőhelyeim közé
            </label>
        </div>
        <?php endif; ?>

        <input type="hidden" name="kvikk_point_id" id="kvikk-point-id">
        <input type="hidden" name="kvikk_point_data" id="kvikk-point-data">
    </div>
    <?php
}

add_action( 'woocommerce_checkout_update_order_meta', 'exkluziv3d_save_shipping_point_to_order' );
function exkluziv3d_save_shipping_point_to_order( $order_id ) {
    if ( ! empty( $_POST['kvikk_point_data'] ) ) {
        $point_data = json_decode( wp_unslash( (string) $_POST['kvikk_point_data'] ), true );
        $point_data = exkluziv3d_sanitize_shipping_point_payload( $point_data );
        if ( empty( $point_data ) ) {
            return;
        }

        update_post_meta( $order_id, '_selected_shipping_point', $point_data );
        
        if ( ! empty( $_POST['save_point_to_account'] ) && is_user_logged_in() ) {
            $user_id = get_current_user_id();
            $saved = get_user_meta($user_id, '_saved_shipping_points', true) ?: [];
            if ( ! is_array( $saved ) ) {
                $saved = [];
            }
            $uid = sanitize_title($point_data['courier'] . '-' . $point_data['id']);
            $saved[$uid] = $point_data;
            update_user_meta($user_id, '_saved_shipping_points', $saved);
        }
    }
}

add_action( 'woocommerce_checkout_update_order_meta', 'exkluziv3d_final_save_point' );
function exkluziv3d_final_save_point( $order_id ) {
    if ( ! empty( $_POST['selected_kvikk_point'] ) ) {
        $point = json_decode( wp_unslash( (string) $_POST['selected_kvikk_point'] ), true );
        $point = exkluziv3d_sanitize_shipping_point_payload( $point );
        if ( empty( $point ) ) {
            return;
        }

        update_post_meta( $order_id, '_selected_shipping_point', $point );

        if ( ! empty( $_POST['save_point_to_account'] ) && is_user_logged_in() ) {
            $user_id = get_current_user_id();
            $saved = get_user_meta($user_id, '_saved_shipping_points', true) ?: [];
            if ( ! is_array( $saved ) ) {
                $saved = [];
            }
            $uid = sanitize_title($point['courier'] . '-' . $point['id']);
            $saved[$uid] = $point;
            update_user_meta($user_id, '_saved_shipping_points', $saved);
        }
    }
}