<?php
/**
 * Thankyou page - Modern Bootstrap Layout
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <?php if ( $order ) : ?>

                <?php if ( $order->has_status( 'failed' ) ) : ?>

                    <!-- SIKERTELEN FIZETÉS -->
                    <div class="card border-0 shadow-sm rounded-3 text-center p-5 mb-5 bg-white">
                        <div class="mb-4 text-danger">
                            <i class="bi bi-x-circle-fill" style="font-size: 5rem;"></i>
                        </div>
                        <h1 class="h2 fw-bold text-danger mb-3"><?php esc_html_e( 'A fizetés sikertelen volt', 'woocommerce' ); ?></h1>
                        <p class="lead text-muted mb-4">
                            <?php esc_html_e( 'Sajnos probléma merült fel a fizetés során. Kérjük, próbáld újra, vagy válassz másik fizetési módot.', 'woocommerce' ); ?>
                        </p>
                        
                        <div class="d-flex justify-content-center gap-3">
                            <a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>" class="btn btn-primary btn-lg px-4">
                                <?php esc_html_e( 'Fizetés újra', 'woocommerce' ); ?>
                            </a>
                            <?php if ( is_user_logged_in() ) : ?>
                                <a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="btn btn-outline-secondary btn-lg px-4">
                                    <?php esc_html_e( 'Fiókom', 'woocommerce' ); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php else : ?>

                    <!-- SIKERES RENDELÉS -->
                    <div class="card border-0 shadow-sm rounded-3 text-center p-5 mb-5 bg-white">
                        <div class="mb-4 text-success">
                            <i class="bi bi-check-circle-fill" style="font-size: 5rem;"></i>
                        </div>
                        <h1 class="h2 fw-bold text-success mb-3"><?php esc_html_e( 'Köszönjük a rendelést!', 'woocommerce' ); ?></h1>
                        <p class="lead text-muted mb-4">
                            <?php echo apply_filters( 'woocommerce_thankyou_order_received_text', esc_html__( 'A rendelésedet megkaptuk és feldolgozás alatt áll.', 'woocommerce' ), $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </p>
                        
                        <!-- Rendelés alap adatok (Sáv) -->
                        <div class="row g-3 justify-content-center mt-2 border-top pt-4">
                            <div class="col-md-3 col-6">
                                <div class="text-uppercase small text-muted fw-bold mb-1"><?php esc_html_e( 'Rendelésszám', 'woocommerce' ); ?></div>
                                <div class="fw-bold fs-5 text-dark">#<?php echo $order->get_order_number(); ?></div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="text-uppercase small text-muted fw-bold mb-1"><?php esc_html_e( 'Dátum', 'woocommerce' ); ?></div>
                                <div class="fw-bold fs-5 text-dark"><?php echo wc_format_datetime( $order->get_date_created() ); ?></div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="text-uppercase small text-muted fw-bold mb-1"><?php esc_html_e( 'Végösszeg', 'woocommerce' ); ?></div>
                                <div class="fw-bold fs-5 text-primary"><?php echo $order->get_formatted_order_total(); ?></div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="text-uppercase small text-muted fw-bold mb-1"><?php esc_html_e( 'Fizetési mód', 'woocommerce' ); ?></div>
                                <div class="fw-bold fs-5 text-dark"><?php echo wp_kses_post( $order->get_payment_method_title() ); ?></div>
                            </div>
                        </div>
                    </div>

                    <?php if ( 'bacs' === $order->get_payment_method() ) : ?>
                        <div class="card border-0 shadow-sm rounded-3 p-4 p-md-5 mb-4 bg-white border-start border-warning border-4">
                            <div class="d-flex align-items-start gap-3">
                                <div class="text-warning">
                                    <i class="bi bi-bank2" style="font-size: 2rem;"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h2 class="h4 fw-bold mb-2">Banki átutalási instrukciók</h2>
                                    <p class="text-muted mb-4">Kérjük, az utalást az alábbi adatokkal indítsd el. A rendelés feldolgozása az összeg érkezése után kezdődik.</p>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="bg-light rounded-3 p-3 h-100">
                                                <div class="small text-uppercase text-muted fw-bold mb-1">Kedvezményezett neve</div>
                                                <div class="fw-bold fs-5 text-dark">Farkas Dávid Zsolt</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="bg-light rounded-3 p-3 h-100">
                                                <div class="small text-uppercase text-muted fw-bold mb-1">Számlaszám</div>
                                                <div class="fw-bold fs-5 text-dark">1040 2805 8676 8075 8480 1008</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="bg-light rounded-3 p-3 h-100">
                                                <div class="small text-uppercase text-muted fw-bold mb-1">Utalandó összeg</div>
                                                <div class="fw-bold fs-5 text-dark"><?php echo wp_kses_post( wc_price( (float) $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="bg-light rounded-3 p-3 h-100">
                                                <div class="small text-uppercase text-muted fw-bold mb-1">Utalási megjegyzés</div>
                                                <div class="fw-bold fs-5 text-dark">#<?php echo esc_html( $order->get_order_number() ); ?></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="alert alert-warning mt-4 mb-0 d-flex align-items-start gap-2" role="alert">
                                        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                                        <span>A rendelést 3 munkanapig tartjuk fenn. Nemfizetés esetén a rendelés automatikusan törlésre kerül.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- =============================================== -->
                    <!-- ÚJ: ÁTVEVŐHELY ADATOK (FIXÁLT LEKÉRÉS) -->
                    <!-- =============================================== -->
                    <?php
                    // Közvetlen lekérés az adatbázisból a biztonság kedvéért
                    $order_id = $order->get_id();
                    $shipping_point = get_post_meta( $order_id, '_selected_shipping_point', true );

                    if ( ! empty( $shipping_point ) && is_array( $shipping_point ) ) :
                    ?>
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card border-0 shadow-sm rounded-4 bg-white border-start border-primary border-5">
                                <div class="card-body p-4 p-md-5">
                                    <div class="row align-items-center">
                                        <div class="col-md-8">
                                            <div class="d-flex align-items-center gap-4">
                                                <!-- Ikon -->
                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 60px; height: 60px; flex-shrink: 0;">
                                                    <i class="bi bi-geo-alt-fill fs-3"></i>
                                                </div>
                                                <!-- Szöveges adatok -->
                                                <div>
                                                    <h4 class="h6 mb-1 fw-bold text-uppercase text-muted">Kiválasztott átvevőhely</h4>
                                                    <div class="fw-bold fs-4 text-dark"><?php echo esc_html( $shipping_point['name'] ); ?></div>
                                                    <div class="text-muted fs-5">
                                                        <?php echo esc_html( $shipping_point['zip'] . ' ' . $shipping_point['city'] . ', ' . $shipping_point['address'] ); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- Futár badge -->
                                        <div class="col-md-4 text-md-end mt-4 mt-md-0">
                                            <span class="badge bg-light text-primary border border-primary-subtle px-3 py-2 fs-6 rounded-pill">
                                                <?php echo esc_html( strtoupper( $shipping_point['courier'] ) ); ?>
                                            </span>
                                            <?php if ( !empty($shipping_point['type']) ) : ?>
                                                <div class="small text-muted mt-2">
                                                    <i class="bi bi-info-circle me-1"></i> <?php echo esc_html( ucfirst($shipping_point['type']) ); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Rendelés Részletei (Modern Táblázat) -->
                    <div class="card border-0 shadow-sm rounded-3 mb-5 overflow-hidden">
                        <div class="card-header bg-light py-3">
                            <h4 class="h5 mb-0 fw-bold"><?php esc_html_e( 'Rendelés részletei', 'woocommerce' ); ?></h4>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-borderless mb-0 woocommerce-table woocommerce-table--order-details shop_table order_details">
                                <thead class="border-bottom bg-white">
                                    <tr>
                                        <th class="ps-4 py-3"><?php esc_html_e( 'Termék', 'woocommerce' ); ?></th>
                                        <th class="pe-4 py-3 text-end"><?php esc_html_e( 'Összeg', 'woocommerce' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    foreach ( $order->get_items() as $item_id => $item ) {
                                        $product = $item->get_product();
                                        ?>
                                        <tr class="border-bottom">
                                            <td class="ps-4 py-3">
                                                <div class="fw-bold text-dark">
                                                    <?php echo apply_filters( 'woocommerce_order_item_name', $item->get_name(), $item, false ); ?>
                                                </div>
                                                <?php
                                                $qty = $item->get_quantity();
                                                $refunded_qty = $order->get_qty_refunded_for_item( $item_id );

                                                if ( $refunded_qty ) {
                                                    $qty -= $refunded_qty;
                                                }
                                                echo '<small class="text-muted">Mennyiség: ' . esc_html( $qty ) . '</small>';
                                                
                                                do_action( 'woocommerce_order_item_meta_start', $item_id, $item, $order, false );
                                                wc_display_item_meta( $item );
                                                do_action( 'woocommerce_order_item_meta_end', $item_id, $item, $order, false );
                                                ?>
                                            </td>
                                            <td class="pe-4 py-3 text-end fw-bold">
                                                <?php echo $order->get_formatted_line_subtotal( $item ); ?>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                    ?>
                                </tbody>
                                <tfoot class="bg-light">
                                    <?php foreach ( $order->get_order_item_totals() as $key => $total ) : ?>
                                        <tr>
                                            <th scope="row" class="ps-4 py-2 text-end text-muted fw-normal"><?php echo esc_html( $total['label'] ); ?></th>
                                            <td class="pe-4 py-2 text-end fw-bold text-dark"><?php echo ( 'payment_method' === $key ) ? esc_html( $total['value'] ) : wp_kses_post( $total['value'] ); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- Címek (Számlázás / Szállítás) -->
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm rounded-3 h-100">
                                <div class="card-header bg-white py-3 border-bottom">
                                    <h4 class="h6 mb-0 fw-bold text-uppercase text-muted"><?php esc_html_e( 'Számlázási cím', 'woocommerce' ); ?></h4>
                                </div>
                                <div class="card-body p-4">
                                    <address class="fst-normal mb-0">
                                        <?php echo wp_kses_post( $order->get_formatted_billing_address( __( 'N/A', 'woocommerce' ) ) ); ?>
                                        <?php if ( $order->get_billing_phone() ) : ?>
                                            <p class="mt-3 mb-0"><i class="bi bi-telephone me-2 text-primary"></i> <?php echo esc_html( $order->get_billing_phone() ); ?></p>
                                        <?php endif; ?>
                                        <?php if ( $order->get_billing_email() ) : ?>
                                            <p class="mb-0"><i class="bi bi-envelope me-2 text-primary"></i> <?php echo esc_html( $order->get_billing_email() ); ?></p>
                                        <?php endif; ?>
                                    </address>
                                </div>
                            </div>
                        </div>

                        <?php if ( $order->needs_shipping_address() ) : ?>
                            <div class="col-md-6">
                                <div class="card border-0 shadow-sm rounded-3 h-100">
                                    <div class="card-header bg-white py-3 border-bottom">
                                        <h4 class="h6 mb-0 fw-bold text-uppercase text-muted"><?php esc_html_e( 'Szállítási cím', 'woocommerce' ); ?></h4>
                                    </div>
                                    <div class="card-body p-4">
                                        <address class="fst-normal mb-0">
                                            <?php echo wp_kses_post( $order->get_formatted_shipping_address( __( 'N/A', 'woocommerce' ) ) ); ?>
                                        </address>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php endif; ?>

            <?php else : ?>

                <!-- HA NINCS RENDELÉS ID (Hiba vagy közvetlen URL) -->
                <div class="text-center py-5">
                    <p class="lead"><?php esc_html_e( 'Köszönjük. A rendelésed megkaptuk.', 'woocommerce' ); ?></p>
                    <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="btn btn-primary mt-3"><?php esc_html_e( 'Vásárlás folytatása', 'woocommerce' ); ?></a>
                </div>

            <?php endif; ?>

        </div>
    </div>
</div>