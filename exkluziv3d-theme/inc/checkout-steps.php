<?php
/**
 * Multi-Step Checkout Logic (Hook alapú)
 */

defined( 'ABSPATH' ) || exit;

add_action( 'woocommerce_before_checkout_form', 'exkluziv3d_checkout_header_and_progress', 5 );

function exkluziv3d_checkout_header_and_progress() {
    if ( is_wc_endpoint_url( 'order-received' ) ) return; 
    ?>
    <div class="container py-4">
        
        <h1 class="mb-5 text-center fw-bold"><?php esc_html_e( 'Pénztár', 'woocommerce' ); ?></h1>
        
        <div class="checkout-progress-bar mb-5 position-relative">
            <div class="progress-line-bg"></div>
            
            <div class="step active" data-step="1">
                <div class="step-icon bg-white"><i class="bi bi-person"></i></div>
                <div class="step-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Itt adod meg a számlázási és szállítási adataidat.">Adatok</div>
            </div>
            <div class="step" data-step="2">
                <div class="step-icon bg-white"><i class="bi bi-truck"></i></div>
                <div class="step-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Itt választhatod ki a szállítási módot.">Szállítás</div>
            </div>
            <div class="step" data-step="3">
                <div class="step-icon bg-white"><i class="bi bi-credit-card"></i></div>
                <div class="step-label" data-bs-toggle="tooltip" data-bs-placement="top" title="Itt választod ki a fizetési módot és ellenőrzöd a rendelésed.">Fizetés</div>
            </div>
        </div>
    </div>
    <?php
}


add_action( 'woocommerce_checkout_before_customer_details', 'exkluziv3d_checkout_step_1_start' );
function exkluziv3d_checkout_step_1_start() {
    echo '<div class="checkout-step active" id="step-1">';
    echo '<h3 class="mb-4 fw-bold">Számlázási és Szállítási Adatok</h3>';
}

add_action( 'woocommerce_checkout_after_customer_details', 'exkluziv3d_checkout_step_1_end' );
function exkluziv3d_checkout_step_1_end() {
    echo '<div class="text-end mt-4">';
    echo '<button type="button" class="btn btn-primary btn-lg px-5 next-step" data-next="2">Tovább a Szállításhoz <i class="bi bi-arrow-right"></i></button>';
    echo '</div>';
    echo '</div>';
}

add_action( 'woocommerce_checkout_after_customer_details', 'exkluziv3d_add_step_containers', 10 );
function exkluziv3d_add_step_containers() {

    echo '<div class="checkout-step d-none" id="step-2">';
    echo '<h3 class="mb-4 fw-bold">Szállítási Mód</h3>';
    echo '<div id="shipping-method-wrapper" class="bg-white p-4 rounded shadow-sm mb-4"></div>'; 
    
    echo '<div class="d-flex justify-content-between mt-4">';
    echo '<button type="button" class="btn btn-outline-secondary prev-step" data-prev="1"><i class="bi bi-arrow-left"></i> Vissza</button>';
    echo '<button type="button" class="btn btn-primary next-step px-5" data-next="3">Tovább a Fizetéshez <i class="bi bi-arrow-right"></i></button>';
    echo '</div>';
    echo '</div>';

    echo '<div class="checkout-step d-none" id="step-3">';
    echo '<h3 class="mb-4 fw-bold">Fizetés és Összegzés</h3>';
    echo '<div id="payment-wrapper" class="bg-white p-4 rounded shadow-sm"></div>'; 
    
    echo '<div class="mt-4">';
    echo '<button type="button" class="btn btn-outline-secondary prev-step" data-prev="2"><i class="bi bi-arrow-left"></i> Vissza az adatokhoz</button>';
    echo '</div>';
    echo '</div>';
}

add_filter( 'woocommerce_checkout_fields', 'exkluziv3d_bootstrap_checkout_fields_hook' );

function exkluziv3d_bootstrap_checkout_fields_hook( $fields ) {
    foreach ( $fields as $fieldset_key => $fieldset ) {
        foreach ( $fieldset as $field_key => $field ) {
            
            if ( ! isset( $fields[ $fieldset_key ][ $field_key ]['input_class'] ) ) {
                $fields[ $fieldset_key ][ $field_key ]['input_class'] = array();
            }
            $fields[ $fieldset_key ][ $field_key ]['input_class'][] = 'form-control form-control-lg';

            if ( ! isset( $fields[ $fieldset_key ][ $field_key ]['label_class'] ) ) {
                $fields[ $fieldset_key ][ $field_key ]['label_class'] = array();
            }
            $fields[ $fieldset_key ][ $field_key ]['label_class'][] = 'form-label fw-bold';

            $fields[ $fieldset_key ][ $field_key ]['class'][] = 'form-group mb-4';
        }
    }
    return $fields;
}