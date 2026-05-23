<?php

/* Fiókom navigáció */

if ( ! defined( 'ABSPATH' ) ) { exit; }

do_action( 'woocommerce_before_account_navigation' );
?>

<nav class="woocommerce-MyAccount-navigation">
	<ul class="nav nav-pills justify-content-center gap-2 flex-nowrap overflow-auto pb-2" id="account-nav-pills">
        <?php
            $logout_url = wc_get_account_endpoint_url( 'customer-logout' );
            foreach ( wc_get_account_menu_items() as $endpoint => $label ) :
        ?>
            <?php
                $icon = 'bi-chevron-right'; // fallback ikon
                switch ($endpoint) {
                    case 'dashboard': $icon = 'bi-grid-1x2-fill'; break;
                    case 'orders': $icon = 'bi-box-seam-fill'; break;
                    case 'downloads': $icon = 'bi-download'; break;
                    case 'edit-address': $icon = 'bi-geo-alt-fill'; break;
                    case 'edit-account': $icon = 'bi-person-circle'; break;
                    case 'customer-logout': $icon = 'bi-box-arrow-right'; break;
                    case 'atvevohelyek': $icon = 'bi-inbox-fill'; break;
                    case 'visszajelzes': $icon = 'bi-chat-dots-fill'; break;
                }
                
                // Aktív osztály
                $active_class = wc_get_account_menu_item_classes( $endpoint );
                $is_active = ( strpos($active_class, 'is-active') !== false );
                
                // Stílusok: Aktív = Narancs, Inaktív = Szürke/Fehér
                $link_class = $is_active ? 'active bg-primary text-white shadow-sm' : 'bg-white text-secondary border';
            ?>
            <li class="nav-item">
			    <?php if ( 'customer-logout' === $endpoint ) : ?>
			    <a href="#ex3dLogoutModal" data-bs-toggle="modal" class="nav-link <?php echo $link_class; ?> d-flex align-items-center gap-2 px-4 py-2 text-nowrap rounded-pill fw-medium transition-all">
			    <?php else : ?>
			    <a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>" class="nav-link <?php echo $link_class; ?> d-flex align-items-center gap-2 px-4 py-2 text-nowrap rounded-pill fw-medium transition-all">
			    <?php endif; ?>
                    <i class="bi <?php echo $icon; ?>"></i>
                    <span><?php echo esc_html( $label ); ?></span>
                </a>
            </li>
		<?php endforeach; ?>
	</ul>
</nav>

<div class="modal fade ex3d-logout-modal" id="ex3dLogoutModal" tabindex="-1" aria-labelledby="ex3dLogoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ex3dLogoutModalLabel"><?php esc_html_e( 'Biztosan ki szeretnél jelentkezni?', 'exkluziv3d-theme' ); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'exkluziv3d-theme' ); ?>"></button>
            </div>
            <div class="modal-body">
                <?php esc_html_e( 'A kijelentkezés után újra be kell jelentkezned a fiókod eléréséhez.', 'exkluziv3d-theme' ); ?>
            </div>
            <div class="modal-footer">
		        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e( 'Mégse', 'exkluziv3d-theme' ); ?></button>
		        <button type="button" class="btn btn-primary" onclick="window.location.href='<?php echo esc_url( $logout_url ); ?>';">
		            <?php esc_html_e( 'Kijelentkezés', 'exkluziv3d-theme' ); ?>
		        </button>
            </div>
        </div>
    </div>
</div>

<?php do_action( 'woocommerce_after_account_navigation' ); ?>