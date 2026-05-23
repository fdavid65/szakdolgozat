<?php
/**
 * Lost password wrapper - custom layout for request + confirmation
 */

defined( 'ABSPATH' ) || exit;

// Ha már elküldtük a reset linket, csak egy szép visszajelző kártyát mutatunk.
$reset_link_sent = isset( $_GET['reset-link-sent'] );

if ( $reset_link_sent ) :
    do_action( 'woocommerce_before_lost_password_form' );
    ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="bg-success-subtle d-inline-flex align-items-center justify-content-center p-3 rounded-circle mb-3">
                                <i class="bi bi-envelope-check text-success display-6"></i>
                            </div>
                            <h1 class="h4 fw-bold mb-2"><?php esc_html_e( 'Jelszó emlékeztető elküldve', 'exkluziv3d-theme' ); ?></h1>
                            <p class="text-muted small mb-0">
                                <?php esc_html_e( 'Egy jelszó emlékeztető e-mailt küldtünk a fiókodhoz tartozó címre. Pár percen belül meg kell érkeznie. Ha nem találod, nézd meg a spam / promóciók mappát is.', 'exkluziv3d-theme' ); ?>
                            </p>
                        </div>

                        <div class="d-flex flex-column flex-md-row gap-2">
                            <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="btn btn-primary btn-lg w-100 rounded-3 fw-bold">
                                <?php esc_html_e( 'Vissza a bejelentkezéshez', 'exkluziv3d-theme' ); ?>
                            </a>
                            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-outline-secondary btn-lg w-100 rounded-3 fw-bold">
                                <?php esc_html_e( 'Vissza a kezdőlapra', 'exkluziv3d-theme' ); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
    do_action( 'woocommerce_after_lost_password_form' );

else :
    // Alapeset: a meglévő modern űrlap sablont használjuk, a Woo értesítéseivel együtt.
    wc_print_notices();
    wc_get_template( 'myaccount/form-lost-password.php' );
endif;
