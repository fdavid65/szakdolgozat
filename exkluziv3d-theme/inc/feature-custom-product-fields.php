<?php
/**
 * Exkluzív3D Dinamikus Termék Mezők
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function ex3d_customizable_cta_defaults() {
    return array(
        'title'       => 'Készítsd el a sajátodat.',
        'description' => 'Tölts fel több fotót, ami alapján ki tudjuk generálni a személyre szabott változatot.',
        'button'      => 'Elkészítem a sajátomat!',
    );
}

/**
 * Helper: jelzi, hogy a termekhez van-e egyedi mező vagy egyedi képfeltöltés.
 * Ezt használjuk a listanézetek gombjainak testreszabásához.
 */
function ex3d_product_has_customization( $product ) {
    if ( is_numeric( $product ) ) {
        $product = wc_get_product( $product );
    }

    if ( ! $product instanceof WC_Product ) {
        return false;
    }

    $product_id = $product->get_id();

    $fields      = get_post_meta( $product_id, '_ex3d_custom_fields', true );
    $has_fields  = is_array( $fields ) && ! empty( $fields );
    $has_upload  = 'yes' === get_post_meta( $product_id, '_enable_custom_upload', true );

    return (bool) ( $has_fields || $has_upload );
}

/**
 * 1. Admin felület
 */
add_filter('woocommerce_product_data_tabs', function($tabs) {
    $tabs['ex3d_fields'] = array(
        'label'    => __('Egyedi Mezők', 'exkluziv3d-theme'),
        'target'   => 'ex3d_fields_panel',
        'class'    => array('show_if_simple', 'show_if_variable'),
    );
    return $tabs;
});

/**
 * 2. Admin Panel tartalom
 */
add_action('woocommerce_product_data_panels', function() {
    global $post;
    $custom_fields = get_post_meta($post->ID, '_ex3d_custom_fields', true) ?: [];
    $cta_defaults = ex3d_customizable_cta_defaults();

    $cta_enabled = get_post_meta( $post->ID, '_ex3d_has_customizable_variant', true );
    $cta_enabled = ( 'yes' === $cta_enabled );

    $cta_target_product_id = absint( get_post_meta( $post->ID, '_ex3d_customizable_variant_product_id', true ) );
    $cta_target_product = $cta_target_product_id ? wc_get_product( $cta_target_product_id ) : false;

    $cta_title = get_post_meta( $post->ID, '_ex3d_customizable_cta_title', true );
    $cta_description = get_post_meta( $post->ID, '_ex3d_customizable_cta_description', true );
    $cta_button = get_post_meta( $post->ID, '_ex3d_customizable_cta_button', true );

    ?>
    <div id="ex3d_fields_panel" class="panel woocommerce_options_panel">
        <?php wp_nonce_field( 'ex3d_custom_fields_meta', 'ex3d_custom_fields_meta_nonce' ); ?>
        <style>
            .ex3d-field-header { display: flex; gap: 10px; padding: 10px; background: #eee; font-weight: bold; border-radius: 4px 4px 0 0; }
            .ex3d-field-row { display: flex; gap: 10px; padding: 10px; background: #fff; border: 1px solid #ddd; border-top: 0; align-items: center; }
            .ex3d-field-row:nth-child(even) { background: #fcfcfc; }
            .ex3d-col-type { flex: 1; }
            .ex3d-col-label { flex: 2; }
            .ex3d-col-placeholder { flex: 2; }
            .ex3d-col-req { flex: 0.5; text-align: center; }
            .ex3d-col-action { flex: 0.3; text-align: right; }
            .ex3d-field-row input, .ex3d-field-row select { width: 100% !important; margin: 0 !important; }
            .ex3d-field-row input[type="checkbox"] { width: auto !important; }
            .ex3d-cta-settings-box { border: 1px solid #e5e5e5; border-radius: 6px; padding: 14px; margin-bottom: 18px; background: #fff; }
            .ex3d-cta-settings-box h4 { margin: 0 0 6px 0; }
            .ex3d-cta-fields { margin-top: 12px; }
            .ex3d-cta-fields p.form-field { margin: 0 0 12px 0 !important; }
        </style>

        <div class="options_group p-4">
            <div class="ex3d-cta-settings-box">
                <h4 style="margin-bottom: 5px;">Szemelyre szabhato valtozat CTA</h4>
                <p class="description" style="margin-bottom: 12px;">Beallithatod, hogy ennel a termeknel jelenjen-e meg atvezeto gomb a szemelyre szabhato valtozatra.</p>

                <p class="form-field" style="margin-bottom: 12px;">
                    <label>
                        <input type="checkbox" id="ex3d_has_customizable_variant" name="ex3d_has_customizable_variant" value="yes" <?php checked( $cta_enabled ); ?>>
                        Van szemelyre szabhato valtozat
                    </label>
                </p>

                <div id="ex3d-cta-fields" class="ex3d-cta-fields" style="display: <?php echo $cta_enabled ? 'block' : 'none'; ?>;">
                    <p class="form-field">
                        <label for="ex3d_customizable_variant_product_id">Kapcsolt WooCommerce termek</label>
                        <select
                            id="ex3d_customizable_variant_product_id"
                            name="ex3d_customizable_variant_product_id"
                            class="wc-product-search"
                            style="width: 100%;"
                            data-placeholder="Valassz termeket"
                            data-action="woocommerce_json_search_products_and_variations"
                            data-allow_clear="true"
                            data-exclude="<?php echo esc_attr( $post->ID ); ?>"
                        >
                            <?php if ( $cta_target_product ) : ?>
                                <option value="<?php echo esc_attr( $cta_target_product->get_id() ); ?>" selected="selected">
                                    <?php echo esc_html( $cta_target_product->get_formatted_name() ); ?>
                                </option>
                            <?php endif; ?>
                        </select>
                    </p>

                    <p class="form-field">
                        <label for="ex3d_customizable_cta_title">CTA cim (opcionalis)</label>
                        <input type="text" id="ex3d_customizable_cta_title" name="ex3d_customizable_cta_title" value="<?php echo esc_attr( $cta_title ); ?>" placeholder="<?php echo esc_attr( $cta_defaults['title'] ); ?>">
                    </p>

                    <p class="form-field">
                        <label for="ex3d_customizable_cta_description">CTA leiras (opcionalis)</label>
                        <textarea id="ex3d_customizable_cta_description" name="ex3d_customizable_cta_description" rows="3" style="width: 100%;" placeholder="<?php echo esc_attr( $cta_defaults['description'] ); ?>"><?php echo esc_textarea( $cta_description ); ?></textarea>
                    </p>

                    <p class="form-field" style="margin-bottom: 0 !important;">
                        <label for="ex3d_customizable_cta_button">CTA gomb szoveg (opcionalis)</label>
                        <input type="text" id="ex3d_customizable_cta_button" name="ex3d_customizable_cta_button" value="<?php echo esc_attr( $cta_button ); ?>" placeholder="<?php echo esc_attr( $cta_defaults['button'] ); ?>">
                    </p>
                </div>
            </div>

            <h4 style="margin-bottom: 5px;">Dinamikus termék mezők</h4>
            <p class="description" style="margin-bottom: 20px;">Itt adhatsz hozzá extra mezőket, amiket a vásárlónak ki kell töltenie a kosárba tétel előtt.</p>
            
            <div class="ex3d-fields-table shadow-sm">
                <!-- Fejléc -->
                <div class="ex3d-field-header">
                    <div class="ex3d-col-type">Típus</div>
                    <div class="ex3d-col-label">Címke (Label)</div>
                    <div class="ex3d-col-placeholder">Példa (Placeholder)</div>
                    <div class="ex3d-col-req">Kötelező?</div>
                    <div class="ex3d-col-action"></div>
                </div>

                <div id="ex3d-fields-container">
                    <?php if (!empty($custom_fields)) : foreach ($custom_fields as $index => $field) : ?>
                        <div class="ex3d-field-row">
                            <div class="ex3d-col-type">
                                <select name="ex3d_fields[<?php echo $index; ?>][type]">
                                    <option value="text" <?php selected($field['type'], 'text'); ?>>Szöveg</option>
                                    <option value="number" <?php selected($field['type'], 'number'); ?>>Szám</option>
                                    <option value="date" <?php selected($field['type'], 'date'); ?>>Dátum</option>
                                    <option value="textarea" <?php selected($field['type'], 'textarea'); ?>>Hosszú szöveg</option>
                                </select>
                            </div>
                            <div class="ex3d-col-label">
                                <input type="text" name="ex3d_fields[<?php echo $index; ?>][label]" value="<?php echo esc_attr($field['label']); ?>">
                            </div>
                            <div class="ex3d-col-placeholder">
                                <input type="text" name="ex3d_fields[<?php echo $index; ?>][placeholder]" value="<?php echo esc_attr($field['placeholder']); ?>">
                            </div>
                            <div class="ex3d-col-req">
                                <input type="checkbox" name="ex3d_fields[<?php echo $index; ?>][required]" value="yes" <?php checked($field['required'], 'yes'); ?>>
                            </div>
                            <div class="ex3d-col-action">
                                <button type="button" class="button remove-ex3d-field" style="color: #a00; border-color: #a00;">×</button>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <p style="margin-top: 15px;">
                <button type="button" class="button button-primary" id="add-ex3d-field">+ Új mező hozzáadása</button>
            </p>
        </div>

        <script>
            jQuery(document).ready(function($) {
                $('#add-ex3d-field').on('click', function() {
                    const index = $('.ex3d-field-row').length;
                    const html = `
                        <div class="ex3d-field-row">
                            <div class="ex3d-col-type">
                                <select name="ex3d_fields[${index}][type]">
                                    <option value="text">Szöveg</option>
                                    <option value="number">Szám</option>
                                    <option value="date">Dátum</option>
                                    <option value="textarea">Hosszú szöveg</option>
                                </select>
                            </div>
                            <div class="ex3d-col-label"><input type="text" name="ex3d_fields[${index}][label]" placeholder="Címke"></div>
                            <div class="ex3d-col-placeholder"><input type="text" name="ex3d_fields[${index}][placeholder]" placeholder="Példa szöveg"></div>
                            <div class="ex3d-col-req"><input type="checkbox" name="ex3d_fields[${index}][required]" value="yes"></div>
                            <div class="ex3d-col-action"><button type="button" class="button remove-ex3d-field" style="color: #a00; border-color: #a00;">×</button></div>
                        </div>`;
                    $('#ex3d-fields-container').append(html);
                });
                $(document).on('click', '.remove-ex3d-field', function() { if(confirm('Biztosan törlöd ezt a mezőt?')) $(this).closest('.ex3d-field-row').remove(); });

                $('#ex3d_has_customizable_variant').on('change', function() {
                    $('#ex3d-cta-fields').stop(true, true).slideToggle($(this).is(':checked'));
                });
            });
        </script>
    </div>
    <?php
});

/**
 * 3. MENTÉS
 */
add_action('woocommerce_process_product_meta', function($post_id) {
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $nonce = isset( $_POST['ex3d_custom_fields_meta_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ex3d_custom_fields_meta_nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'ex3d_custom_fields_meta' ) ) {
        return;
    }

    $is_enabled = isset( $_POST['ex3d_has_customizable_variant'] ) && 'yes' === sanitize_text_field( wp_unslash( $_POST['ex3d_has_customizable_variant'] ) );
    $target_product_id = isset( $_POST['ex3d_customizable_variant_product_id'] ) ? absint( wp_unslash( $_POST['ex3d_customizable_variant_product_id'] ) ) : 0;

    if ( $target_product_id === (int) $post_id ) {
        $target_product_id = 0;
    }

    $cta_title = isset( $_POST['ex3d_customizable_cta_title'] ) ? sanitize_text_field( wp_unslash( $_POST['ex3d_customizable_cta_title'] ) ) : '';
    $cta_description = isset( $_POST['ex3d_customizable_cta_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ex3d_customizable_cta_description'] ) ) : '';
    $cta_button = isset( $_POST['ex3d_customizable_cta_button'] ) ? sanitize_text_field( wp_unslash( $_POST['ex3d_customizable_cta_button'] ) ) : '';

    if ( $is_enabled && $target_product_id > 0 && 'product' === get_post_type( $target_product_id ) ) {
        update_post_meta( $post_id, '_ex3d_has_customizable_variant', 'yes' );
        update_post_meta( $post_id, '_ex3d_customizable_variant_product_id', $target_product_id );
    } else {
        delete_post_meta( $post_id, '_ex3d_has_customizable_variant' );
        delete_post_meta( $post_id, '_ex3d_customizable_variant_product_id' );
    }

    if ( '' !== $cta_title ) {
        update_post_meta( $post_id, '_ex3d_customizable_cta_title', $cta_title );
    } else {
        delete_post_meta( $post_id, '_ex3d_customizable_cta_title' );
    }

    if ( '' !== $cta_description ) {
        update_post_meta( $post_id, '_ex3d_customizable_cta_description', $cta_description );
    } else {
        delete_post_meta( $post_id, '_ex3d_customizable_cta_description' );
    }

    if ( '' !== $cta_button ) {
        update_post_meta( $post_id, '_ex3d_customizable_cta_button', $cta_button );
    } else {
        delete_post_meta( $post_id, '_ex3d_customizable_cta_button' );
    }

    if (isset($_POST['ex3d_fields']) && is_array( $_POST['ex3d_fields'] )) {
        $sanitized_fields = array();
        foreach ( wp_unslash( $_POST['ex3d_fields'] ) as $field ) {
            if ( empty( $field['label'] ) ) {
                continue;
            }
            $type = isset( $field['type'] ) ? sanitize_key( $field['type'] ) : 'text';
            if ( ! in_array( $type, array( 'text', 'number', 'date', 'textarea' ), true ) ) {
                $type = 'text';
            }
            $sanitized_fields[] = array(
                'type'        => $type,
                'label'       => sanitize_text_field( $field['label'] ?? '' ),
                'placeholder' => sanitize_text_field( $field['placeholder'] ?? '' ),
                'required'    => isset( $field['required'] ) && 'yes' === $field['required'] ? 'yes' : 'no',
            );
        }
        update_post_meta($post_id, '_ex3d_custom_fields', $sanitized_fields);
    } else {
        delete_post_meta($post_id, '_ex3d_custom_fields');
    }
});

/**
 * 4. FRONTEND MEGJELENÍTÉS
 */
add_action('woocommerce_before_add_to_cart_button', function() {
    global $product;
    $fields = get_post_meta($product->get_id(), '_ex3d_custom_fields', true);
    if (empty($fields)) return;

    echo '<div class="ex3d-custom-fields-wrapper w-100 mb-4 p-3 border rounded-4 bg-white shadow-sm">';
    echo '<h2 class="fw-bold h4 mb-4">' . esc_html__( 'Tedd egyedivé.', 'exkluziv3d-theme' ) . '</h2>';
    foreach ($fields as $index => $field) {
        $required = ($field['required'] === 'yes') ? 'required' : '';
        $label = esc_html($field['label']);
        if ($required) $label .= ' <span class="text-danger">*</span>';

        echo '<div class="mb-3">';
        echo '<label class="form-label fw-bold small text-uppercase text-muted">'. $label .'</label>';
        
        if ($field['type'] === 'textarea') {
            echo '<textarea name="ex3d_custom_data['.$index.']" class="form-control" placeholder="'.esc_attr($field['placeholder']).'" '.$required.'></textarea>';
        } else {
            echo '<input type="'.$field['type'].'" name="ex3d_custom_data['.$index.']" class="form-control" placeholder="'.esc_attr($field['placeholder']).'" '.$required.'>';
        }
        echo '<input type="hidden" name="ex3d_custom_labels['.$index.']" value="'.esc_attr($field['label']).'">';
        echo '</div>';
    }
    echo '</div>';
}, 15);

/**
 * 5. VALIDÁCIÓ
 */
add_filter('woocommerce_add_to_cart_validation', function($passed, $product_id) {
    $fields = get_post_meta($product_id, '_ex3d_custom_fields', true);
    if (empty($fields)) return $passed;

    $submitted_data = isset( $_POST['ex3d_custom_data'] ) && is_array( $_POST['ex3d_custom_data'] ) ? wc_clean( wp_unslash( $_POST['ex3d_custom_data'] ) ) : array();

    foreach ($fields as $index => $field) {
        if ($field['required'] === 'yes' && empty($submitted_data[$index])) {
            wc_add_notice(sprintf(__('A(z) "%s" mező kitöltése kötelező!', 'exkluziv3d-theme'), sanitize_text_field( $field['label'] )), 'error');
            $passed = false;
        }
    }
    return $passed;
}, 10, 2);

/**
 * 6. KOSÁR ÉS RENDELÉS MENTÉS
 */
add_filter('woocommerce_add_cart_item_data', function($cart_data, $product_id) {
    $submitted_data   = isset( $_POST['ex3d_custom_data'] ) && is_array( $_POST['ex3d_custom_data'] ) ? wc_clean( wp_unslash( $_POST['ex3d_custom_data'] ) ) : array();
    $submitted_labels = isset( $_POST['ex3d_custom_labels'] ) && is_array( $_POST['ex3d_custom_labels'] ) ? wc_clean( wp_unslash( $_POST['ex3d_custom_labels'] ) ) : array();
    if (!empty($submitted_data)) {
        foreach ($submitted_data as $index => $value) {
            if (!empty($value)) {
                $label = sanitize_text_field( $submitted_labels[$index] ?? '' );
                $cart_data['ex3d_custom_fields'][] = [
                    'label' => $label,
                    'value' => wc_clean($value)
                ];
            }
        }
    }
    return $cart_data;
}, 10, 2);

add_filter('woocommerce_get_item_data', function($data, $cart_item) {
    if (isset($cart_item['ex3d_custom_fields'])) {
        foreach ($cart_item['ex3d_custom_fields'] as $field) {
            $data[] = ['name' => $field['label'], 'value' => $field['value']];
        }
    }
    return $data;
}, 10, 2);

add_action('woocommerce_checkout_create_order_line_item', function($item, $key, $values) {
    if (isset($values['ex3d_custom_fields'])) {
        foreach ($values['ex3d_custom_fields'] as $field) {
            $item->add_meta_data($field['label'], $field['value']);
        }
    }
}, 10, 3);

function ex3d_render_customizable_variant_cta( $product ) {
    if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
        return;
    }

    $product_id = $product->get_id();
    $is_enabled = 'yes' === get_post_meta( $product_id, '_ex3d_has_customizable_variant', true );
    $target_product_id = absint( get_post_meta( $product_id, '_ex3d_customizable_variant_product_id', true ) );

    if ( ! $is_enabled || $target_product_id <= 0 || $target_product_id === (int) $product_id ) {
        return;
    }

    $target_product = wc_get_product( $target_product_id );
    if ( ! $target_product || 'publish' !== get_post_status( $target_product_id ) ) {
        return;
    }

    $defaults = ex3d_customizable_cta_defaults();

    $title = get_post_meta( $product_id, '_ex3d_customizable_cta_title', true );
    $description = get_post_meta( $product_id, '_ex3d_customizable_cta_description', true );
    $button = get_post_meta( $product_id, '_ex3d_customizable_cta_button', true );

    if ( '' === trim( (string) $title ) ) {
        $title = $defaults['title'];
    }
    if ( '' === trim( (string) $description ) ) {
        $description = $defaults['description'];
    }
    if ( '' === trim( (string) $button ) ) {
        $button = $defaults['button'];
    }

    $target_url = get_permalink( $target_product_id );
    if ( ! $target_url ) {
        return;
    }

    $source_slug = sanitize_title( (string) $product->get_slug() );
    $utm_content = $source_slug ? 'from-' . $source_slug : 'from-product-' . $product_id;

    $target_url = add_query_arg(
        array(
            'utm_source'        => 'exkluziv3d_product_page',
            'utm_medium'        => 'cta',
            'utm_campaign'      => 'customizable_variant',
            'utm_content'       => $utm_content,
            'source_product_id' => (string) $product_id,
        ),
        $target_url
    );

    ?>
    <aside class="ex3d-customizable-cta card border-0 shadow-sm rounded-4 p-4 mb-4" role="complementary" aria-label="Szemelyre szabhato valtozat">
        <div class="ex3d-customizable-cta-icon" aria-hidden="true">
            <i class="bi bi-stars"></i>
        </div>
        <div class="ex3d-customizable-cta-content">
            <h3 class="ex3d-customizable-cta-title"><?php echo esc_html( $title ); ?></h3>
            <p class="ex3d-customizable-cta-text mb-3"><?php echo esc_html( $description ); ?></p>
            <a class="btn btn-outline-primary ex3d-customizable-cta-btn" href="<?php echo esc_url( $target_url ); ?>">
                <span><?php echo esc_html( $button ); ?></span>
                <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
            </a>
        </div>
    </aside>
    <?php
}