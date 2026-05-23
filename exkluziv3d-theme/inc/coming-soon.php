<?php
/**
 * Coming Soon / Site Lockdown
 *
 * @package Exkluziv3D_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin beállítás hozzáadása (Beállítások → Általános)
 */
function ex3d_register_coming_soon_setting() {
    register_setting(
        'general',
        'ex3d_coming_soon_enabled',
        [
            'type'              => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean',
            'default'           => false,
        ]
    );

    add_settings_field(
        'ex3d_coming_soon_enabled',
        __( 'Coming Soon mód', 'exkluziv3d-theme' ),
        'ex3d_coming_soon_field_html',
        'general'
    );
}
add_action( 'admin_init', 'ex3d_register_coming_soon_setting' );

/**
 * Checkbox HTML
 */
function ex3d_coming_soon_field_html() {
    $enabled = (bool) get_option( 'ex3d_coming_soon_enabled', false );
    ?>
    <label>
        <input type="checkbox" name="ex3d_coming_soon_enabled" value="1" <?php checked( $enabled ); ?>>
        <?php esc_html_e( 'Weboldal elrejtése nem admin felhasználók elől', 'exkluziv3d-theme' ); ?>
    </label>
    <p class="description">
        <?php esc_html_e( 'Csak az adminok láthatják az oldalt. A kivételezett oldalak publikusak maradnak.', 'exkluziv3d-theme' ); ?>
    </p>
    <?php
}


function ex3d_render_coming_soon_page(): void {

    nocache_headers();

    $title = 'Hamarosan!';

    $privacy_url = get_permalink( get_page_by_path( 'adatkezelesi-tajekoztato' ) );
    $impress_url = get_permalink( get_page_by_path( 'impresszum' ) );
    $survey_url  = get_permalink( get_page_by_path( 'velemenyem' ) );

    $privacy_url = $privacy_url ? $privacy_url : home_url( '/' );
    $impress_url = $impress_url ? $impress_url : home_url( '/' );
    $survey_url  = $survey_url  ? $survey_url  : home_url( '/' );

    status_header( 200 );

    echo '<!doctype html>';
    echo '<html lang="hu">';
    echo '<head>';
    echo '<meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="robots" content="noindex, nofollow">';
    echo '<title>' . esc_html( $title ) . '</title>';

    echo '<style>
        :root {
            --primary-color: #FF7A00;
            --primary-hover: #FF8F26;
            --dark-color: #343A40;
            --light-color: #F8F9FA;
            --text-color: #343A40;
            --bs-primary: var(--primary-color);
            --bs-primary-rgb: 255, 122, 0;
        }

        html, body { height:100%; margin:0; }

        body {
            font-family: "Poppins", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            background-color: var(--light-color);
            color: var(--text-color);
            overflow-x: hidden;
            display:flex;
            align-items:center;
            justify-content:center;
        }

        .wrap {
            width: 100%;
            max-width: 760px;
            padding: 28px 18px;
            text-align: center;
        }

        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.08);
            padding: 34px 22px;
        }

        h1 {
            margin: 0 0 10px 0;
            font-size: clamp(2.1rem, 4vw, 3rem);
            font-weight: 700;
            color: var(--dark-color);
            letter-spacing: -0.02em;
        }

        p {
            margin: 0 auto;
            max-width: 52ch;
            font-size: 1.05rem;
            color: #6c757d;
            line-height: 1.6;
        }

        .cta {
            margin-top: 22px;
            display:flex;
            justify-content:center;
            flex-wrap:wrap;
            gap: 12px;
        }

        .btn {
            display:inline-block;
            padding: 12px 18px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration:none;
            transition: all 0.2s ease;
            border: 1px solid transparent;
            user-select:none;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color:#fff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .btn-primary:hover,
        .btn-primary:focus {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
            transform: translateY(-2px);
        }

        .btn-outline {
            background: #fff;
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .btn-outline:hover,
        .btn-outline:focus {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color:#fff;
            transform: translateY(-2px);
        }

        .mini {
            margin-top: 18px;
            font-size: 0.9rem;
            color: rgba(0,0,0,0.45);
        }
    </style>';


    echo '</head>';
    echo '<body>';
    echo '<div class="wrap">';
    echo '<div class="card">';
    echo '<h1>' . esc_html( $title ) . '</h1>';
    echo '<p>Az oldal fejlesztés alatt áll. Addig is elérhetők a kötelező tájékoztatók és a kérdőív.</p>';
    echo '<div class="cta">';
    echo '<a class="btn btn-outline" href="' . esc_url( $privacy_url ) . '">Adatkezelési tájékoztató</a>';
    echo '<a class="btn btn-outline" href="' . esc_url( $impress_url ) . '">Impresszum</a>';
    echo '<a class="btn btn-primary" href="' . esc_url( $survey_url ) . '">Kérdőív kitöltése</a>';
    echo '</div>';
    echo '<div class="mini">Exkluziv3D</div>';
    echo '</div>';
    echo '</div>';
    echo '</body></html>';

    exit;
}


/**
 * Coming Soon logika
 */
function ex3d_coming_soon() {

    // Adminok mindent látnak
    if ( current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( ! get_option( 'ex3d_coming_soon_enabled', false ) ) {
        return;
    }

    if (
        is_admin() ||
        wp_doing_ajax() ||
        ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ||
        in_array( $GLOBALS['pagenow'], [ 'wp-login.php', 'wp-register.php' ], true )
    ) {
        return;
    }

    // Engedélyezett oldalak
    $allowed_slugs = [
        'velemenyem',
        'impresszum',
        'adatkezelesi-tajekoztato',
        'altalanos-szerzodesi-feltelek',
    ];

    if ( is_page( $allowed_slugs ) ) {
        return;
    }

    ex3d_render_coming_soon_page();
}
add_action( 'template_redirect', 'ex3d_coming_soon', 1 );
