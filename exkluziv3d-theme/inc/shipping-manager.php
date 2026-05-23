<?php
/**
 * Kvikk Univerzális Átvevőhely Kezelő
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// 1. Új endpoint
add_action( 'init', function() {
    add_rewrite_endpoint( 'atvevohelyek', EP_PAGES );
});

// 2. Menüpont hozzáadása
add_filter( 'woocommerce_account_menu_items', function( $items ) {
    unset( $items['csomagautomatak'] );
    
    $logout = $items['customer-logout'];
    unset( $items['customer-logout'] );
    
    $items['atvevohelyek'] = 'Átvevőhelyek';
    
    $items['customer-logout'] = $logout;
    return $items;
}, 999 );

// 3. AJAX: Átvevőhely mentése
add_action('wp_ajax_save_kvikk_point', 'exkluziv3d_save_kvikk_point_handler');
function exkluziv3d_save_kvikk_point_handler() {
    check_ajax_referer('kvikk_map_nonce', 'security');
    if (!is_user_logged_in()) wp_send_json_error();

    $user_id = get_current_user_id();
    $point   = isset( $_POST['point'] ) && is_array( $_POST['point'] ) ? wc_clean( wp_unslash( $_POST['point'] ) ) : array();

    if ( empty( $point['id'] ) || empty( $point['courier'] ) ) {
        wp_send_json_error();
    }

    $saved = get_user_meta($user_id, '_saved_shipping_points', true) ?: [];

    // Azonosító készítése
    $uid = sanitize_title($point['courier'] . '-' . $point['id']);
    
    $saved[$uid] = [
        'id'      => sanitize_text_field($point['id']),
        'name'    => sanitize_text_field($point['name']),
        'address' => sanitize_text_field($point['addr']),
        'city'    => sanitize_text_field($point['city']),
        'zip'     => sanitize_text_field($point['zip']),
        'courier' => sanitize_text_field($point['courier']),
        'type'    => sanitize_text_field($point['type']),
    ];

    update_user_meta($user_id, '_saved_shipping_points', $saved);
    wp_send_json_success();
}

// 4. AJAX: Törlés
add_action('wp_ajax_delete_kvikk_point', 'exkluziv3d_delete_kvikk_point_handler');
function exkluziv3d_delete_kvikk_point_handler() {
    check_ajax_referer('kvikk_map_nonce', 'security');
    if ( ! is_user_logged_in() ) {
        wp_send_json_error();
    }
    $user_id = get_current_user_id();
    $uid = sanitize_text_field( wp_unslash( $_POST['uid'] ?? '' ) );
    $saved = get_user_meta($user_id, '_saved_shipping_points', true) ?: [];
    
    if (isset($saved[$uid])) {
        unset($saved[$uid]);
        update_user_meta($user_id, '_saved_shipping_points', $saved);
        wp_send_json_success();
    }
    wp_send_json_error();
}

// 5. Megjelenítés a Fiókom oldalon
add_action( 'woocommerce_account_atvevohelyek_endpoint', 'exkluziv3d_render_atvevohelyek' );
function exkluziv3d_render_atvevohelyek() {
    $user_id = get_current_user_id();
    $saved_points = get_user_meta($user_id, '_saved_shipping_points', true) ?: [];
    ?>
    <div class="kvikk-manager">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">Mentett átvevőhelyek</h3>
            <button class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="openKvikkMap()">
                <i class="bi bi-map-fill me-2"></i> Új kiválasztása
            </button>
        </div>

        <div class="row g-3" id="saved-points-list">
            <?php if (!empty($saved_points)) : foreach ($saved_points as $uid => $data) : ?>
                <div class="col-md-6" id="point-<?php echo esc_attr( $uid ); ?>">
                    <div class="card border-0 shadow-sm rounded-4 p-3 bg-white border h-100 position-relative">
                        <div class="d-flex align-items-center gap-3">
                            <div class="carrier-logo bg-light rounded-3 p-2 text-center" style="width: 50px;">
                                <span class="small fw-bold text-uppercase" style="font-size: 10px;"><?php echo esc_html( $data['courier'] ); ?></span>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-0 text-dark"><?php echo esc_html($data['name']); ?></h6>
                                <small class="text-muted"><?php echo esc_html($data['zip'] . ' ' . $data['city'] . ', ' . $data['address']); ?></small>
                            </div>
                            <button class="btn btn-link text-danger delete-point-btn p-0" data-uid="<?php echo esc_attr( $uid ); ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; else : ?>
                <div class="col-12"><p class="text-muted italic">Még nem mentettél el átvevőhelyet.</p></div>
            <?php endif; ?>
        </div>
    </div>
    <!-- Átvevőhely törlés megerősítő modal -->
    <div class="modal fade ex3d-kvikk-delete-modal" id="kvikkDeleteModal" tabindex="-1" aria-labelledby="kvikkDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="kvikkDeleteModalLabel"><?php esc_html_e( 'Biztosan törlöd ezt az átvevőhelyet?', 'exkluziv3d-theme' ); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'exkluziv3d-theme' ); ?>"></button>
                </div>
                <div class="modal-body">
                    <?php esc_html_e( 'A törlés után ezt az átvevőhelyet újra fel kell venned, ha később használni szeretnéd.', 'exkluziv3d-theme' ); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Mégse', 'exkluziv3d-theme' ); ?></button>
                    <button type="button" class="btn btn-danger" id="kvikkDeleteConfirmBtn"><?php esc_html_e( 'Törlés', 'exkluziv3d-theme' ); ?></button>
                </div>
            </div>
        </div>
    </div>
    <?php
}