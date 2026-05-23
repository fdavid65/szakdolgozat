<?php
/**
 * My Addresses - Card Layout
 */

defined( 'ABSPATH' ) || exit;

$customer_id = get_current_user_id();

// Címek lekérése
$get_addresses = apply_filters(
    'woocommerce_my_account_get_addresses',
    array(
        'billing'  => __( 'Billing address', 'woocommerce' ),
        'shipping' => __( 'Shipping address', 'woocommerce' ),
    ),
    $customer_id
);
?>

<p class="text-muted mb-4">
    <?php echo apply_filters( 'woocommerce_my_account_my_address_description', esc_html__( 'Az alábbi címek lesznek alapértelmezettként használva fizetéskor.', 'woocommerce' ) ); ?>
</p>

<div class="row g-4">
    <?php foreach ( $get_addresses as $name => $address_title ) : ?>
        <?php
            $address = wc_get_account_formatted_address( $name );
        ?>

        <div class="col-md-6 woocommerce-Address">
            <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                <!-- Kártya fejléce címmel és gombbal -->
                <div class="card-header bg-transparent border-bottom p-4 d-flex justify-content-between align-items-center">
                    <h3 class="h5 mb-0 fw-bold"><?php echo esc_html( $address_title ); ?></h3>
                    <a href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address', $name ) ); ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 edit">
                        <i class="bi bi-pencil-square me-1"></i>
                        <?php echo $address ? esc_html__( 'Szerkesztés', 'woocommerce' ) : esc_html__( 'Hozzáadás', 'woocommerce' ); ?>
                    </a>
                </div>
                <!-- Kártya tartalma (a cím) -->
                <div class="card-body p-4">
                    <address class="mb-0 fs-6 lh-lg text-muted" style="font-style: normal;">
                        <?php
                            echo $address ? wp_kses_post( $address ) : esc_html_e( 'Nincs még beállítva ilyen típusú cím.', 'woocommerce' );
                        ?>
                    </address>
                </div>
            </div>
        </div>

    <?php endforeach; ?>
</div>