<?php
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' );

ob_start();
wc_print_notices();
$b1st_cart_notices_html = ob_get_clean();

if ( WC()->cart && WC()->cart->is_empty() ) :
    ?>
    <section class="b1st-cart-empty card text-center p-4 p-md-5">
        <div class="b1st-cart-empty-icon" aria-hidden="true">
            <i class="bi bi-bag-heart-fill"></i>
        </div>
        <h2 class="mb-2"><?php esc_html_e( 'A kosarad jelenleg üres', 'exkluziv3d-theme' ); ?></h2>
        <p class="mb-3"><?php esc_html_e( 'Úgy tűnik, hogy most még nincs kiválasztott terméked.', 'exkluziv3d-theme' ); ?></p>
        <p class="b1st-cart-empty-sub mb-4"><?php esc_html_e( 'Fedezd fel a legújabb termékeinket és állítsd össze a saját csomagodat.', 'exkluziv3d-theme' ); ?></p>
        <a class="button btn btn-primary b1st-cart-shop-btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
            <?php esc_html_e( 'Termékek megtekintése', 'exkluziv3d-theme' ); ?>
        </a>
    </section>
    <?php
    do_action( 'woocommerce_after_cart' );
    return;
endif;
?>

<div class="container py-5 b1st-cart-shell">
<div class="text-center mb-5" data-aos="fade-down" data-aos-delay="40" data-aos-duration="500">
    <h1 class="display-4 fw-bold mb-2"><?php esc_html_e( 'Kosár', 'exkluziv3d-theme' ); ?></h1>
    <p class="text-muted mb-0"><?php esc_html_e( 'Ellenőrizd a termékeidet, majd lépj tovább a pénztárhoz.', 'exkluziv3d-theme' ); ?></p>
</div>
<div class="b1st-cart-layout b1st-cart-layout-single">
    <?php if ( ! empty( $b1st_cart_notices_html ) ) : ?>
        <div class="b1st-cart-notices d-none"><?php echo wp_kses_post( $b1st_cart_notices_html ); ?></div>
    <?php endif; ?>

    <form class="woocommerce-cart-form b1st-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
        <div class="b1st-cart-main">
            <?php do_action( 'woocommerce_before_cart_table' ); ?>

            <div class="b1st-cart-items">
                <?php do_action( 'woocommerce_before_cart_contents' ); ?>

                <?php
                $b1st_item_index = 0;
                foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
                    $_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
                    $product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );

                    if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
                        continue;
                    }

                    $product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
                    $thumbnail         = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'medium' ), $cart_item, $cart_item_key );
                    $aos_delay         = 70 + ( min( $b1st_item_index, 5 ) * 70 );
                    ?>
                    <article class="b1st-cart-item card <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>" data-aos="fade-up" data-aos-duration="620" data-aos-delay="<?php echo esc_attr( $aos_delay ); ?>">
                        <div class="card-body">
                            <div class="row g-3 align-items-start">
                                <div class="col-12 col-sm-2">
                                    <div class="b1st-cart-thumb">
                                        <?php
                                        if ( ! $product_permalink ) {
                                            echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                        } else {
                                            printf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $thumbnail ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                        }
                                        ?>
                                    </div>
                                </div>

                                <div class="col-12 col-sm-10">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <h3 class="b1st-cart-item-title mb-1">
                                            <?php
                                            if ( ! $product_permalink ) {
                                                echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key ) );
                                            } else {
                                                echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', sprintf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $_product->get_name() ), $cart_item, $cart_item_key ) );
                                            }
                                            ?>
                                        </h3>
                                        <?php
                                        echo apply_filters(
                                            'woocommerce_cart_item_remove_link',
                                            sprintf(
                                                '<a href="%s" class="remove b1st-cart-remove" aria-label="%s" data-product_id="%s" data-product_sku="%s">&times;</a>',
                                                esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
                                                esc_attr__( 'Remove this item', 'woocommerce' ),
                                                esc_attr( $product_id ),
                                                esc_attr( $_product->get_sku() )
                                            ),
                                            $cart_item_key
                                        );
                                        ?>
                                    </div>

                                    <div class="b1st-cart-item-meta mb-2">
                                        <?php do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key ); ?>
                                        <?php echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                    </div>

                                    <div class="row g-2 align-items-start">
                                        <div class="col-12 col-sm-4 b1st-cart-col b1st-cart-col-price">
                                            <div class="b1st-cart-price-label"><?php esc_html_e( 'Egységár', 'exkluziv3d-theme' ); ?></div>
                                            <div class="b1st-cart-price-value"><?php echo wp_kses_post( WC()->cart->get_product_price( $_product ) ); ?></div>
                                        </div>

                                        <div class="col-12 col-sm-4 b1st-cart-col b1st-cart-col-qty">
                                            <div class="b1st-cart-price-label"><?php esc_html_e( 'Mennyiség', 'exkluziv3d-theme' ); ?></div>
                                            <?php
                                            $product_quantity = '';

                                            if ( $_product->is_sold_individually() ) {
                                                $product_quantity = '1 <input type="hidden" name="cart[' . esc_attr( $cart_item_key ) . '][qty]" value="1" />';
                                            } else {
                                                $quantity_input = woocommerce_quantity_input(
                                                    array(
                                                        'input_name'   => "cart[{$cart_item_key}][qty]",
                                                        'input_value'  => $cart_item['quantity'],
                                                        'max_value'    => $_product->get_max_purchase_quantity(),
                                                        'min_value'    => '1',
                                                        'product_name' => $_product->get_name(),
                                                    ),
                                                    $_product,
                                                    false
                                                );

                                                $product_quantity  = '<div class="quantity-selector quantity-input-group b1st-cart-quantity-group">';
                                                $product_quantity .= '<button type="button" class="qty-minus minus-btn" aria-label="Mennyiseg csokkentese">-</button>';
                                                $product_quantity .= $quantity_input;
                                                $product_quantity .= '<button type="button" class="qty-plus plus-btn" aria-label="Mennyiseg novelese">+</button>';
                                                $product_quantity .= '</div>';
                                            }

                                            echo apply_filters( 'woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                            ?>
                                        </div>

                                        <div class="col-12 col-sm-4 b1st-cart-col b1st-cart-col-subtotal">
                                            <div class="b1st-cart-price-label"><?php esc_html_e( 'Összesen', 'exkluziv3d-theme' ); ?></div>
                                            <div class="b1st-cart-subtotal"><?php echo wp_kses_post( WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ) ); ?></div>
                                        </div>
                                    </div>

                                    <?php
                                    if ( $_product->backorders_require_notification() && $_product->is_on_backorder( $cart_item['quantity'] ) ) {
                                        echo wp_kses_post( '<p class="backorder_notification mb-0 mt-2">' . esc_html__( 'Available on backorder', 'woocommerce' ) . '</p>' );
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </article>
                    <?php
                    $b1st_item_index++;
                }
                ?>

                <?php do_action( 'woocommerce_cart_contents' ); ?>
                <?php do_action( 'woocommerce_after_cart_contents' ); ?>
            </div>

            <div class="b1st-cart-actions card" data-aos="fade-up" data-aos-duration="650" data-aos-delay="120">
                <div class="card-body">
                    <div class="row g-3 align-items-center">
                        <?php if ( wc_coupons_enabled() ) : ?>
                            <div class="col-12 col-md-7">
                                <input type="text" name="coupon_code" class="form-control" id="coupon_code" value="" placeholder="<?php esc_attr_e( 'Van kuponod?', 'exkluziv3d-theme' ); ?>" />
                            </div>
                            <div class="col-12 col-md-5 text-md-end">
                                <button type="submit" class="button btn btn-secondary b1st-coupon-submit" name="apply_coupon" value="<?php esc_attr_e( 'Apply coupon', 'woocommerce' ); ?>"><?php esc_html_e( 'Beváltom', 'exkluziv3d-theme' ); ?></button>
                                <?php do_action( 'woocommerce_cart_coupon' ); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php do_action( 'woocommerce_cart_actions' ); ?>
                    <?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
                </div>
            </div>

            <?php do_action( 'woocommerce_after_cart_table' ); ?>
        </div>

        <div class="b1st-cart-summary-wrap" data-aos="fade-up" data-aos-duration="700" data-aos-delay="170">
            <div class="cart-collaterals b1st-cart-collaterals">
            <?php woocommerce_cart_totals(); ?>
            </div>
        </div>
    </form>
</div>
</div>

<script>
jQuery(function($) {
    var $form = $('.woocommerce-cart-form');
    if (!$form.length) {
        return;
    }

    var updateTimeout;
    var isUpdating = false;

    function showCartNoticeToasts() {
        if (typeof Swal === 'undefined') {
            return;
        }

        var $hiddenNotices = $('.b1st-cart-notices .woocommerce-error, .b1st-cart-notices .woocommerce-message, .b1st-cart-notices .woocommerce-info');

        if (!$hiddenNotices.length) {
            return;
        }

        var Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 4200,
            timerProgressBar: true,
            didOpen: function(toast) {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            }
        });

        $hiddenNotices.each(function() {
            var $notice = $(this);
            var html = $.trim($notice.html());
            var icon = 'info';

            if ($notice.hasClass('woocommerce-error')) {
                icon = 'error';
            } else if ($notice.hasClass('woocommerce-message')) {
                icon = 'success';
            }

            if (html.length) {
                Toast.fire({
                    icon: icon,
                    html: html
                });
            }
        });

        $('.b1st-cart-notices').remove();
    }

    // Ensure first-load animations run on elements rendered by PHP.
    window.setTimeout(function () {
        if (window.AOS && typeof window.AOS.refreshHard === 'function') {
            window.AOS.refreshHard();
        } else if (window.AOS && typeof window.AOS.refresh === 'function') {
            window.AOS.refresh();
        }
    }, 120);

    function ajaxRefreshCart(extraData, requestUrl) {
        if (isUpdating) {
            return;
        }

        var $currentForm = $('.woocommerce-cart-form').first();
        if (!$currentForm.length) {
            return;
        }

        isUpdating = true;
        $currentForm.addClass('b1st-cart-loading');

        var formData = $currentForm.serializeArray();

        if (Array.isArray(extraData)) {
            extraData.forEach(function(item) {
                formData.push(item);
            });
        }

        $.ajax({
            type: 'POST',
            url: requestUrl || $currentForm.attr('action'),
            data: $.param(formData),
            success: function(response) {
                var $response = $('<div>').html(response);
                var $newLayout = $response.find('.b1st-cart-layout').first();
                var $newNotices = $response.find('.b1st-cart-notices').first();

                if ($newLayout.length) {
                    // Keep AOS only for first page load; strip it from AJAX-refreshed blocks.
                    $newLayout.find('[data-aos], .aos-init, .aos-animate').addBack('[data-aos], .aos-init, .aos-animate').each(function() {
                        var $el = $(this);

                        $el
                            .removeAttr('data-aos')
                            .removeAttr('data-aos-delay')
                            .removeAttr('data-aos-duration')
                            .removeAttr('data-aos-easing')
                            .removeAttr('data-aos-anchor-placement')
                            .removeClass('aos-init aos-animate')
                            .css({
                                opacity: '',
                                transform: '',
                                transition: ''
                            });

                        var inlineStyle = ($el.attr('style') || '').trim();
                        if (!inlineStyle) {
                            $el.removeAttr('style');
                        }
                    });

                    $('.b1st-cart-layout').first().replaceWith($newLayout);

                    if ($newNotices.length) {
                        if ($('.b1st-cart-notices').length) {
                            $('.b1st-cart-notices').first().replaceWith($newNotices);
                        } else {
                            $('.b1st-cart-layout').first().before($newNotices);
                        }
                    }

                    $(document.body).trigger('wc_fragment_refresh');
                    showCartNoticeToasts();
                } else {
                    window.location.reload();
                }
            },
            error: function() {
                window.location.reload();
            },
            complete: function() {
                isUpdating = false;
                $('.woocommerce-cart-form').removeClass('b1st-cart-loading');
            }
        });
    }

    function triggerCartUpdate() {
        if (updateTimeout) {
            clearTimeout(updateTimeout);
        }

        updateTimeout = setTimeout(function() {
            ajaxRefreshCart([
                { name: 'update_cart', value: '1' }
            ]);
        }, 380);
    }

    function applyCouponAjax() {
        var $coupon = $('.woocommerce-cart-form input[name="coupon_code"]');
        if (!$coupon.length) {
            return;
        }

        ajaxRefreshCart([
            { name: 'coupon_code', value: $coupon.val() || '' },
            { name: 'apply_coupon', value: '1' }
        ]);
    }

    function removeCouponAjax(href) {
        if (!href) {
            return;
        }

        ajaxRefreshCart([], href);
    }

    function clampQuantityValue($input) {
        if (!$input || !$input.length) {
            return;
        }

        var rawVal = parseFloat($input.val());
        var minAttr = parseFloat($input.attr('min'));
        var maxAttr = parseFloat($input.attr('max'));
        var minVal = isNaN(minAttr) ? 1 : Math.max(minAttr, 1);
        var nextVal = isNaN(rawVal) ? minVal : rawVal;

        if (nextVal < minVal) {
            nextVal = minVal;
        }

        if (!isNaN(maxAttr) && maxAttr > 0 && nextVal > maxAttr) {
            nextVal = maxAttr;
        }

        $input.val(nextVal);
    }

    $(document).on('change input', '.woocommerce-cart-form input.qty', function() {
        clampQuantityValue($(this));
        triggerCartUpdate();
    });

    $(document).on('change', '.woocommerce-cart-form input.shipping_method', function() {
        triggerCartUpdate();
    });

    $(document).on('click', '.woocommerce-cart-form .b1st-coupon-submit', function(event) {
        event.preventDefault();
        applyCouponAjax();
    });

    $(document).on('click', '.woocommerce-cart-form .woocommerce-remove-coupon', function(event) {
        event.preventDefault();
        removeCouponAjax($(this).attr('href') || '');
    });

    $(document).on('keydown', '.woocommerce-cart-form input[name="coupon_code"]', function(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            applyCouponAjax();
        }
    });

    $(document).on('submit', '.woocommerce-cart-form', function(event) {
        event.preventDefault();
    });

    showCartNoticeToasts();
});
</script>

<?php do_action( 'woocommerce_after_cart' ); ?>