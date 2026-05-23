<?php
/**
 * Globális OTP / jelszavas belépés modal
 *
 * Megjelenik minden oldalon kijelentkezett felhasználóknak,
 * a header ikon és a checkout 1. lépés is ezt használja.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( is_user_logged_in() ) {
    return;
}
?>

<div class="modal fade" id="ex3d-otp-checkout-modal" tabindex="-1" aria-labelledby="ex3d-otp-checkout-modal-label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="ex3d-otp-checkout-modal-label"><?php esc_html_e( 'Gyors belépés kóddal', 'exkluziv3d-theme' ); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Bezárás"></button>
            </div>
            <div class="modal-body pt-2" id="ex3d-otp-checkout-box">
                <div id="ex3d-otp-view">
                    <p class="text-muted small mb-3"><?php esc_html_e( 'Add meg az email címedet, elküldünk egy 6 jegyű kódot. Ha még nincs fiókod, a belépés közben automatikusan létrehozzuk.', 'exkluziv3d-theme' ); ?></p>

                    <div class="row g-2 align-items-end mb-2" id="ex3d-otp-email-row">
                        <div class="col-12">
                            <label for="ex3d-otp-email" class="form-label fw-bold small text-muted text-uppercase mb-1"><?php esc_html_e( 'Email cím', 'exkluziv3d-theme' ); ?></label>
                            <input type="email" class="form-control form-control-lg" id="ex3d-otp-email" autocomplete="email">
                        </div>
                    </div>

                    <button type="button" class="btn btn-primary btn-lg w-100 rounded-3 fw-bold mb-3" id="ex3d-otp-send">
                        <?php esc_html_e( 'Kód küldése', 'exkluziv3d-theme' ); ?>
                    </button>

                    <div id="ex3d-otp-code-wrapper" class="mt-2 d-none">
                        <p class="small text-muted mb-2"><?php esc_html_e( 'A kódot az alábbi email címre küldtük:', 'exkluziv3d-theme' ); ?> <strong id="ex3d-otp-email-display"></strong></p>
                        <input type="hidden" id="ex3d-otp-code" value="" />
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="d-flex gap-2 flex-grow-1">
                                <?php for ( $i = 0; $i < 6; $i++ ) : ?>
                                    <input type="text" class="form-control text-center ex3d-otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" />
                                <?php endfor; ?>
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle d-none" id="ex3d-otp-resend" data-bs-toggle="tooltip" data-bs-placement="bottom" title="<?php esc_attr_e( 'Kód újraküldése', 'exkluziv3d-theme' ); ?>">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                        </div>
                    </div>

                    <div id="ex3d-otp-consent-wrap" class="mt-3 d-none">
                        <div class="alert alert-light border rounded-3 small mb-0">
                            <p class="mb-2"><?php esc_html_e( 'Ha még nincs fiókod, ezzel a belépéssel vásárlói fiókot hozunk létre számodra.', 'exkluziv3d-theme' ); ?></p>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="1" id="ex3d-otp-consent">
                                <label class="form-check-label" for="ex3d-otp-consent">
                                    <?php
                                    printf(
                                        /* translators: %s: adatkezelési tájékoztató linkje */
                                        esc_html__( 'Elfogadom az %s leírtakat, és kérem a fiók létrehozását.', 'exkluziv3d-theme' ),
                                        sprintf(
                                            '<a href="%1$s" target="_blank" class="text-primary text-decoration-none">%2$s</a>',
                                            esc_url( home_url( '/adatkezelesi-tajekoztato/' ) ),
                                            esc_html__( 'adatkezelési tájékoztatóban', 'exkluziv3d-theme' )
                                        )
                                    );
                                    ?>
                                </label>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-primary btn-lg w-100 rounded-3 fw-bold mt-3 d-none" id="ex3d-otp-verify" disabled>
                        <?php esc_html_e( 'Belépés', 'exkluziv3d-theme' ); ?>
                    </button>

                    <div class="mt-2 small" id="ex3d-otp-message" aria-live="polite"></div>

                    <div class="mt-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" id="ex3d-otp-guest-continue"><?php esc_html_e( 'Vendégként vásárolok', 'exkluziv3d-theme' ); ?></button>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-primary" id="ex3d-switch-to-password"><?php esc_html_e( 'Inkább jelszóval jelentkezem be', 'exkluziv3d-theme' ); ?></button>
                    </div>
                </div>

                <div id="ex3d-password-view" class="d-none">
                    <p class="text-muted small mb-3"><?php esc_html_e( 'Lépj be a jelszavaddal. Ha még sosem állítottál be jelszót, használd az "Elfelejtett jelszó" linket.', 'exkluziv3d-theme' ); ?></p>

                    <div class="mb-3">
                        <label for="ex3d-password-login" class="form-label fw-bold small text-muted text-uppercase mb-1"><?php esc_html_e( 'Email cím vagy felhasználónév', 'exkluziv3d-theme' ); ?></label>
                        <input type="text" class="form-control form-control-lg" id="ex3d-password-login" autocomplete="username">
                    </div>
                    <div class="mb-3">
                        <label for="ex3d-password-field" class="form-label fw-bold small text-muted text-uppercase mb-1"><?php esc_html_e( 'Jelszó', 'exkluziv3d-theme' ); ?></label>
                        <input type="password" class="form-control form-control-lg" id="ex3d-password-field" autocomplete="current-password">
                    </div>
                    <button type="button" class="btn btn-primary btn-lg w-100 rounded-3 fw-bold mb-2" id="ex3d-password-login-btn"><?php esc_html_e( 'Belépés', 'exkluziv3d-theme' ); ?></button>

                    <div class="d-flex justify-content-between align-items-center small">
                        <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" target="_blank" class="text-decoration-none"><?php esc_html_e( 'Elfelejtett jelszó?', 'exkluziv3d-theme' ); ?></a>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-primary" id="ex3d-switch-to-otp"><?php esc_html_e( 'Jelszó nélkül jelentkezem be', 'exkluziv3d-theme' ); ?></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
