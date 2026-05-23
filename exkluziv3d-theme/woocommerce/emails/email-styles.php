<?php
/**
 * Email Styles
 *
 * Theme override for WooCommerce email styles.
 *
 * @package Exkluziv3D_Theme
 * @version 9.9.0
 */

use Automattic\WooCommerce\Internal\Email\EmailFont;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$bg             = '#edf1f5';
$body           = '#ffffff';
$base           = '#ff7a00';
$text           = '#343a40';
$muted          = '#6b7280';
$border_color   = '#e5e7eb';
$success_bg     = '#ecfdf3';
$success_text   = '#14532d';
$note_bg        = '#fff7ed';
$note_text      = '#9a3412';
$font_family    = "'Poppins', Arial, sans-serif";
$safe_font      = EmailFont::$font['Helvetica'] ?? 'Helvetica, Arial, sans-serif';
$rendered_font  = $font_family ? $font_family : $safe_font;

?>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

body {
    background-color: <?php echo esc_attr( $bg ); ?>;
    margin: 0;
    padding: 0;
    text-align: center;
}

#outer_wrapper {
    background: linear-gradient(180deg, #edf1f5 0%, #f8fafc 100%);
}

#wrapper {
    margin: 0 auto;
    max-width: 600px;
    padding: 28px 0;
    width: 100%;
    -webkit-text-size-adjust: none !important;
}

#inner_wrapper {
    background-color: transparent;
}

#template_header_image {
    padding: 0 0 14px;
    text-align: left;
}

#template_header_image img {
    max-width: 180px;
    width: auto;
}

.email-logo-text {
    color: #343a40;
    font-family: <?php echo $rendered_font; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
    font-size: 26px;
    font-weight: 700;
    letter-spacing: 0.2px;
    line-height: 1.2;
    margin: 0;
}

.email-logo-accent {
    color: #ff7a00;
}

#template_container {
    background-color: <?php echo esc_attr( $body ); ?>;
    border: 1px solid <?php echo esc_attr( $border_color ); ?>;
    border-radius: 14px !important;
    box-shadow: 0 12px 36px rgba(17, 24, 39, 0.09);
    overflow: hidden;
}

#template_header {
    background: linear-gradient(135deg, #ff7a00 0%, #ff8f26 100%);
    border: 0;
    color: #ffffff;
}

#header_wrapper {
    padding: 28px 30px 30px;
    text-align: left;
}

.email-kicker {
    color: rgba(255, 255, 255, 0.9);
    font-family: <?php echo $rendered_font; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.08em;
    margin: 0 0 10px;
    text-transform: uppercase;
}

#template_header h1,
#template_header h1 a {
    color: #ffffff;
    font-family: <?php echo $rendered_font; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.02em;
    line-height: 1.2;
    margin: 0;
    text-align: left;
}

#body_content {
    background-color: <?php echo esc_attr( $body ); ?>;
}

#body_content table td {
    color: <?php echo esc_attr( $text ); ?>;
    font-family: <?php echo $rendered_font; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
    font-size: 15px;
    line-height: 1.65;
    padding: 28px 30px;
    text-align: left;
}

#body_content table td td,
#body_content table td th {
    padding: 11px 10px;
}

#body_content p,
#body_content ul,
#body_content ol,
#body_content h2,
#body_content h3 {
    color: <?php echo esc_attr( $text ); ?>;
    font-family: <?php echo $rendered_font; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
}

#body_content h2,
#body_content h3 {
    font-weight: 700;
    letter-spacing: -0.01em;
}

#body_content a {
    color: <?php echo esc_attr( $base ); ?>;
    text-decoration: none;
}

#body_content a:hover {
    color: #ff8f26;
}

#body_content .email-order-details {
    border-collapse: collapse;
    border: 1px solid <?php echo esc_attr( $border_color ); ?>;
    border-radius: 10px;
    overflow: hidden;
}

#body_content .email-order-details thead th {
    background: #f8fafc;
    color: #111827;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.03em;
    text-transform: uppercase;
}

#body_content .email-order-details tbody td,
#body_content .email-order-details tfoot th,
#body_content .email-order-details tfoot td {
    border-top: 1px solid <?php echo esc_attr( $border_color ); ?>;
}

#body_content .email-order-details .order-totals-total th,
#body_content .email-order-details .order-totals-total td {
    color: #111827;
    font-size: 18px;
    font-weight: 700;
}

#body_content td ul.wc-item-meta {
    font-size: 13px;
    list-style: none;
    margin: 10px 0 0;
    padding: 0;
}

#body_content td ul.wc-item-meta li,
#body_content td ul.wc-item-meta li p {
    color: <?php echo esc_attr( $muted ); ?>;
    margin: 0;
}

#body_content .wc-item-meta-label {
    color: #374151;
    font-weight: 600;
}

#body_content .email-order-addresses {
    border-top: 1px solid <?php echo esc_attr( $border_color ); ?>;
    margin-top: 20px;
    padding-top: 18px;
}

#body_content .email-additional-content {
    background: <?php echo esc_attr( $note_bg ); ?>;
    border-left: 4px solid <?php echo esc_attr( $base ); ?>;
    border-radius: 8px;
    color: <?php echo esc_attr( $note_text ); ?>;
    margin-top: 14px;
    padding: 14px 16px !important;
}

#body_content .email-additional-content p {
    color: <?php echo esc_attr( $note_text ); ?>;
    margin: 0;
}

#body_content .woocommerce-table--order-details tfoot tr:last-child th,
#body_content .woocommerce-table--order-details tfoot tr:last-child td {
    background: <?php echo esc_attr( $success_bg ); ?>;
    color: <?php echo esc_attr( $success_text ); ?>;
}

#template_footer td {
    padding: 0;
}

#template_footer #credit {
    border: 0;
    color: <?php echo esc_attr( $muted ); ?>;
    font-family: <?php echo $rendered_font; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
    font-size: 12px;
    line-height: 1.7;
    padding: 20px 24px 4px;
    text-align: center;
}

#template_footer #credit p {
    margin: 0 0 8px;
}

@media screen and (max-width: 640px) {
    #wrapper {
        padding: 14px 10px !important;
    }

    #header_wrapper {
        padding: 22px 20px 24px !important;
    }

    #template_header h1,
    #template_header h1 a {
        font-size: 24px !important;
    }

    #body_content table td {
        font-size: 14px !important;
        padding: 20px !important;
    }
}
