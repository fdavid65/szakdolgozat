<?php
/**
 * WooCommerce Compatibility File
 */

// 1. Terméklista (Loop) konténerének cseréje Bootstrap sorra (row)
remove_filter( 'woocommerce_product_loop_start', 'woocommerce_maybe_show_product_subcategories' );

function exkluziv3d_product_loop_start() {
    return '<ul class="products row list-unstyled g-4 gx-lg-4">'; 
}
add_filter( 'woocommerce_product_loop_start', 'exkluziv3d_product_loop_start' );

function exkluziv3d_product_loop_end() {
    return '</ul>';
}
add_filter( 'woocommerce_product_loop_end', 'exkluziv3d_product_loop_end' );

function exkluziv3d_loop_shop_columns() {
    return 3;
}

add_filter( 'loop_shop_columns', 'exkluziv3d_loop_shop_columns', 999 );


remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

// 4. "Kosárba" gomb stílusának módosítása 
function exkluziv3d_loop_add_to_cart_args( $args, $product ) {
    if ( isset( $args['class'] ) ) {
        $args['class'] .= ' btn btn-primary w-100 mt-2';
    }
    return $args;
}
add_filter( 'woocommerce_loop_add_to_cart_args', 'exkluziv3d_loop_add_to_cart_args', 10, 2 );

/**
 * Lista nézetben: ha a termék testreszabható (egyedi mező vagy képfeltöltés),
 * akkor a "Kosárba" gomb helyett "Személyre szabom" link jelenjen meg,
 * ami simán a termékoldalra mutat (add-to-cart query nélkül).
 */
function ex3d_loop_add_to_cart_link_for_customizable( $button, $product, $args ) {
    if ( ! function_exists( 'ex3d_product_has_customization' ) ) {
        return $button;
    }

    if ( ! ex3d_product_has_customization( $product ) ) {
        return $button;
    }

    $product_id = $product instanceof WC_Product ? $product->get_id() : 0;
    if ( ! $product_id ) {
        return $button;
    }

    $url = get_permalink( $product_id );
    if ( ! $url ) {
        return $button;
    }

    $classes = isset( $args['class'] ) ? (string) $args['class'] : 'button';
    // Ne próbáljon AJAX-os kosárba tételt, ez most csak link.
    $classes = str_replace( array( 'ajax_add_to_cart', 'add_to_cart_button' ), '', $classes );
    $classes = trim( preg_replace( '/\s+/', ' ', $classes ) );

    $label = esc_html__( 'Személyre szabom', 'exkluziv3d-theme' );

    return sprintf(
        '<a href="%1$s" class="%2$s">%3$s</a>',
        esc_url( $url ),
        esc_attr( $classes ),
        $label
    );
}
add_filter( 'woocommerce_loop_add_to_cart_link', 'ex3d_loop_add_to_cart_link_for_customizable', 10, 3 );


remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );

// A képgalériát is levesszük a "before" hook-ról, hogy kézzel tehessük be a bal oszlopba
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );

// A füleket (Tabs) is levesszük, mert saját Bootstrap Tabs-et építünk
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );


/**
 * Termékoldal galéria és summary tisztítás
 */
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
// A többi alapértelmezett summary elemet is kivesszük, hogy kézzel tegyük be a jó helyre
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );

/**
 * Mennyiségválasztó teljes felülírása Bootstrap 5 stílusra
 */
add_filter( 'woocommerce_quantity_input_args', 'exkluziv3d_quantity_input_args', 10, 2 );
function exkluziv3d_quantity_input_args( $args, $product ) {
    $args['classes'][] = 'form-control text-center qty'; // Bootstrap osztály az inputnak
    return $args;
}

// Becsomagoljuk a mennyiségválasztót a gombok közé
add_action( 'woocommerce_before_add_to_cart_quantity', 'exkluziv3d_wrap_quantity_start' );
function exkluziv3d_wrap_quantity_start() {
    echo '<div class="quantity-selector quantity-input-group">';
    echo '<button type="button" class="qty-minus minus-btn" aria-label="Mennyiség csökkentése">-</button>';
}

add_action( 'woocommerce_after_add_to_cart_quantity', 'exkluziv3d_wrap_quantity_end' );
function exkluziv3d_wrap_quantity_end() {
    echo '<button type="button" class="qty-plus plus-btn" aria-label="Mennyiség növelése">+</button>';
    echo '</div>';
}

// Készletmennyiség eltávolítása az alapértelmezett helyről
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_availability', 15 );

/**
 * Egyedi készletszöveg a single product meta részhez.
 * - Készletkezelésnél: konkrét darabszám
 * - Általános készleten státusznál: "Rendelésre készül"
 * - Nincs készleten esetén: "Nincs készleten"
 */
function ex3d_get_single_product_stock_label( $product ) {
    if ( ! $product instanceof WC_Product ) {
        return 'N/A';
    }

    if ( $product->managing_stock() ) {
        $stock_quantity = $product->get_stock_quantity();

        if ( null !== $stock_quantity && $stock_quantity > 0 ) {
            return sprintf( '%s db', number_format_i18n( $stock_quantity ) );
        }
    }

    if ( $product->is_in_stock() ) {
        return 'Rendelésre készül';
    }

    return 'Nincs keszleten';
}


/**
 * Checkout helper: kiválasztott csomagpont adat beolvasása a post_data-ból.
 */

/**
 * Header kosár ikon fragment – AJAX frissítés add_to_cart után.
 */
add_filter( 'woocommerce_add_to_cart_fragments', function( $fragments ) {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return $fragments;
    }

    ob_start();
    ?>
    <a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="cart-icon-wrapper position-relative ex3d-header-cart-link" data-bs-toggle="tooltip" data-bs-placement="bottom" title="<?php esc_attr_e( 'Kosár', 'exkluziv3d-theme' ); ?>">
        <i class="bi bi-cart3"></i>
        <?php $count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0; ?>
        <?php if ( $count > 0 ) : ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                <?php echo esc_html( $count ); ?>
            </span>
        <?php endif; ?>
    </a>
    <?php

    $fragments['a.ex3d-header-cart-link'] = ob_get_clean();
    return $fragments;
});
function ex3d_get_selected_point_from_post_data( $post_data_string ) {
    if ( empty( $post_data_string ) ) {
        return null;
    }

    parse_str( $post_data_string, $post_data );

    if ( empty( $post_data['selected_kvikk_point'] ) ) {
        return null;
    }

    $point = json_decode( wp_unslash( $post_data['selected_kvikk_point'] ), true );
    return is_array( $point ) ? $point : null;
}

/**
 * Checkout debug logger.
 * A log a WooCommerce loggerbe kerül: source = ex3d-checkout
 */
function ex3d_checkout_debug( $message, $context = array() ) {
    if ( ! function_exists( 'wc_get_logger' ) ) {
        return;
    }

    $logger = wc_get_logger();
    $payload = array(
        'message' => $message,
        'context' => $context,
    );
    $line = wp_json_encode( $payload );
    $logger->debug( $line, array( 'source' => 'ex3d-checkout' ) );

    // Könnyű helyszíni debughoz a wp-content/debug.log-ba is írunk.
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        error_log( '[ex3d-checkout] ' . $line );
    }
}

/**
 * A checkout AJAX frissítéskor eltároljuk sessionbe a kiválasztott csomagpontot.
 */
add_action( 'woocommerce_checkout_update_order_review', function( $posted_data ) {
    if ( ! WC()->session ) {
        return;
    }

    parse_str( $posted_data, $parsed_data );

    $point = ex3d_get_selected_point_from_post_data( $posted_data );
    if ( $point ) {
        WC()->session->set( 'ex3d_selected_kvikk_point', $point );
        ex3d_checkout_debug( 'Point saved to session from update_order_review', $point );
    } else {
        WC()->session->__unset( 'ex3d_selected_kvikk_point' );
        ex3d_checkout_debug( 'No point in update_order_review, session point cleared' );
    }

    if ( ! empty( $parsed_data['payment_method'] ) ) {
        $payment_method = sanitize_text_field( $parsed_data['payment_method'] );
        WC()->session->set( 'chosen_payment_method', $payment_method );
        ex3d_checkout_debug( 'Payment method set in session from update_order_review', array( 'payment_method' => $payment_method ) );
    }

    // Shipping rate cache törlése, hogy a csomagpont váltás azonnal újrakalkuláljon.
    if ( WC()->cart ) {
        $packages = WC()->cart->get_shipping_packages();
        if ( is_array( $packages ) ) {
            foreach ( array_keys( $packages ) as $package_key ) {
                WC()->session->__unset( 'shipping_for_package_' . $package_key );
            }
            ex3d_checkout_debug( 'Shipping package cache cleared', array( 'package_count' => count( $packages ) ) );
        }

        // Biztosítjuk, hogy az AJAX körben azonnal újraszámolódjanak a díjak.
        WC()->cart->calculate_shipping();
        WC()->cart->calculate_totals();
        ex3d_checkout_debug( 'Cart totals recalculated after update_order_review' );
    }
} );

/**
 * A kiválasztott csomagpontból valódi WooCommerce szállítási díjat készítünk,
 * így nem "Free shipping" fog megjelenni az összegzésben.
 */
add_filter( 'woocommerce_package_rates', function( $rates, $package ) {
    if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
        return $rates;
    }

    if ( ! WC()->session ) {
        return $rates;
    }

    // Elsőként az aktuális request adatait próbáljuk, hogy update_checkout közben azonnal működjön.
    $point = null;
    if ( ! empty( $_POST['post_data'] ) ) {
        $point = ex3d_get_selected_point_from_post_data( wp_unslash( $_POST['post_data'] ) );
        if ( $point ) {
            WC()->session->set( 'ex3d_selected_kvikk_point', $point );
            ex3d_checkout_debug( 'Point loaded from POST in package_rates', $point );
        }
    }

    if ( ! $point ) {
        $point = WC()->session->get( 'ex3d_selected_kvikk_point' );
    }

    if ( empty( $point ) || ! is_array( $point ) ) {
        ex3d_checkout_debug( 'No point available in package_rates, original rates returned' );
        return $rates;
    }
    
    // Szállítási díjak a Kvikk beállításokból.
    if ( function_exists( 'ex3d_kvikk_get_settings' ) ) {
        $settings = ex3d_kvikk_get_settings();
        $prices   = isset( $settings['shipping_prices'] ) && is_array( $settings['shipping_prices'] )
            ? $settings['shipping_prices']
            : array();
    } else {
        $prices = array();
    }

    // Biztonsági fallback az eredeti, működő értékekre.
    $defaults = array(
        'foxpost' => 1490,
        'mpl'     => 1490,
    );
    $prices = array_merge( $defaults, $prices );

    $raw_carrier = '';
    if ( ! empty( $point['courier'] ) ) {
        $raw_carrier = $point['courier'];
    } elseif ( ! empty( $point['carrier'] ) ) {
        $raw_carrier = $point['carrier'];
    }

    $carrier = strtolower( sanitize_text_field( $raw_carrier ) );
    if ( ! isset( $prices[ $carrier ] ) ) {
        ex3d_checkout_debug( 'Carrier not mapped in package_rates', array( 'carrier' => $carrier, 'point' => $point ) );
        return $rates;
    }

    $point_name = isset( $point['name'] ) ? sanitize_text_field( $point['name'] ) : '';
    $point_id   = isset( $point['id'] ) ? sanitize_text_field( $point['id'] ) : sanitize_title( $point_name );
    $label      = sprintf( 'Átvevőhely: %s (%s)', $point_name, strtoupper( $carrier ) );
    $cost       = (float) $prices[ $carrier ];
    $rate_id    = 'ex3d_pickup_' . sanitize_title( $carrier . '_' . $point_id );

    $custom_rate = new WC_Shipping_Rate( $rate_id, $label, $cost, array(), 'ex3d_pickup' );

    if ( WC()->session ) {
        WC()->session->set( 'chosen_shipping_methods', array( $rate_id ) );
    }

    ex3d_checkout_debug( 'Custom shipping rate applied', array( 'label' => $label, 'cost' => $cost, 'carrier' => $carrier ) );

    return array( $rate_id => $custom_rate );
}, 9999, 2 );

/**
 * Utánvét kezelési költség: csak COD fizetési módnál jelenjen meg.
 */
add_action( 'woocommerce_cart_calculate_fees', function() {
    if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
        return;
    }

    // Cart oldalon ne számoljunk checkout-fizetési módhoz kötött díjat.
    $is_checkout_update_ajax = ! empty( $_REQUEST['wc-ajax'] ) && 'update_order_review' === sanitize_text_field( wp_unslash( $_REQUEST['wc-ajax'] ) );
    if ( ! is_checkout() && ! $is_checkout_update_ajax ) {
        return;
    }

    $payment_method = '';

    if ( ! empty( $_POST['post_data'] ) ) {
        parse_str( wp_unslash( $_POST['post_data'] ), $post_data );
        if ( ! empty( $post_data['payment_method'] ) ) {
            $payment_method = sanitize_text_field( $post_data['payment_method'] );
        }
    }

    if ( empty( $payment_method ) && ! empty( $_POST['payment_method'] ) ) {
        $payment_method = sanitize_text_field( wp_unslash( $_POST['payment_method'] ) );
    }

    if ( empty( $payment_method ) && WC()->session ) {
        $payment_method = (string) WC()->session->get( 'chosen_payment_method' );
    }

    ex3d_checkout_debug( 'Fee calculation payment method', array( 'payment_method' => $payment_method ) );

    if ( 'cod' === $payment_method ) {
        $cod_fee = 500;

        if ( function_exists( 'ex3d_kvikk_get_settings' ) ) {
            $settings = ex3d_kvikk_get_settings();
            if ( isset( $settings['cod_fee'] ) ) {
                $cod_fee = (float) $settings['cod_fee'];
            }
        }

        if ( $cod_fee > 0 ) {
            WC()->cart->add_fee( __( 'Utánvét kezelési költség', 'exkluziv3d-theme' ), $cod_fee );
            ex3d_checkout_debug( 'COD fee added', array( 'amount' => $cod_fee ) );
        }
    }
}, 20 );

// Frissítsük a pénztárt, ha módot váltanak.
add_action( 'wp_footer', function() {
    if ( ! is_checkout() ) {
        return;
    }
    ?>
    <script>
        jQuery(document.body).on('change', 'input[name="payment_method"]', function() {
            jQuery(document.body).trigger('update_checkout');
        });
    </script>
    <?php
} );
/**
 * Egyszerűbb, modernebb jelszó tipp szöveg.
 */
function ex3d_password_hint( $hint ) {
    return __( 'Javasoljuk, hogy legalább 12 karakteres jelszót használj, kis- és nagybetűkkel, számokkal és néhány speciális karakterrel.', 'exkluziv3d-theme' );
}

add_filter( 'password_hint', 'ex3d_password_hint' );
add_filter( 'woocommerce_password_hint', 'ex3d_password_hint' );

/**
 * Rövidebb, fokozatonkénti jelszó-erősség szövegek.
 */
add_filter( 'woocommerce_password_strength_meter_params', function( $params ) {
    $params['i18n_short']    = __( 'Nagyon gyenge.', 'exkluziv3d-theme' );
    $params['i18n_bad']      = __( 'Gyenge.', 'exkluziv3d-theme' );
    $params['i18n_good']     = __( 'Közepes.', 'exkluziv3d-theme' );
    $params['i18n_strong']   = __( 'Erős.', 'exkluziv3d-theme' );
    $params['i18n_mismatch'] = __( 'A jelszavak nem egyeznek.', 'exkluziv3d-theme' );

    // Ne tegyen a végére " - Válasszunk egy erősebb jelszót!" jellegű szöveget.
    $params['i18n_password_error'] = '';
    // Küszöböt levesszük, hogy az error szöveg ne aktiválódjon.
    $params['min_password_strength'] = 0;

    return $params;
} );

/**
 * Place order gomb szövegének szerveroldali stabilizálása.
 * Ez biztosítja, hogy AJAX újrarender után is jó szöveg jöjjön vissza.
 */
add_filter( 'woocommerce_order_button_text', function( $button_text ) {
    if ( ! is_checkout() || is_wc_endpoint_url( 'order-received' ) ) {
        return $button_text;
    }

    $payment_method = '';

    if ( ! empty( $_POST['payment_method'] ) ) {
        $payment_method = sanitize_text_field( wp_unslash( $_POST['payment_method'] ) );
    }

    if ( empty( $payment_method ) && ! empty( $_POST['post_data'] ) ) {
        parse_str( wp_unslash( $_POST['post_data'] ), $post_data );
        if ( ! empty( $post_data['payment_method'] ) ) {
            $payment_method = sanitize_text_field( $post_data['payment_method'] );
        }
    }

    if ( empty( $payment_method ) && WC()->session ) {
        $payment_method = (string) WC()->session->get( 'chosen_payment_method' );
    }

    if ( in_array( $payment_method, array( 'cod', 'bacs' ), true ) ) {
        return __( 'Fizetési kötelezettséggel járó megrendelés', 'exkluziv3d-theme' );
    }

    return __( 'Megrendelés', 'exkluziv3d-theme' );
}, 999 );

/**
 * GDPR-kompatibilis, egyszerűsített checkout adatkezelési és ÁSZF szövegek.
 */
add_filter( 'woocommerce_get_privacy_policy_text', function( $text, $type ) {
    if ( 'checkout' !== $type ) {
        return $text;
    }

    // A [privacy_policy] helyőrzőt a WooCommerce cseréli kattintható linkre.
    $custom = sprintf(
        /* translators: %s: privacy policy link placeholder */
        __( 'A személyes adataidat a megrendelésed feldolgozásához, a jogszabályban előírt számlázási kötelezettségek teljesítéséhez és a vásárlói fiókod kezeléséhez használjuk fel. Az adatkezelés részleteit az %s tartalmazza.', 'exkluziv3d-theme' ),
        '[privacy_policy]'
    );

    return trim( $custom );
}, 10, 2 );

add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', function( $text ) {
    // A [terms] és [privacy_policy] helyőrzőket a WooCommerce cseréli kattintható linkre.
    $custom = sprintf(
        /* translators: 1: terms link, 2: privacy policy link */
        __( 'Elolvastam és elfogadom az %1$s és az %2$s tartalmát.', 'exkluziv3d-theme' ),
        '[terms]',
        '[privacy_policy]'
    );

    return trim( $custom );
}, 10, 1 );

/**
 * Kapcsoljuk ki a "X termék a kosárba helyezve" jellegű zöld WooCommerce üzeneteket,
 * mivel helyettük saját toast értesítést használunk.
 */
add_filter( 'wc_add_to_cart_message_html', function( $message, $products, $show_qty ) {
    return '';
}, 10, 3 );

/**
 * Admin rendelés sor műveletek: Kvikk címke próba és éles generálás.
 */
add_filter( 'woocommerce_admin_order_actions', function( $actions, $order ) {
    if ( ! $order instanceof WC_Order ) {
        return $actions;
    }

    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return $actions;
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

    $actions['ex3d_kvikk_preview'] = array(
        'url'    => $preview_url,
        'name'   => __( 'Kvikk címke (próba)', 'exkluziv3d-theme' ),
        'action' => 'ex3d-kvikk-preview',
    );

    $actions['ex3d_kvikk_create'] = array(
        'url'    => $create_url,
        'name'   => __( 'Kvikk címke', 'exkluziv3d-theme' ),
        'action' => 'ex3d-kvikk-create',
    );

    return $actions;
}, 20, 2 );

/**
 * Fiókom menü: "Fiókadatok" \/ edit-account átnevezése "Profil"-ra.
 */
add_filter( 'woocommerce_account_menu_items', function( $items ) {
    if ( isset( $items['edit-account'] ) ) {
        $items['edit-account'] = __( 'Profil', 'exkluziv3d-theme' );
    }
    return $items;
}, 50 );

/**
 * Egyedi account mentés handler: támogatja az első jelszó beállítását OTP-s fiókoknál
 * úgy, hogy nem kéri a jelenlegi jelszót.
 */
add_action( 'init', function() {
    if ( class_exists( 'WC_Form_Handler' ) ) {
        // Eltávolítjuk a WooCommerce alapértelmezett mentő metódusát.
        remove_action( 'template_redirect', array( 'WC_Form_Handler', 'save_account_details' ) );
        // Saját, módosított verzió.
        add_action( 'template_redirect', 'ex3d_save_account_details' );
    }
} );

function ex3d_save_account_details() {
    $nonce_value = wc_get_var( $_REQUEST['save-account-details-nonce'], wc_get_var( $_REQUEST['_wpnonce'], '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

    if ( ! wp_verify_nonce( $nonce_value, 'save_account_details' ) ) {
        return;
    }

    if ( empty( $_POST['action'] ) || 'save_account_details' !== $_POST['action'] ) {
        return;
    }

    wc_nocache_headers();

    $user_id = get_current_user_id();

    if ( $user_id <= 0 ) {
        return;
    }

    $account_first_name   = ! empty( $_POST['account_first_name'] ) ? wc_clean( wp_unslash( $_POST['account_first_name'] ) ) : '';
    $account_last_name    = ! empty( $_POST['account_last_name'] ) ? wc_clean( wp_unslash( $_POST['account_last_name'] ) ) : '';
    $account_display_name = ! empty( $_POST['account_display_name'] ) ? wc_clean( wp_unslash( $_POST['account_display_name'] ) ) : '';
    $account_email        = ! empty( $_POST['account_email'] ) ? wc_clean( wp_unslash( $_POST['account_email'] ) ) : '';
    $pass_cur             = ! empty( $_POST['password_current'] ) ? $_POST['password_current'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $pass1                = ! empty( $_POST['password_1'] ) ? $_POST['password_1'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $pass2                = ! empty( $_POST['password_2'] ) ? $_POST['password_2'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $save_pass            = true;

    // Current user data.
    $current_user       = get_user_by( 'id', $user_id );
    $current_first_name = $current_user->first_name;
    $current_last_name  = $current_user->last_name;
    $current_email      = $current_user->user_email;

    // New user data.
    $user               = new stdClass();
    $user->ID           = $user_id;
    $user->first_name   = $account_first_name;
    $user->last_name    = $account_last_name;
    $user->display_name = $account_display_name;

    // Prevent display name to be changed to email.
    if ( is_email( $account_display_name ) ) {
        wc_add_notice( __( 'Display name cannot be changed to email address due to privacy concern.', 'woocommerce' ), 'error' );
    }

    // Handle required fields.
    $required_fields = apply_filters(
        'woocommerce_save_account_details_required_fields',
        array(
            'account_first_name'   => __( 'First name', 'woocommerce' ),
            'account_last_name'    => __( 'Last name', 'woocommerce' ),
            'account_display_name' => __( 'Display name', 'woocommerce' ),
            'account_email'        => __( 'Email address', 'woocommerce' ),
        )
    );

    foreach ( $required_fields as $field_key => $field_name ) {
        if ( empty( $_POST[ $field_key ] ) ) {
            /* translators: %s: Field name. */
            wc_add_notice( sprintf( __( '%s is a required field.', 'woocommerce' ), '<strong>' . esc_html( $field_name ) . '</strong>' ), 'error', array( 'id' => $field_key ) );
        }
    }

    if ( $account_email ) {
        $account_email = sanitize_email( $account_email );
        if ( ! is_email( $account_email ) ) {
            wc_add_notice( __( 'Please provide a valid email address.', 'woocommerce' ), 'error' );
        } elseif ( email_exists( $account_email ) && $account_email !== $current_user->user_email ) {
            wc_add_notice( __( 'This email address is already registered.', 'woocommerce' ), 'error' );
        }
        $user->user_email = $account_email;
    }

    $is_first_password = ( '1' === get_user_meta( $user_id, 'ex3d_password_never_set', true ) );

    // Jelszó validáció: OTP-s fiókoknál engedjük az első beállítást jelenlegi jelszó nélkül.
    if ( $is_first_password ) {
        if ( ! empty( $pass1 ) && empty( $pass2 ) ) {
            wc_add_notice( __( 'Please re-enter your password.', 'woocommerce' ), 'error' );
            $save_pass = false;
        } elseif ( ( ! empty( $pass1 ) || ! empty( $pass2 ) ) && $pass1 !== $pass2 ) {
            wc_add_notice( __( 'New passwords do not match.', 'woocommerce' ), 'error' );
            $save_pass = false;
        }
    } else {
        if ( ! empty( $pass_cur ) && empty( $pass1 ) && empty( $pass2 ) ) {
            wc_add_notice( __( 'Please fill out all password fields.', 'woocommerce' ), 'error' );
            $save_pass = false;
        } elseif ( ! empty( $pass1 ) && empty( $pass_cur ) ) {
            wc_add_notice( __( 'Please enter your current password.', 'woocommerce' ), 'error' );
            $save_pass = false;
        } elseif ( ! empty( $pass1 ) && empty( $pass2 ) ) {
            wc_add_notice( __( 'Please re-enter your password.', 'woocommerce' ), 'error' );
            $save_pass = false;
        } elseif ( ( ! empty( $pass1 ) || ! empty( $pass2 ) ) && $pass1 !== $pass2 ) {
            wc_add_notice( __( 'New passwords do not match.', 'woocommerce' ), 'error' );
            $save_pass = false;
        } elseif ( ! empty( $pass1 ) && ! wp_check_password( $pass_cur, $current_user->user_pass, $current_user->ID ) ) {
            wc_add_notice( __( 'Your current password is incorrect.', 'woocommerce' ), 'error' );
            $save_pass = false;
        }
    }

    if ( $pass1 && $save_pass ) {
        $user->user_pass = $pass1;
    }

    // Allow plugins to return their own errors.
    $errors = new WP_Error();
    do_action_ref_array( 'woocommerce_save_account_details_errors', array( &$errors, &$user ) );

    if ( $errors->get_error_messages() ) {
        foreach ( $errors->get_error_messages() as $error ) {
            wc_add_notice( $error, 'error' );
        }
    }

    if ( wc_notice_count( 'error' ) === 0 ) {
        wp_update_user( $user );

        // Ha most állított be először jelszót, vegyük le a flaget.
        if ( $is_first_password && $pass1 && $save_pass ) {
            delete_user_meta( $user_id, 'ex3d_password_never_set' );
        }

        // Update customer object to keep data in sync.
        try {
            $customer = new WC_Customer( $user->ID );

            // Keep billing data in sync if data changed.
            if ( isset( $user->user_email ) && is_email( $user->user_email ) && $current_email !== $user->user_email ) {
                $customer->set_billing_email( $user->user_email );
            }

            if ( $current_first_name !== $user->first_name ) {
                $customer->set_billing_first_name( $user->first_name );
            }

            if ( $current_last_name !== $user->last_name ) {
                $customer->set_billing_last_name( $user->last_name );
            }

            $customer->save();
        } catch ( WC_Data_Exception $e ) {
            // These error messages are already translated.
            wc_add_notice( $e->getMessage(), 'error' );
        } catch ( Exception $e ) {
            wc_add_notice(
                sprintf(
                    /* translators: %s: Error message. */
                    __( 'An error occurred while saving account details: %s', 'woocommerce' ),
                    esc_html( $e->getMessage() )
                ),
                'error'
            );
        }

        /**
         * Hook: woocommerce_save_account_details.
         *
         * @since 3.6.0
         * @param int $user_id User ID being saved.
         */
        do_action( 'woocommerce_save_account_details', $user->ID );

        // Notices are checked here so that if something created a notice during the save hooks above, the redirect will not happen.
        if ( 0 === wc_notice_count( 'error' ) ) {
            wc_add_notice( __( 'Account details changed successfully.', 'woocommerce' ) );
            wp_safe_redirect( wc_get_endpoint_url( 'edit-account', '', wc_get_page_permalink( 'myaccount' ) ) );
            exit;
        }
    }
}

/**
 * Egyedi checkout wrapper fragmentek: biztosítjuk, hogy az order_review és payment
 * blokk AJAX update során mindig cserélődjön a DOM-ban.
 */
add_filter( 'woocommerce_update_order_review_fragments', function( $fragments ) {
    ob_start();
    woocommerce_order_review();
    $order_review_html = ob_get_clean();

    ob_start();
    woocommerce_checkout_payment();
    $payment_html = ob_get_clean();

    $fragments['#order_review'] = '<div id="order_review" class="woocommerce-checkout-review-order">' . $order_review_html . '</div>';
    $fragments['#payment']      = $payment_html;

    return $fragments;
}, 20 );

/**
 * Utalasi instrukciok blokk (HTML) - ugyanez jelenik meg thank you oldalon is.
 */
function ex3d_render_bacs_instructions_html( $order ) {
    if ( ! $order instanceof WC_Order ) {
        return;
    }

    $order_total = wc_price( (float) $order->get_total(), array( 'currency' => $order->get_currency() ) );
    ?>
    <h2 style="margin:24px 0 10px;font-size:20px;color:#111827;font-weight:700;">Banki atutalasi instrukciok</h2>
    <p style="margin:0 0 14px;color:#4b5563;line-height:1.65;">Kerjuk, az utalast az alabbi adatokkal inditsd el. A rendeles feldolgozasa az osszeg erkezese utan kezdodik.</p>

    <table cellspacing="0" cellpadding="0" border="0" width="100%" style="border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;margin-bottom:12px;">
        <tr>
            <td style="padding:10px 12px;background:#f8fafc;color:#6b7280;font-size:12px;font-weight:700;text-transform:uppercase;">Kedvezmenyezett neve</td>
            <td style="padding:10px 12px;color:#111827;font-weight:700;">Farkas David Zsolt</td>
        </tr>
        <tr>
            <td style="padding:10px 12px;background:#f8fafc;color:#6b7280;font-size:12px;font-weight:700;text-transform:uppercase;border-top:1px solid #e5e7eb;">Szamlaszam</td>
            <td style="padding:10px 12px;color:#111827;font-weight:700;border-top:1px solid #e5e7eb;">1040 2805 8676 8075 8480 1008</td>
        </tr>
        <tr>
            <td style="padding:10px 12px;background:#f8fafc;color:#6b7280;font-size:12px;font-weight:700;text-transform:uppercase;border-top:1px solid #e5e7eb;">Utalando osszeg</td>
            <td style="padding:10px 12px;color:#111827;font-weight:700;border-top:1px solid #e5e7eb;"><?php echo wp_kses_post( $order_total ); ?></td>
        </tr>
        <tr>
            <td style="padding:10px 12px;background:#f8fafc;color:#6b7280;font-size:12px;font-weight:700;text-transform:uppercase;border-top:1px solid #e5e7eb;">Utalasi megjegyzes</td>
            <td style="padding:10px 12px;color:#111827;font-weight:700;border-top:1px solid #e5e7eb;">#<?php echo esc_html( $order->get_order_number() ); ?></td>
        </tr>
    </table>

    <p style="margin:0 0 18px;padding:12px 14px;border-left:4px solid #ff7a00;background:#fff7ed;color:#9a3412;line-height:1.65;">A rendelest 3 munkanapig tartjuk fenn. Nemfizetes eseten a rendeles automatikusan torlesre kerul.</p>
    <?php
}

/**
 * Atvevohely blokk (HTML) emailhez.
 */
function ex3d_render_shipping_point_html( $order ) {
    if ( ! $order instanceof WC_Order ) {
        return;
    }

    $shipping_point = get_post_meta( $order->get_id(), '_selected_shipping_point', true );
    if ( empty( $shipping_point ) || ! is_array( $shipping_point ) ) {
        return;
    }

    $name    = isset( $shipping_point['name'] ) ? sanitize_text_field( (string) $shipping_point['name'] ) : '';
    $zip     = isset( $shipping_point['zip'] ) ? sanitize_text_field( (string) $shipping_point['zip'] ) : '';
    $city    = isset( $shipping_point['city'] ) ? sanitize_text_field( (string) $shipping_point['city'] ) : '';
    $address = isset( $shipping_point['address'] ) ? sanitize_text_field( (string) $shipping_point['address'] ) : '';
    $courier = isset( $shipping_point['courier'] ) ? strtoupper( sanitize_text_field( (string) $shipping_point['courier'] ) ) : '';
    $type    = isset( $shipping_point['type'] ) ? sanitize_text_field( (string) $shipping_point['type'] ) : '';

    if ( '' === $name && '' === $address ) {
        return;
    }

    $location_line = trim( $zip . ' ' . $city . ', ' . $address, ' ,' );
    ?>
    <h2 style="margin:24px 0 10px;font-size:20px;color:#111827;font-weight:700;">Kivalasztott atvevohely</h2>
    <table cellspacing="0" cellpadding="0" border="0" width="100%" style="border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;">
        <tr>
            <td style="padding:10px 12px;background:#f8fafc;color:#6b7280;font-size:12px;font-weight:700;text-transform:uppercase;width:36%;">Atvevohely neve</td>
            <td style="padding:10px 12px;color:#111827;font-weight:700;"><?php echo esc_html( $name ); ?></td>
        </tr>
        <?php if ( '' !== $location_line ) : ?>
        <tr>
            <td style="padding:10px 12px;background:#f8fafc;color:#6b7280;font-size:12px;font-weight:700;text-transform:uppercase;border-top:1px solid #e5e7eb;">Cim</td>
            <td style="padding:10px 12px;color:#111827;border-top:1px solid #e5e7eb;"><?php echo esc_html( $location_line ); ?></td>
        </tr>
        <?php endif; ?>
        <?php if ( '' !== $courier ) : ?>
        <tr>
            <td style="padding:10px 12px;background:#f8fafc;color:#6b7280;font-size:12px;font-weight:700;text-transform:uppercase;border-top:1px solid #e5e7eb;">Futar</td>
            <td style="padding:10px 12px;color:#111827;border-top:1px solid #e5e7eb;"><?php echo esc_html( $courier ); ?></td>
        </tr>
        <?php endif; ?>
        <?php if ( '' !== $type ) : ?>
        <tr>
            <td style="padding:10px 12px;background:#f8fafc;color:#6b7280;font-size:12px;font-weight:700;text-transform:uppercase;border-top:1px solid #e5e7eb;">Tipus</td>
            <td style="padding:10px 12px;color:#111827;border-top:1px solid #e5e7eb;"><?php echo esc_html( ucfirst( $type ) ); ?></td>
        </tr>
        <?php endif; ?>
    </table>
    <?php
}

/**
 * Utalasi instrukciok blokk (plain text) emailhez.
 */
function ex3d_render_bacs_instructions_plain( $order ) {
    if ( ! $order instanceof WC_Order ) {
        return;
    }

    $formatted_total = wp_strip_all_tags( wc_price( (float) $order->get_total(), array( 'currency' => $order->get_currency() ) ) );

    echo "\n";
    echo "BANKI ATUTALASI INSTRUKCIOK\n";
    echo "Kerjuk, az utalast az alabbi adatokkal inditsd el.\n";
    echo 'Kedvezmenyezett neve: Farkas David Zsolt' . "\n";
    echo 'Szamlaszam: 1040 2805 8676 8075 8480 1008' . "\n";
    echo 'Utalando osszeg: ' . $formatted_total . "\n";
    echo 'Utalasi megjegyzes: #' . $order->get_order_number() . "\n";
    echo "A rendelest 3 munkanapig tartjuk fenn. Nemfizetes eseten automatikusan torlesre kerul.\n";
}

/**
 * Atvevohely blokk (plain text) emailhez.
 */
function ex3d_render_shipping_point_plain( $order ) {
    if ( ! $order instanceof WC_Order ) {
        return;
    }

    $shipping_point = get_post_meta( $order->get_id(), '_selected_shipping_point', true );
    if ( empty( $shipping_point ) || ! is_array( $shipping_point ) ) {
        return;
    }

    $name    = isset( $shipping_point['name'] ) ? sanitize_text_field( (string) $shipping_point['name'] ) : '';
    $zip     = isset( $shipping_point['zip'] ) ? sanitize_text_field( (string) $shipping_point['zip'] ) : '';
    $city    = isset( $shipping_point['city'] ) ? sanitize_text_field( (string) $shipping_point['city'] ) : '';
    $address = isset( $shipping_point['address'] ) ? sanitize_text_field( (string) $shipping_point['address'] ) : '';
    $courier = isset( $shipping_point['courier'] ) ? strtoupper( sanitize_text_field( (string) $shipping_point['courier'] ) ) : '';
    $type    = isset( $shipping_point['type'] ) ? sanitize_text_field( (string) $shipping_point['type'] ) : '';

    if ( '' === $name && '' === $address ) {
        return;
    }

    echo "\n";
    echo "KIVALASZTOTT ATVEVOHELY\n";
    if ( '' !== $name ) {
        echo 'Atvevohely neve: ' . $name . "\n";
    }
    $location_line = trim( $zip . ' ' . $city . ', ' . $address, ' ,' );
    if ( '' !== $location_line ) {
        echo 'Cim: ' . $location_line . "\n";
    }
    if ( '' !== $courier ) {
        echo 'Futar: ' . $courier . "\n";
    }
    if ( '' !== $type ) {
        echo 'Tipus: ' . ucfirst( $type ) . "\n";
    }
}

/**
 * Egyedi email tartalom beszurasa a vasarloi rendeles emailekbe.
 */
add_action( 'woocommerce_email_after_order_table', function( $order, $sent_to_admin, $plain_text, $email ) {
    if ( $sent_to_admin || ! $order instanceof WC_Order ) {
        return;
    }

    if ( $plain_text ) {
        if ( 'bacs' === $order->get_payment_method() ) {
            ex3d_render_bacs_instructions_plain( $order );
        }
        ex3d_render_shipping_point_plain( $order );
        return;
    }

    if ( 'bacs' === $order->get_payment_method() ) {
        ex3d_render_bacs_instructions_html( $order );
    }
    ex3d_render_shipping_point_html( $order );
}, 20, 4 );

/**
 * Termék videó – admin mezők és mentés
 *
 * A meta:
 * - _product_video_type (youtube|upload)
 * - _product_video_url (teljes URL)
 */
add_action( 'add_meta_boxes', 'ex3d_add_product_video_metabox' );

function ex3d_add_product_video_metabox() {
    add_meta_box(
        'ex3d-product-video',
        __( 'Termék videó', 'exkluziv3d-theme' ),
        'ex3d_render_product_video_metabox',
        'product',
        'side',
        'low'
    );
}

function ex3d_render_product_video_metabox( $post ) {
    wp_nonce_field( 'ex3d_save_product_video', 'ex3d_product_video_nonce' );
    wp_enqueue_media();

    $video_type = get_post_meta( $post->ID, '_product_video_type', true );
    $video_url  = get_post_meta( $post->ID, '_product_video_url', true );

    $youtube_url = '';
    $upload_url  = '';

    if ( 'youtube' === $video_type ) {
        $youtube_url = $video_url;
    } elseif ( 'upload' === $video_type ) {
        $upload_url = $video_url;
    }
    ?>
    <p class="description"><?php esc_html_e( 'Opcionális termék videó, amely a galéria első elemeként jelenik meg.', 'exkluziv3d-theme' ); ?></p>
    <p>
        <label for="ex3d_product_video_youtube"><strong><?php esc_html_e( 'YouTube URL', 'exkluziv3d-theme' ); ?></strong></label>
        <input type="url" class="widefat" id="ex3d_product_video_youtube" name="ex3d_product_video_youtube" value="<?php echo esc_attr( $youtube_url ); ?>" placeholder="https://www.youtube.com/watch?v=..." />
    </p>
    <hr />
    <p>
        <label for="ex3d_product_video_upload"><strong><?php esc_html_e( 'Videó feltöltés (MP4)', 'exkluziv3d-theme' ); ?></strong></label>
        <input type="text" class="widefat" id="ex3d_product_video_upload" name="ex3d_product_video_upload" value="<?php echo esc_attr( $upload_url ); ?>" placeholder="<?php esc_attr_e( 'Válassz videót a Médiatárból', 'exkluziv3d-theme' ); ?>" />
        <button type="button" class="button button-secondary" id="ex3d_product_video_upload_btn" style="margin-top:6px;">
            <?php esc_html_e( 'Médiatár megnyitása', 'exkluziv3d-theme' ); ?>
        </button>
    </p>
    <script>
        jQuery(function($){
            var frame;
            $('#ex3d_product_video_upload_btn').on('click', function(e){
                e.preventDefault();
                if (frame) {
                    frame.open();
                    return;
                }
                frame = wp.media({
                    title: '<?php echo esc_js( __( 'Válassz videót', 'exkluziv3d-theme' ) ); ?>',
                    button: { text: '<?php echo esc_js( __( 'Videó kiválasztása', 'exkluziv3d-theme' ) ); ?>' },
                    library: { type: 'video' },
                    multiple: false
                });
                frame.on('select', function(){
                    var attachment = frame.state().get('selection').first().toJSON();
                    $('#ex3d_product_video_upload').val(attachment.url);
                    $('#ex3d_product_video_youtube').val('');
                });
                frame.open();
            });

            $('#ex3d_product_video_youtube').on('input', function(){
                if ($(this).val().length) {
                    $('#ex3d_product_video_upload').val('');
                }
            });
        });
    </script>
    <?php
}

add_action( 'woocommerce_process_product_meta', 'ex3d_save_product_video_meta' );

function ex3d_save_product_video_meta( $post_id ) {
    if ( ! isset( $_POST['ex3d_product_video_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ex3d_product_video_nonce'] ) ), 'ex3d_save_product_video' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $youtube_raw = isset( $_POST['ex3d_product_video_youtube'] ) ? trim( wp_unslash( $_POST['ex3d_product_video_youtube'] ) ) : '';
    $upload_raw  = isset( $_POST['ex3d_product_video_upload'] ) ? trim( wp_unslash( $_POST['ex3d_product_video_upload'] ) ) : '';

    $youtube_url = $youtube_raw ? esc_url_raw( $youtube_raw ) : '';
    $upload_url  = $upload_raw ? esc_url_raw( $upload_raw ) : '';

    $type = '';
    $url  = '';

    if ( $youtube_url ) {
        $type = 'youtube';
        $url  = $youtube_url;
    } elseif ( $upload_url ) {
        $type = 'upload';
        $url  = $upload_url;
    }

    if ( $type && $url ) {
        update_post_meta( $post_id, '_product_video_type', $type );
        update_post_meta( $post_id, '_product_video_url', $url );
    } else {
        delete_post_meta( $post_id, '_product_video_type' );
        delete_post_meta( $post_id, '_product_video_url' );
    }
}

/**
 * Termék videó meta lekérdezése a frontendhez.
 */
function ex3d_get_product_video_meta( $product_id ) {
    $data = array(
        'type'       => '',
        'url'        => '',
        'youtube_id' => '',
        'thumb'      => '',
        'poster'     => '',
    );

    $product_id = absint( $product_id );
    if ( ! $product_id ) {
        return $data;
    }

    $type = get_post_meta( $product_id, '_product_video_type', true );
    $url  = get_post_meta( $product_id, '_product_video_url', true );

    if ( ! $type || ! $url ) {
        return $data;
    }

    if ( 'youtube' !== $type && 'upload' !== $type ) {
        return $data;
    }

    $data['type'] = $type;
    $data['url']  = esc_url( $url );

    $product   = wc_get_product( $product_id );
    $main_id   = $product ? $product->get_image_id() : 0;
    $fallback  = $main_id ? wp_get_attachment_image_url( $main_id, 'large' ) : '';
    $fallback2 = $main_id ? wp_get_attachment_image_url( $main_id, 'large' ) : '';

    if ( 'youtube' === $type ) {
        $video_id = ex3d_extract_youtube_id( $url );
        if ( ! $video_id ) {
            return $data;
        }
        $data['youtube_id'] = $video_id;
        $data['thumb']      = 'https://img.youtube.com/vi/' . rawurlencode( $video_id ) . '/hqdefault.jpg';
        $data['poster']     = $fallback2 ? $fallback2 : $data['thumb'];
    } else {
        $data['thumb']  = $fallback ? $fallback : '';
        $data['poster'] = $fallback2 ? $fallback2 : '';
    }

    return $data;
}

/**
 * YouTube videó ID kinyerése különböző URL formátumokból.
 */
function ex3d_extract_youtube_id( $url ) {
    $parts = wp_parse_url( $url );
    if ( empty( $parts['host'] ) ) {
        return '';
    }

    $host = strtolower( $parts['host'] );

    if ( false !== strpos( $host, 'youtu.be' ) ) {
        $path = isset( $parts['path'] ) ? trim( $parts['path'], '/' ) : '';
        return $path;
    }

    if ( false !== strpos( $host, 'youtube.com' ) ) {
        if ( ! empty( $parts['query'] ) ) {
            parse_str( $parts['query'], $query );
            if ( ! empty( $query['v'] ) ) {
                return $query['v'];
            }
        }

        if ( ! empty( $parts['path'] ) ) {
            $segments = explode( '/', trim( $parts['path'], '/' ) );
            $last     = end( $segments );
            if ( $last && 'watch' !== $last ) {
                return $last;
            }
        }
    }

    return '';
}



