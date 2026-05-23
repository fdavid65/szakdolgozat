<?php
/**
 * Edit account form - Exkluziv3D Bootstrap layout
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_user = wp_get_current_user();

if ( ! $current_user ) {
    return;
}

// OTP-vel létrehozott fiókoknál az első jelszóbeállításnál nem kérünk jelenlegi jelszót.
$needs_password_setup = (bool) get_user_meta( $current_user->ID, 'ex3d_password_never_set', true );

/**
 * Before edit account form.
 */
do_action( 'woocommerce_before_edit_account_form' );
?>

<div class="account-profile-wrapper mb-5">
    <div class="card border-0 shadow-sm rounded-4 bg-white">
        <div class="card-body p-4 p-md-5">
            <h2 class="h3 fw-bold mb-4 d-flex align-items-center gap-2">
                <i class="bi bi-person-circle text-primary"></i>
                <?php esc_html_e( 'Profil', 'exkluziv3d-theme' ); ?>
            </h2>

            <form class="woocommerce-EditAccountForm edit-account" action="<?php echo esc_url( wc_get_endpoint_url( 'edit-account' ) ); ?>" method="post" <?php do_action( 'woocommerce_edit_account_form_tag' ); ?> >
                <?php do_action( 'woocommerce_edit_account_form_start' ); ?>

                <div class="billing-form-layout">
                    <section class="billing-section">
                        <h3 class="billing-section-title"><i class="bi bi-person-vcard"></i><?php esc_html_e( 'Személyes adatok', 'exkluziv3d-theme' ); ?></h3>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="account_last_name" class="form-label fw-bold small text-muted text-uppercase"><?php esc_html_e( 'Vezetéknév', 'exkluziv3d-theme' ); ?> <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-lg bg-light border-0" name="account_last_name" id="account_last_name" autocomplete="family-name" value="<?php echo esc_attr( $current_user->last_name ); ?>" required />
                            </div>

                            <div class="col-md-6">
                                <label for="account_first_name" class="form-label fw-bold small text-muted text-uppercase"><?php esc_html_e( 'Keresztnév', 'exkluziv3d-theme' ); ?> <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-lg bg-light border-0" name="account_first_name" id="account_first_name" autocomplete="given-name" value="<?php echo esc_attr( $current_user->first_name ); ?>" required />
                            </div>

                            <div class="col-md-6">
                                <label for="account_display_name" class="form-label fw-bold small text-muted text-uppercase"><?php esc_html_e( 'Megjelenítendő név', 'exkluziv3d-theme' ); ?></label>
                                <input type="text" class="form-control form-control-lg bg-light border-0" name="account_display_name" id="account_display_name" value="<?php echo esc_attr( $current_user->display_name ); ?>" />
                                <div class="form-text small text-muted mt-1">
                                    <?php esc_html_e( 'Így fog megjelenni a neved a fiókban és az értékelésekben.', 'exkluziv3d-theme' ); ?>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="account_email" class="form-label fw-bold small text-muted text-uppercase"><?php esc_html_e( 'E-mail cím', 'exkluziv3d-theme' ); ?> <span class="text-danger">*</span></label>
                                <input type="email" class="form-control form-control-lg bg-light border-0" name="account_email" id="account_email" autocomplete="email" value="<?php echo esc_attr( $current_user->user_email ); ?>" required />
                            </div>
                        </div>
                    </section>

                    <section class="billing-section mt-4">
                        <h3 class="billing-section-title"><i class="bi bi-shield-lock"></i>
                            <?php echo $needs_password_setup
                                ? esc_html__( 'Jelszó beállítása', 'exkluziv3d-theme' )
                                : esc_html__( 'Jelszó változtatás', 'exkluziv3d-theme' ); ?>
                        </h3>

                        <?php if ( $needs_password_setup ) : ?>
                            <p class="small text-muted mb-3"><?php esc_html_e( 'Még nem állítottál be jelszót ehhez a fiókhoz. Add meg az új jelszavad kétszer.', 'exkluziv3d-theme' ); ?></p>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="password_1" class="form-label fw-bold small text-muted text-uppercase"><?php esc_html_e( 'Jelszó', 'exkluziv3d-theme' ); ?> <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control form-control-lg bg-light border-0" name="password_1" id="password_1" autocomplete="new-password" required />
                                </div>

                                <div class="col-md-6">
                                    <label for="password_2" class="form-label fw-bold small text-muted text-uppercase"><?php esc_html_e( 'Jelszó megerősítése', 'exkluziv3d-theme' ); ?> <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control form-control-lg bg-light border-0" name="password_2" id="password_2" autocomplete="new-password" required />
                                </div>
                            </div>
                        <?php else : ?>
                            <p class="small text-muted mb-3"><?php esc_html_e( 'Ha nem szeretnél jelszót módosítani, hagyd üresen ezeket a mezőket.', 'exkluziv3d-theme' ); ?></p>

                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="password_current" class="form-label fw-bold small text-muted text-uppercase"><?php esc_html_e( 'Jelenlegi jelszó', 'exkluziv3d-theme' ); ?></label>
                                    <input type="password" class="form-control form-control-lg bg-light border-0" name="password_current" id="password_current" autocomplete="current-password" />
                                </div>

                                <div class="col-md-6">
                                    <label for="password_1" class="form-label fw-bold small text-muted text-uppercase"><?php esc_html_e( 'Új jelszó', 'exkluziv3d-theme' ); ?></label>
                                    <input type="password" class="form-control form-control-lg bg-light border-0" name="password_1" id="password_1" autocomplete="new-password" />
                                </div>

                                <div class="col-md-6">
                                    <label for="password_2" class="form-label fw-bold small text-muted text-uppercase"><?php esc_html_e( 'Új jelszó megerősítése', 'exkluziv3d-theme' ); ?></label>
                                    <input type="password" class="form-control form-control-lg bg-light border-0" name="password_2" id="password_2" autocomplete="new-password" />
                                </div>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>

                <?php do_action( 'woocommerce_edit_account_form' ); ?>

                <div class="d-flex justify-content-end mt-4">
                    <?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
                    <input type="hidden" name="action" value="save_account_details" />
                    <button type="submit" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold" name="save_account_details" value="<?php esc_attr_e( 'Változtatások mentése', 'exkluziv3d-theme' ); ?>">
                        <?php esc_html_e( 'Változtatások mentése', 'exkluziv3d-theme' ); ?>
                    </button>
                </div>

                <?php do_action( 'woocommerce_edit_account_form_end' ); ?>
            </form>
        </div>
    </div>
</div>

<?php
/**
 * After edit account form.
 */
do_action( 'woocommerce_after_edit_account_form' );
