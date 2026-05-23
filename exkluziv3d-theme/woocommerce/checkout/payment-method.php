<?php
/**
 * Individual Payment Method Template (Custom + Payment Box)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$method_note       = '';
$method_note_class = '';
if ( 'bacs' === $gateway->id ) {
	$method_note       = __( 'Ingyenes', 'exkluziv3d-theme' );
	$method_note_class = 'is-free';
} elseif ( 'cod' === $gateway->id ) {
	$cod_fee = 500;
	if ( function_exists( 'ex3d_kvikk_get_settings' ) ) {
		$kvikk_settings = ex3d_kvikk_get_settings();
		if ( isset( $kvikk_settings['cod_fee'] ) && '' !== $kvikk_settings['cod_fee'] ) {
			$cod_fee = (float) $kvikk_settings['cod_fee'];
		}
	}

	if ( $cod_fee > 0 ) {
		$method_note       = sprintf( __( '+%s Ft kezelési költség', 'exkluziv3d-theme' ), number_format_i18n( $cod_fee ) );
		$method_note_class = 'is-fee';
	} else {
		$method_note       = __( 'Ingyenes', 'exkluziv3d-theme' );
		$method_note_class = 'is-free';
	}
}

$method_description = trim( wp_strip_all_tags( (string) $gateway->get_description() ) );
?>

<li class="wc_payment_method payment_method_<?php echo esc_attr( $gateway->id ); ?> mb-3">
	<input
		id="payment_method_<?php echo esc_attr( $gateway->id ); ?>"
		type="radio"
		class="input-radio d-none"
		name="payment_method"
		value="<?php echo esc_attr( $gateway->id ); ?>"
		<?php checked( $gateway->chosen, true ); ?>
		data-order_button_text="<?php echo esc_attr( $gateway->order_button_text ); ?>"
	/>

	<label for="payment_method_<?php echo esc_attr( $gateway->id ); ?>" class="payment-card-label d-flex align-items-center p-3 rounded-4 border bg-white cursor-pointer transition-all">
		<div class="method-check-icon me-3">
			<i class="bi bi-circle text-muted fs-4"></i>
			<i class="bi bi-check-circle-fill text-primary fs-4 d-none"></i>
		</div>

		<div class="method-info flex-grow-1">
			<div class="payment-method-head d-flex align-items-start justify-content-between gap-2 flex-wrap">
				<div class="fw-bold text-dark d-flex align-items-center gap-2 flex-wrap">
					<?php echo wp_kses_post( $gateway->get_title() ); ?>
					<?php echo wp_kses_post( $gateway->get_icon() ); ?>
				</div>
				<?php if ( '' !== $method_note ) : ?>
					<span class="payment-method-cost <?php echo esc_attr( $method_note_class ); ?>"><?php echo esc_html( $method_note ); ?></span>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $method_description ) : ?>
				<div class="payment-desc-short small text-muted mt-1"><?php echo esc_html( $method_description ); ?></div>
			<?php endif; ?>
		</div>
	</label>

	<?php
	// Csak akkor jelenítjük meg a payment_box-ot, ha a gateway valódi mezőket tartalmaz (pl. bankkártya iframe)
	if ( $gateway->has_fields() ) :
		?>
		<div class="payment_box payment_method_<?php echo esc_attr( $gateway->id ); ?>" <?php if ( ! $gateway->chosen ) : ?>style="display:none;"<?php endif; ?>>
			<?php
			// a description-t a payment_fields() általában kezeli, de WC core is így csinálja
			$gateway->payment_fields();
			?>
		</div>
	<?php endif; ?>
</li>
