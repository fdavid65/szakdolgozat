<?php
/**
 * Lost password form - Modern Layout
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_lost_password_form' );
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white">
                <div class="card-body p-4 p-md-5">
                    
                    <div class="text-center mb-4">
                        <div class="bg-light d-inline-block p-3 rounded-circle mb-3">
                            <i class="bi bi-key text-primary display-6"></i>
                        </div>
                        <h1 class="h3 fw-bold"><?php esc_html_e( 'Elfelejtett jelszó?', 'woocommerce' ); ?></h1>
                        <p class="text-muted small mt-2">
                            <?php echo apply_filters( 'woocommerce_lost_password_message', esc_html__( 'Add meg a felhasználónevedet vagy az e-mail címedet. Küldünk egy hivatkozást, amivel új jelszót hozhatsz létre.', 'woocommerce' ) ); ?>
                        </p>
                    </div>

                    <form method="post" class="woocommerce-ResetPassword lost_reset_password">

                        <div class="form-floating mb-4">
                            <input class="form-control bg-light border-0" type="text" name="user_login" id="user_login" autocomplete="username" placeholder="Email" required />
                            <label for="user_login"><?php esc_html_e( 'Felhasználónév vagy e-mail cím', 'woocommerce' ); ?></label>
                        </div>

                        <?php do_action( 'woocommerce_lostpassword_form' ); ?>

                        <input type="hidden" name="wc_reset_password" value="true" />
                        
                        <button type="submit" class="btn btn-primary btn-lg w-100 py-3 rounded-3 fw-bold shadow" value="<?php esc_attr_e( 'Reset password', 'woocommerce' ); ?>">
                            <?php esc_html_e( 'Új jelszó igénylése', 'woocommerce' ); ?>
                        </button>

                        <?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>

                    </form>

                    <div class="text-center mt-4">
                        <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="text-decoration-none text-muted small hover-primary">
                            <i class="bi bi-arrow-left me-1"></i> Vissza a bejelentkezéshez
                        </a>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<?php
do_action( 'woocommerce_after_lost_password_form' );