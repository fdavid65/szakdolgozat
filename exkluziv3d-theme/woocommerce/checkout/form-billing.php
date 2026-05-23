<?php
/**
 * Checkout billing form - Fully Custom Bootstrap Layout
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="woocommerce-billing-fields">


	<?php do_action( 'woocommerce_before_checkout_billing_form', $checkout ); ?>

	<div class="woocommerce-billing-fields__field-wrapper">
		<div class="billing-form-layout">
            <section class="billing-section">
                <h3 class="billing-section-title"><i class="bi bi-person-vcard"></i>Személyes adatok</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="billing_first_name" class="form-label fw-bold small text-muted text-uppercase">Vezetéknév <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg bg-light border-0" name="billing_first_name" id="billing_first_name" value="<?php echo esc_attr( $checkout->get_value( 'billing_first_name' ) ); ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="billing_last_name" class="form-label fw-bold small text-muted text-uppercase">Keresztnév <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg bg-light border-0" name="billing_last_name" id="billing_last_name" value="<?php echo esc_attr( $checkout->get_value( 'billing_last_name' ) ); ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="billing_phone" class="form-label fw-bold small text-muted text-uppercase">Telefonszám <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control form-control-lg bg-light border-0" name="billing_phone" id="billing_phone" value="<?php echo esc_attr( $checkout->get_value( 'billing_phone' ) ); ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="billing_email" class="form-label fw-bold small text-muted text-uppercase">E-mail cím <span class="text-danger">*</span></label>
                        <input type="email" class="form-control form-control-lg bg-light border-0" name="billing_email" id="billing_email" value="<?php echo esc_attr( $checkout->get_value( 'billing_email' ) ); ?>" required>
                    </div>
                </div>
            </section>

            <section class="billing-section">
                <h3 class="billing-section-title"><i class="bi bi-geo-alt"></i>Számlázási cím</h3>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-bold small text-muted text-uppercase">Ország</label>
                        <input type="text" class="form-control form-control-lg bg-white border" value="Magyarország" readonly disabled>
                        <input type="hidden" name="billing_country" id="billing_country" value="HU">
                    </div>

                    <div class="col-md-6">
                        <label for="billing_postcode" class="form-label fw-bold small text-muted text-uppercase">Irányítószám <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg bg-light border-0" name="billing_postcode" id="billing_postcode" value="<?php echo esc_attr( $checkout->get_value( 'billing_postcode' ) ); ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="billing_city" class="form-label fw-bold small text-muted text-uppercase">Település <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg bg-light border-0" name="billing_city" id="billing_city" value="<?php echo esc_attr( $checkout->get_value( 'billing_city' ) ); ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="billing_address_1" class="form-label fw-bold small text-muted text-uppercase">Cím első sora <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg bg-light border-0 mb-2" name="billing_address_1" id="billing_address_1" value="<?php echo esc_attr( $checkout->get_value( 'billing_address_1' ) ); ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="billing_address_2" class="form-label fw-bold small text-muted text-uppercase">Cím második sora</label>
                        <input type="text" class="form-control form-control-lg bg-light border-0" name="billing_address_2" id="billing_address_2" value="<?php echo esc_attr( $checkout->get_value( 'billing_address_2' ) ); ?>">
                    </div>
                </div>
            </section>

		</div>
	</div>

	<?php do_action( 'woocommerce_after_checkout_billing_form', $checkout ); ?>
</div>

<!-- MEGJEGYZÉS RÉSZ (Áthelyezve ide a tisztaságért) -->
<div class="woocommerce-additional-fields">
    <div class="woocommerce-additional-fields__field-wrapper billing-section billing-section-note">
        <h3 class="billing-section-title"><i class="bi bi-chat-left-text"></i>Rendelés megjegyzés</h3>
        <label for="order_comments" class="form-label fw-bold small text-muted text-uppercase">Megjegyzés</label>
        <textarea name="order_comments" class="form-control bg-light border-0" id="order_comments" rows="4"><?php echo esc_textarea( $checkout->get_value( 'order_comments' ) ?? '' ); ?></textarea>
    </div>
</div>