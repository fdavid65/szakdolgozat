<?php
/**
 * Exkluziv3D functions and definitions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// 1. Alap beállítások (Theme support, menük)
require_once get_template_directory() . '/inc/theme-setup.php';

// 2. CSS és JS fájlok betöltése
require_once get_template_directory() . '/inc/enqueue.php';

// 3. NavWalker (Bootstrap menü) - Ezt másold át a régi inc mappádból!
if ( file_exists( get_template_directory() . '/inc/navwalker.php' ) ) {
    require_once get_template_directory() . '/inc/navwalker.php';
}

// 4. Egyéb segédfüggvények (később töltjük fel)
require_once get_template_directory() . '/inc/template-tags.php';

// AJAX Kereső funkciók
require_once get_template_directory() . '/inc/ajax-search.php';

// WooCommerce Hook-ok és módosítások
require_once get_template_directory() . '/inc/woocommerce.php';

// SEO meta es schema (plugin nelkuli)
require_once get_template_directory() . '/inc/seo-meta.php';

// Checkout
require_once get_template_directory() . '/inc/checkout-steps.php';

// Foxpost csomagkövetés
// require_once get_template_directory() . '/inc/foxpost-tracking.php';

// Coming Soon mód
require_once get_template_directory() . '/inc/coming-soon.php';

// Quiz Engine
require_once get_template_directory() . '/inc/quiz-engine.php';

// Valentine survey
require_once get_template_directory() . '/inc/valentine-survey.php';

// FoxPost Locker kezelő
require_once get_template_directory() . '/inc/shipping-manager.php';

// ACF Mezők regisztrálása kódból
require_once get_template_directory() . '/inc/acf-fields.php';


require_once get_template_directory() . '/inc/shipping-checkout.php';

require_once get_template_directory() . '/inc/custom-uploader.php';

require_once get_template_directory() . '/inc/feature-custom-product-fields.php';

require_once get_template_directory() . '/inc/kvikk-tracking.php';
require_once get_template_directory() . '/inc/kvikk-labels.php';
require_once get_template_directory() . '/inc/kvikk-settings.php';

// Ajánlatkérő form AJAX feldolgozó
require_once get_template_directory() . '/inc/ajax-quote.php';

// Ajánlatkérések admin tárolása (CPT)
require_once get_template_directory() . '/inc/quote-requests-cpt.php';

// Email-alapú OTP auth (checkout + login)
require_once get_template_directory() . '/inc/otp-auth.php';
