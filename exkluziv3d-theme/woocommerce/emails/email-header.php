<?php
/**
 * Email Header
 *
 * Theme override for WooCommerce email header.
 *
 * @package Exkluziv3D_Theme
 * @version 10.4.0
 */

use Automattic\WooCommerce\Utilities\FeaturesUtil;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$email_improvements_enabled = FeaturesUtil::feature_is_enabled( 'email_improvements' );
$store_name                 = $store_name ?? get_bloginfo( 'name', 'display' );

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=<?php bloginfo( 'charset' ); ?>" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title><?php echo esc_html( $store_name ); ?></title>
</head>
<body <?php echo is_rtl() ? 'rightmargin' : 'leftmargin'; ?>="0" marginwidth="0" topmargin="0" marginheight="0" offset="0">
<table width="100%" id="outer_wrapper" role="presentation">
    <tr>
        <td></td>
        <td width="600">
            <div id="wrapper" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
                <table border="0" cellpadding="0" cellspacing="0" height="100%" width="100%" id="inner_wrapper" role="presentation">
                    <tr>
                        <td align="center" valign="top">
                            <?php
                            $img = get_option( 'woocommerce_email_header_image' );

                            if ( apply_filters( 'woocommerce_is_email_preview', false ) ) {
                                $img_transient = get_transient( 'woocommerce_email_header_image' );
                                $img           = false !== $img_transient ? $img_transient : $img;
                            }
                            ?>
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
                                <tr>
                                    <td id="template_header_image">
                                        <?php if ( $img ) : ?>
                                            <p style="margin-top:0;"><img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $store_name ); ?>" /></p>
                                        <?php else : ?>
                                            <p class="email-logo-text">Exkluziv<span class="email-logo-accent">3D</span></p>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>

                            <table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_container" role="presentation">
                                <tr>
                                    <td align="center" valign="top">
                                        <table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_header" role="presentation">
                                            <tr>
                                                <td id="header_wrapper">
                                                    <?php if ( $email_improvements_enabled ) : ?>
                                                        <p class="email-kicker"><?php echo esc_html( $store_name ); ?></p>
                                                    <?php endif; ?>
                                                    <h1><?php echo esc_html( $email_heading ); ?></h1>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td align="center" valign="top">
                                        <table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_body" role="presentation">
                                            <tr>
                                                <td valign="top" id="body_content">
                                                    <table border="0" cellpadding="20" cellspacing="0" width="100%" role="presentation">
                                                        <tr>
                                                            <td valign="top" id="body_content_inner_cell">
                                                                <div id="body_content_inner">
