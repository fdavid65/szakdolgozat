<?php
/**
 * Reset password form - modern Bootstrap layout
 *
 * URL példa: /fiokom/uj-jelszo/?show-reset-form=true&action=rp&key=...&login=...
 */

defined( 'ABSPATH' ) || exit;

wc_print_notices();

do_action( 'woocommerce_before_reset_password_form' );

// WooCommerce átadja a szükséges adatokat az $args tömbben (key, login).
$key   = isset( $args['key'] ) ? $args['key'] : '';
$login = isset( $args['login'] ) ? $args['login'] : '';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7 col-md-9">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white">
                <div class="card-body p-4 p-md-5">

                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center mb-3 rounded-circle" style="width: 72px; height: 72px; background-color: #F0F4FF;">
                            <i class="bi bi-shield-lock text-primary" style="font-size: 32px;"></i>
                        </div>
                        <h1 class="h4 fw-bold mb-2"><?php esc_html_e( 'Új jelszó beállítása', 'exkluziv3d-theme' ); ?></h1>
                        <p class="text-muted small mb-0"><?php esc_html_e( 'Adj meg egy biztonságos, új jelszót. Ügyelj arra, hogy ne használd más oldalakon is ugyanazt a jelszót.', 'exkluziv3d-theme' ); ?></p>
                    </div>

                    <form method="post" class="woocommerce-ResetPassword lost_reset_password">

                        <input type="hidden" name="reset_key" value="<?php echo esc_attr( $key ); ?>" />
                        <input type="hidden" name="reset_login" value="<?php echo esc_attr( $login ); ?>" />

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label for="password_1" class="form-label fw-bold small text-muted text-uppercase mb-1"><?php esc_html_e( 'Új jelszó', 'exkluziv3d-theme' ); ?> <span class="text-danger">*</span></label>
                                <input type="password" class="form-control form-control-lg" name="password_1" id="password_1" autocomplete="new-password" required />
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="password_2" class="form-label fw-bold small text-muted text-uppercase mb-1"><?php esc_html_e( 'Új jelszó megerősítése', 'exkluziv3d-theme' ); ?> <span class="text-danger">*</span></label>
                                <input type="password" class="form-control form-control-lg" name="password_2" id="password_2" autocomplete="new-password" required />
                            </div>
                        </div>

                        <?php
                        /**
                         * Hook: woocommerce_resetpassword_form.
                         */
                        do_action( 'woocommerce_resetpassword_form' );
                        ?>

                        <input type="hidden" name="wc_reset_password" value="true" />

                        <button type="submit" class="btn btn-primary btn-lg w-100 rounded-3 fw-bold mt-2" value="<?php esc_attr_e( 'Save', 'woocommerce' ); ?>">
                            <?php esc_html_e( 'Jelszó mentése', 'exkluziv3d-theme' ); ?>
                        </button>

                        <?php wp_nonce_field( 'reset_password', 'woocommerce-reset-password-nonce' ); ?>

                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php
do_action( 'woocommerce_after_reset_password_form' );
