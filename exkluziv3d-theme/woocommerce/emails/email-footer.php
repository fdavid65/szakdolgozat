<?php
/**
 * Email Footer
 *
 * Theme override for WooCommerce email footer.
 *
 * @package Exkluziv3D_Theme
 * @version 10.4.0
 */

defined( 'ABSPATH' ) || exit;

$email = $email ?? null;

?>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" valign="top">
                            <table border="0" cellpadding="10" cellspacing="0" width="100%" id="template_footer" role="presentation">
                                <tr>
                                    <td valign="top">
                                        <table border="0" cellpadding="10" cellspacing="0" width="100%" role="presentation">
                                            <tr>
                                                <td colspan="2" valign="middle" id="credit">
                                                    <?php
                                                    $email_footer_text = get_option( 'woocommerce_email_footer_text' );

                                                    if ( apply_filters( 'woocommerce_is_email_preview', false ) ) {
                                                        $text_transient    = get_transient( 'woocommerce_email_footer_text' );
                                                        $email_footer_text = false !== $text_transient ? $text_transient : $email_footer_text;
                                                    }

                                                    echo wp_kses_post(
                                                        wpautop(
                                                            wptexturize(
                                                                apply_filters( 'woocommerce_email_footer_text', $email_footer_text, $email )
                                                            )
                                                        )
                                                    );
                                                    ?>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>
        </td>
        <td></td>
    </tr>
</table>
</body>
</html>
