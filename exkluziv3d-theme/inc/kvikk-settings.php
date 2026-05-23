<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Kvikk beállítások (admin menü + Settings API).
 *
 * Mint a Számlázz.hu integrációnál, de Kvikkhez igazítva.
 */

define( 'EX3D_KVIKK_SETTINGS_SLUG', 'ex3d-kvikk-settings' );

function ex3d_kvikk_add_admin_menu() {
    add_menu_page(
        __( 'Kvikk Beállítások', 'exkluziv3d-theme' ),
        'Kvikk',
        'manage_woocommerce',
        EX3D_KVIKK_SETTINGS_SLUG,
        'ex3d_kvikk_settings_page_html',
        'dashicons-location',
        57
    );
}
add_action( 'admin_menu', 'ex3d_kvikk_add_admin_menu' );

function ex3d_kvikk_settings_init() {
    register_setting( EX3D_KVIKK_SETTINGS_SLUG, 'ex3d_kvikk_settings' );

    add_settings_section(
        'ex3d_kvikk_section_main',
        __( 'Kvikk API és működés', 'exkluziv3d-theme' ),
        '__return_false',
        EX3D_KVIKK_SETTINGS_SLUG
    );

    add_settings_field(
        'ex3d_kvikk_api_key',
        __( 'Kvikk API kulcs', 'exkluziv3d-theme' ),
        'ex3d_kvikk_field_api_key_cb',
        EX3D_KVIKK_SETTINGS_SLUG,
        'ex3d_kvikk_section_main'
    );

    add_settings_field(
        'ex3d_kvikk_env',
        __( 'Üzemmód', 'exkluziv3d-theme' ),
        'ex3d_kvikk_field_env_cb',
        EX3D_KVIKK_SETTINGS_SLUG,
        'ex3d_kvikk_section_main'
    );

    add_settings_field(
        'ex3d_kvikk_auto_mode',
        __( 'Csomag létrehozás módja', 'exkluziv3d-theme' ),
        'ex3d_kvikk_field_auto_mode_cb',
        EX3D_KVIKK_SETTINGS_SLUG,
        'ex3d_kvikk_section_main'
    );

    add_settings_field(
        'ex3d_kvikk_shipping_prices',
        __( 'Szállítási díjak (bruttó HUF)', 'exkluziv3d-theme' ),
        'ex3d_kvikk_field_shipping_prices_cb',
        EX3D_KVIKK_SETTINGS_SLUG,
        'ex3d_kvikk_section_main'
    );

    add_settings_field(
        'ex3d_kvikk_cod_fee',
        __( 'Utánvét kezelési költség (HUF)', 'exkluziv3d-theme' ),
        'ex3d_kvikk_field_cod_fee_cb',
        EX3D_KVIKK_SETTINGS_SLUG,
        'ex3d_kvikk_section_main'
    );
}
add_action( 'admin_init', 'ex3d_kvikk_settings_init' );

function ex3d_kvikk_get_settings() {
    $defaults = array(
        'api_key'         => '',
        'env'             => 'live',
        'auto_mode'       => 'manual',
        'shipping_prices' => array(
            'foxpost' => 1490,
            'mpl'     => 1490,
            'packeta' => 1490,
            'gls'     => 1990,
            'dpd'     => 1990,
        ),
        'cod_fee'         => 500,
    );

    $settings = get_option( 'ex3d_kvikk_settings', array() );
    if ( ! is_array( $settings ) ) {
        $settings = array();
    }

    // shipping_prices összefésülése alapértelmezéssel.
    if ( isset( $settings['shipping_prices'] ) && is_array( $settings['shipping_prices'] ) ) {
        $settings['shipping_prices'] = array_merge( $defaults['shipping_prices'], $settings['shipping_prices'] );
    } else {
        $settings['shipping_prices'] = $defaults['shipping_prices'];
    }

    return array_merge( $defaults, $settings );
}

// --- Mezők callbackjei ---

function ex3d_kvikk_field_api_key_cb() {
    $settings = ex3d_kvikk_get_settings();
    $val      = isset( $settings['api_key'] ) ? $settings['api_key'] : '';
    echo '<input type="password" name="ex3d_kvikk_settings[api_key]" value="' . esc_attr( $val ) . '" class="regular-text" autocomplete="off" />';
    echo '<p class="description">' . esc_html__( 'Kvikk API kulcs (x-api-key).', 'exkluziv3d-theme' ) . '</p>';
}

function ex3d_kvikk_field_env_cb() {
    $settings = ex3d_kvikk_get_settings();
    $val      = isset( $settings['env'] ) ? $settings['env'] : 'live';
    ?>
    <label>
        <input type="radio" name="ex3d_kvikk_settings[env]" value="live" <?php checked( $val, 'live' ); ?> />
        <?php esc_html_e( 'Éles', 'exkluziv3d-theme' ); ?>
    </label><br>
    <label>
        <input type="radio" name="ex3d_kvikk_settings[env]" value="sandbox" <?php checked( $val, 'sandbox' ); ?> />
        <?php esc_html_e( 'Sandbox / teszt', 'exkluziv3d-theme' ); ?>
    </label>
    <p class="description"><?php esc_html_e( 'Jelenleg az üzemmód csak jelzésre szolgál; a Kvikk sandboxot jellemzően külön teszt API kulcs biztosítja.', 'exkluziv3d-theme' ); ?></p>
    <?php
}

function ex3d_kvikk_field_auto_mode_cb() {
    $settings = ex3d_kvikk_get_settings();
    $val      = isset( $settings['auto_mode'] ) ? $settings['auto_mode'] : 'manual';
    ?>
    <label>
        <input type="radio" name="ex3d_kvikk_settings[auto_mode]" value="manual" <?php checked( $val, 'manual' ); ?> />
        <?php esc_html_e( 'Manuális: csak az admin gombokkal jön létre csomag.', 'exkluziv3d-theme' ); ?>
    </label><br>
    <label>
        <input type="radio" name="ex3d_kvikk_settings[auto_mode]" value="auto_processing" <?php checked( $val, 'auto_processing' ); ?> />
        <?php esc_html_e( 'Automatikus: amikor a rendelés "Feldolgozás alatt" státuszba kerül.', 'exkluziv3d-theme' ); ?>
    </label>
    <?php
}

function ex3d_kvikk_field_shipping_prices_cb() {
    $settings = ex3d_kvikk_get_settings();
    $prices   = isset( $settings['shipping_prices'] ) ? $settings['shipping_prices'] : array();

    $carriers = array(
        'foxpost' => 'Foxpost',
        'mpl'     => 'MPL',
        'packeta' => 'Packeta',
        'gls'     => 'GLS',
        'dpd'     => 'DPD',
    );

    foreach ( $carriers as $key => $label ) {
        $value = isset( $prices[ $key ] ) ? (float) $prices[ $key ] : 0;
        echo '<p style="margin-bottom:6px;">';
        echo '<label>' . esc_html( $label ) . ': ';
        echo '<input type="number" step="1" min="0" style="width:100px;" name="ex3d_kvikk_settings[shipping_prices][' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" /> Ft';
        echo '</label>';
        echo '</p>';
    }
}

function ex3d_kvikk_field_cod_fee_cb() {
    $settings = ex3d_kvikk_get_settings();
    $val      = isset( $settings['cod_fee'] ) ? (float) $settings['cod_fee'] : 500;
    echo '<input type="number" step="1" min="0" name="ex3d_kvikk_settings[cod_fee]" value="' . esc_attr( $val ) . '" style="width:120px;" /> Ft';
    echo '<p class="description">' . esc_html__( 'Ez kerül "Utánvét kezelési költség" néven a kosárhoz, ha az ügyfél utánvétes fizetési módot választ.', 'exkluziv3d-theme' ) . '</p>';
}

function ex3d_kvikk_settings_page_html() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }

    $settings = ex3d_kvikk_get_settings();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Kvikk Beállítások', 'exkluziv3d-theme' ); ?></h1>
        <p class="description"><?php esc_html_e( 'Itt tudod beállítani a Kvikk integráció alap paramétereit (API kulcs, üzemmód, automatikus csomag generálás, díjak).', 'exkluziv3d-theme' ); ?></p>

        <form method="post" action="options.php">
            <?php
            settings_fields( EX3D_KVIKK_SETTINGS_SLUG );
            do_settings_sections( EX3D_KVIKK_SETTINGS_SLUG );
            submit_button();
            ?>
        </form>

        <?php if ( ! empty( $settings['env'] ) ) : ?>
            <p style="margin-top:20px; font-size:12px; color:#666;">
                <?php echo esc_html( sprintf( __( 'Aktuális üzemmód: %s', 'exkluziv3d-theme' ), 'sandbox' === $settings['env'] ? 'Sandbox' : 'Éles' ) ); ?>
            </p>
        <?php endif; ?>
    </div>
    <?php
}
