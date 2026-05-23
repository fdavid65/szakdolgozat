<?php
/**
 * Checkout terms and conditions area (customized for Exkluziv3D).
 *
 * Keeps only privacy notice + checkbox link, without rendering full terms content box.
 *
 * @package WooCommerce\Templates
 * @version 3.4.0
 */

defined( 'ABSPATH' ) || exit;

if ( apply_filters( 'woocommerce_checkout_show_terms', true ) && function_exists( 'wc_terms_and_conditions_checkbox_enabled' ) ) {
	do_action( 'woocommerce_checkout_before_terms_and_conditions' );
	?>
	<div class="woocommerce-terms-and-conditions-wrapper mt-4">
		<?php if ( function_exists( 'wc_checkout_privacy_policy_text' ) ) : ?>
			<div class="alert alert-light border rounded-3 small mb-3">
				<?php wc_checkout_privacy_policy_text(); ?>
			</div>
		<?php endif; ?>

		<?php if ( wc_terms_and_conditions_checkbox_enabled() ) : ?>
			<div class="form-check mb-3 d-flex align-items-center gap-2">
				<input type="checkbox" class="form-check-input mt-0" name="terms" <?php checked( ! empty( $_POST['terms'] ), true ); // csak beküldés után maradjon meg a pipa ?> id="terms" />
				<label class="form-check-label small mb-0" for="terms">
					<span class="woocommerce-terms-and-conditions-checkbox-text"><?php wc_terms_and_conditions_checkbox_text(); ?></span>
					<span class="text-danger">*</span>
				</label>
			</div>
			<input type="hidden" name="terms-field" value="1" />
		<?php endif; ?>
	</div>
	<?php
	do_action( 'woocommerce_checkout_after_terms_and_conditions' );
}
