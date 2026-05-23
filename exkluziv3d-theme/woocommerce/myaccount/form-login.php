<?php
/**
 * Login Form - Modern Card Layout
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Speciális eset: rendelés kifizetése oldal vendégként (pay_for_order).
// Ilyenkor nem akarunk teljes login/regisztrációs űrlapot mutatni, csak egy "Belépés" gombot,
// ami a globális OTP/jelszó belépés modalt nyitja meg.
if ( function_exists( 'is_checkout' ) && function_exists( 'is_wc_endpoint_url' )
    && is_checkout() && is_wc_endpoint_url( 'order-pay' ) && ! is_user_logged_in() ) :

    do_action( 'woocommerce_before_customer_login_form' ); ?>

    <div class="container py-5" id="customer_login">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white">
                    <div class="card-body p-4 p-md-5 text-center">
                        <h2 class="h4 fw-bold mb-3"><?php esc_html_e( 'A fizetés folytatásához be kell jelentkezned.', 'exkluziv3d-theme' ); ?></h2>
                        <p class="text-muted mb-4"><?php esc_html_e( 'Lépj be a fiókodba, hogy biztonságosan folytathasd a rendelés kifizetését.', 'exkluziv3d-theme' ); ?></p>
                        <button type="button" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold" id="ex3d-open-otp-modal-account">
                            <?php esc_html_e( 'Belépés', 'exkluziv3d-theme' ); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php do_action( 'woocommerce_after_customer_login_form' );
    return;
endif;

do_action( 'woocommerce_before_customer_login_form' ); ?>

<div class="container py-5" id="customer_login">
    
    <div class="row mb-5 text-center">
        <div class="col-12">
            <h1 class="fw-bold display-5"><?php esc_html_e( 'Fiókom', 'woocommerce' ); ?></h1>
            <p class="text-muted">Jelentkezz be a korábbi rendeléseid megtekintéséhez.</p>
        </div>
    </div>

    <?php if ( 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) : ?>
    <div class="row g-5 justify-content-center" id="customer_login">
        <div class="col-lg-5">
    <?php else : ?>
    <div class="row justify-content-center">
        <div class="col-lg-6">
    <?php endif; ?>

            <!-- BELÉPÉS KÁRTYA -->
			<div class="card border-0 shadow-lg rounded-4 overflow-hidden h-100 bg-white">
                <div class="card-body p-4 p-md-5">
                    <h2 class="h3 fw-bold mb-3 d-flex align-items-center gap-2">
                        <i class="bi bi-box-arrow-in-right text-primary"></i>
                        <?php esc_html_e( 'Belépés', 'woocommerce' ); ?>
                    </h2>

                    <?php if ( ! is_user_logged_in() ) : ?>
                        <div class="alert alert-light border rounded-3 small mb-4">
                            <p class="mb-2">
                                <?php esc_html_e( 'Beléphetsz jelszóval, vagy kérhetsz egy egyszer használatos belépési kódot.', 'exkluziv3d-theme' ); ?>
                            </p>
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="ex3d-open-otp-modal-account">
                                <?php esc_html_e( 'Belépés kóddal', 'exkluziv3d-theme' ); ?>
                            </button>
                        </div>
                    <?php endif; ?>

                    <form class="woocommerce-form woocommerce-form-login login" method="post">
                        <?php do_action( 'woocommerce_login_form_start' ); ?>

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control bg-light border-0" name="username" id="username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" placeholder="Email" required />
                            <label for="username"><?php esc_html_e( 'Felhasználónév vagy e-mail cím', 'woocommerce' ); ?> <span class="required">*</span></label>
                        </div>

                        <div class="form-floating mb-3 position-relative">
                            <input class="form-control bg-light border-0" type="password" name="password" id="password" autocomplete="current-password" placeholder="Jelszó" required />
                            <label for="password"><?php esc_html_e( 'Jelszó', 'woocommerce' ); ?> <span class="required">*</span></label>
                        </div>

                        <?php do_action( 'woocommerce_login_form' ); ?>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <label class="form-check small text-muted cursor-pointer">
                                <input class="form-check-input" name="rememberme" type="checkbox" id="rememberme" value="forever" /> 
                                <span><?php esc_html_e( 'Emlékezz rám', 'woocommerce' ); ?></span>
                            </label>
                            <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" class="small text-decoration-none text-primary fw-medium">
                                <?php esc_html_e( 'Elfelejtett jelszó?', 'woocommerce' ); ?>
                            </a>
                        </div>

                        <?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
                        <button type="submit" class="btn btn-primary btn-lg w-100 py-3 rounded-3 fw-bold shadow" name="login" value="<?php esc_attr_e( 'Log in', 'woocommerce' ); ?>">
                            <?php esc_html_e( 'Belépés', 'woocommerce' ); ?>
                        </button>

                        <?php do_action( 'woocommerce_login_form_end' ); ?>
                    </form>
                </div>
			</div>
		</div>

		<?php if ( 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) : ?>
		<div class="col-lg-5">
            <!-- REGISZTRÁCIÓ KÁRTYA -->
			<div class="card border-0 shadow-lg rounded-4 overflow-hidden h-100 bg-white">
                <div class="card-body p-4 p-md-5">
                    <h2 class="h3 fw-bold mb-4 d-flex align-items-center gap-2">
                        <i class="bi bi-person-plus text-primary"></i>
                        <?php esc_html_e( 'Regisztráció', 'woocommerce' ); ?>
                    </h2>

                    <form method="post" class="woocommerce-form woocommerce-form-register register" <?php do_action( 'woocommerce_register_form_tag' ); ?> >
                        <?php do_action( 'woocommerce_register_form_start' ); ?>

                        <?php if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) : ?>
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control bg-light border-0" name="username" id="reg_username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" placeholder="Felhasználónév" required />
                                <label for="reg_username"><?php esc_html_e( 'Felhasználónév', 'woocommerce' ); ?> <span class="required">*</span></label>
                            </div>
                        <?php endif; ?>

                        <div class="form-floating mb-3">
                            <input type="email" class="form-control bg-light border-0" name="email" id="reg_email" autocomplete="email" value="<?php echo ( ! empty( $_POST['email'] ) ) ? esc_attr( wp_unslash( $_POST['email'] ) ) : ''; ?>" placeholder="Email" required />
                            <label for="reg_email"><?php esc_html_e( 'E-mail cím', 'woocommerce' ); ?> <span class="required">*</span></label>
                        </div>

                        <?php if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>
                            <div class="form-floating mb-3">
                                <input type="password" class="form-control bg-light border-0" name="password" id="reg_password" autocomplete="new-password" placeholder="Jelszó" required />
                                <label for="reg_password"><?php esc_html_e( 'Jelszó', 'woocommerce' ); ?> <span class="required">*</span></label>
                            </div>
                        <?php else : ?>
                            <p class="small text-muted mb-4"><?php esc_html_e( 'A jelszót az e-mail címedre fogjuk elküldeni.', 'woocommerce' ); ?></p>
                        <?php endif; ?>

                        <?php do_action( 'woocommerce_register_form' ); ?>

                        <div class="small text-muted mb-4">
                            <?php printf( 'A személyes adataidat a <a href="%s" class="text-primary text-decoration-none fw-bold" target="_blank">adatkezelési tájékoztatónkban</a> leírtak szerint kezeljük.', esc_url( get_privacy_policy_url() ) ); ?>
                        </div>

                        <?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
                        <button type="submit" class="btn btn-outline-primary btn-lg w-100 py-3 rounded-3 fw-bold" name="register" value="<?php esc_attr_e( 'Register', 'woocommerce' ); ?>">
                            <?php esc_html_e( 'Regisztráció', 'woocommerce' ); ?>
                        </button>

                        <?php do_action( 'woocommerce_register_form_end' ); ?>
                    </form>
                </div>
			</div>
		</div>
		<?php endif; ?>

	</div>
</div>

<?php do_action( 'woocommerce_after_customer_login_form' ); ?>