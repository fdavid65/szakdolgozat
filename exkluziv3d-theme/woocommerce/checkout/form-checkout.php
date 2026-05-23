<?php
/**
 * Modern Multi-Step Checkout - Exkluziv3D (VÉGLEGES)
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="container py-5">

<!-- Címsor -->
    <div class="text-center mb-5" data-aos="fade-down">
        <h1 class="display-4 fw-bold mb-2">Pénztár</h1>
        <p class="text-muted">Már csak néhány lépés a rendelésed véglegesítéséig.</p>
    </div>
    <!-- Progress Bar -->
    <div class="checkout-steps-nav mb-5 d-flex justify-content-between position-relative" data-aos="fade-up" data-aos-delay="80" data-aos-duration="500">
        <div class="step-item active" data-step="1" role="button" tabindex="0" aria-label="Ugrás az 1. lépésre" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Itt választod ki az átvevőhelyet.">
            <div class="step-number">1</div>
            <div class="step-label">Átvevőhely</div>
        </div>
        <div class="step-item" data-step="2" role="button" tabindex="0" aria-label="Ugrás a 2. lépésre" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Itt adod meg a számlázási adataidat.">
            <div class="step-number">2</div>
            <div class="step-label">Számlázás</div>
        </div>
        <div class="step-item" data-step="3" role="button" tabindex="0" aria-label="Ugrás a 3. lépésre" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Itt ellenőrzöd a rendelést és kiválasztod a fizetési módot.">
            <div class="step-number">3</div>
            <div class="step-label">Fizetés</div>
        </div>
        <div class="progress-bar-bg"></div>
    </div>

    <form name="checkout" method="post" class="checkout woocommerce-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data">

        <!-- STEP 1: ÁTVEVŐHELY -->
        <div class="checkout-step-panel active" id="step-1">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white" data-aos="fade-up" data-aos-delay="180" data-aos-duration="600">
                <h2 class="fw-bold h4 mb-4"><i class="bi bi-geo-alt text-primary me-2"></i> Hol szeretnéd átvenni?</h2>
                
                <div id="shipping-point-selector-area">
                    <?php
                    $user_id = get_current_user_id();
                    $saved_points = get_user_meta($user_id, '_saved_shipping_points', true) ?: [];
                    $is_logged_in = is_user_logged_in();
                    $has_saved_points = $is_logged_in && ! empty( $saved_points );
                    ?>
                    
                    <?php if ( $has_saved_points ) : ?>
                        <div class="mb-4">
                            <label class="form-label fw-bold small text-muted text-uppercase">Válassz a mentett helyeid közül:</label>
                            <select id="checkout-saved-points" class="form-select form-select-lg rounded-3 mb-3 shadow-none ex3d-select2">
                                <option value=""><?php _e('-- Válassz átvevőhelyet --', 'exkluziv3d-theme'); ?></option>
                                <?php foreach ($saved_points as $uid => $data) : ?>
                                    <?php
                                    $courier = isset($data['courier']) ? strtolower((string) $data['courier']) : '';
                                    if ( ! in_array($courier, array('foxpost', 'mpl'), true) ) {
                                        continue;
                                    }

                                    // Egységes azonosító hozzáadása a JS-nek (mentett pont UID)
                                    if ( is_array( $data ) ) {
                                        $data['uid'] = $uid;
                                    }
                                    ?>
                                    <option value="saved_<?php echo esc_attr($uid); ?>" data-point='<?php echo esc_attr(wp_json_encode($data)); ?>'>
                                        <?php echo esc_html(strtoupper($courier) . ': ' . ($data['name'] ?? '') . ' (' . ($data['city'] ?? '') . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                                <option value="new_map">+ Új átvevőhely kiválasztása térképen...</option>
                            </select>
                        </div>
                    <?php else : ?>
                        <div class="mb-4">
                            <p class="form-label fw-bold small text-muted text-uppercase mb-2">Válassz átvevőhelyet a térképen:</p>
                            <button type="button" id="open-kvikk-map-btn" class="btn btn-outline-primary btn-lg rounded-pill">
                                Átvevőhely választása térképen
                            </button>
                        </div>
                    <?php endif; ?>

                    <!-- Kijelölt pont info kártya -->
                    <div id="active-point-display" class="d-none p-4 border rounded-4 bg-light mb-4 shadow-sm">
                        <div class="row align-items-center">
                            <div class="col-sm-7">
                                <strong id="p-name" class="d-block text-dark h5 mb-1"></strong>
                                <small id="p-address" class="text-muted d-block"></small>
                                <span id="p-carrier" class="badge bg-primary mt-2"></span>
                            </div>
                            <div class="col-sm-5 text-sm-end mt-3 mt-sm-0 border-sm-start">
                                <div class="text-muted small">Alap szállítási díj:</div>
                                <div id="p-price" class="fw-bold text-primary fs-4"></div>
                                <?php
                                // Utánvét díj szövege a Kvikk beállításokból – ha 0, ne írjunk semmit.
                                $ex3d_kvikk_cod_fee_text = '';
                                if ( function_exists( 'ex3d_kvikk_get_settings' ) ) {
                                    $ex3d_kvikk_settings = ex3d_kvikk_get_settings();
                                    $cod_fee             = isset( $ex3d_kvikk_settings['cod_fee'] ) ? (float) $ex3d_kvikk_settings['cod_fee'] : 500;
                                    if ( $cod_fee > 0 ) {
                                        $ex3d_kvikk_cod_fee_text = sprintf( '+%s Ft utánvét esetén', number_format_i18n( $cod_fee, 0 ) );
                                    }
                                } else {
                                    $ex3d_kvikk_cod_fee_text = '+500 Ft utánvét esetén';
                                }

                                if ( $ex3d_kvikk_cod_fee_text ) :
                                    ?>
                                    <small class="text-muted d-block" style="font-size: 11px;"><?php echo esc_html( $ex3d_kvikk_cod_fee_text ); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="mt-3 d-flex flex-wrap gap-2 align-items-center">
                            <button type="button" id="change-point-btn" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                <i class="bi bi-pencil me-1"></i> Módosítás
                            </button>
                            <button type="button" id="clear-point-btn" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                <i class="bi bi-x-circle me-1"></i> Törlés
                            </button>
                        </div>
                    </div>

                    <?php if ( is_user_logged_in() ) : ?>
                    <div id="save-point-wrap" class="mb-4 d-none">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="save_point_to_account" id="save_point_to_account" value="1">
                            <label class="form-check-label small text-muted" for="save_point_to_account">Mentsd el ezt a helyet a kedvenceim közé</label>
                        </div>
                    </div>
                    <?php endif; ?>

                    <input type="hidden" name="selected_kvikk_point" id="selected-kvikk-point">
                </div>

                <div id="shipping-point-error" class="alert alert-warning d-none mt-3 rounded-3 d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <span>Kérlek, válassz egy átvevőhelyet a folytatáshoz!</span>
                </div>

                <div class="text-center text-md-end mt-4 step1-actions">
                    <button type="button" class="btn btn-primary btn-lg px-5 rounded-pill fw-bold next-step" data-next="2" disabled aria-disabled="true">
                        Tovább az adatokhoz <i class="bi bi-arrow-right ms-2"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- STEP 2: SZÁMLÁZÁS -->
        <div class="checkout-step-panel d-none step-locked" id="step-2">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <h2 class="fw-bold h4 mb-4"><i class="bi bi-receipt text-primary me-2"></i> Számlázási adatok</h2>

                <?php do_action( 'woocommerce_checkout_billing' ); ?>

                <div id="billing-step-error" class="alert alert-warning d-none mt-3 rounded-3 d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <span>Kérlek, tölts ki minden kötelező számlázási mezőt a folytatáshoz!</span>
                </div>
                
                <div class="d-flex flex-column-reverse flex-md-row justify-content-between gap-3 gap-md-0 mt-5 pt-4 border-top">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4 prev-step" data-prev="1">Vissza</button>
                    <button type="button" class="btn btn-primary btn-lg rounded-pill fw-bold next-step" data-next="3" disabled aria-disabled="true">Tovább a fizetéshez <i class="bi bi-arrow-right ms-2"></i></button>
                </div>
            </div>
        </div>

        <!-- STEP 3: ÖSSZESÍTÉS ÉS FIZETÉS -->
        <div class="checkout-step-panel d-none step-locked" id="step-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">

                <!-- Rendelés összegzés -->
                <section class="mb-5">
                    <h2 class="fw-bold h4 mb-4"><i class="bi bi-clipboard-check text-primary me-2"></i> Rendelés ellenőrzése</h2>
                    <div id="order_review" class="woocommerce-checkout-review-order">
                        <?php woocommerce_order_review(); ?>
                    </div>
                </section>

                <!-- Fizetési mód választás -->
                <section class="pt-4">
                    <h2 class="fw-bold h4 mb-4"><i class="bi bi-credit-card-2-front text-primary me-2"></i> Fizetési mód választása</h2>
                    <div class="ex3d-checkout-payment-wrap">
                        <?php woocommerce_checkout_payment(); ?>
                    </div>
                </section>

                <!-- Vissza gomb -->
                <div class="text-center mt-4 pt-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4 prev-step" data-prev="2"><i class="bi bi-arrow-left me-1"></i> Vissza a számlázáshoz</button>
                </div>
            </div>
        </div>
    </form>

</div>