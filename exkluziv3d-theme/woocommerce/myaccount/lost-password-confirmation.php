<?php
/**
 * Lost password confirmation - custom layout
 */

defined( 'ABSPATH' ) || exit;

?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center mb-3 rounded-circle" style="width: 72px; height: 72px; background-color: #E5F8EB;">
                            <i class="bi bi-envelope-check text-success" style="font-size: 32px;"></i>
                        </div>
                        <h1 class="h4 fw-bold mb-2"><?php esc_html_e( 'Jelszó emlékeztető elküldve', 'exkluziv3d-theme' ); ?></h1>
                        <p class="text-muted small mb-0">
                            <?php esc_html_e( 'Egy jelszó emlékeztető e-mailt küldtünk a felhasználói fiókodhoz tartozó e-mail címre. Előfordulhat, hogy pár perc is kell, mire megérkezik. Újabb jelszó-helyreállítást csak akkor indíts, ha legalább 10 percet vártál, és ellenőrizted a spam / promóciók mappát is.', 'exkluziv3d-theme' ); ?>
                        </p>
                    </div>

                    <div class="d-flex flex-column gap-2 mt-4">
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
