</main>

<footer class="footer section-padding pb-4 bg-dark text-white pt-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-4">
                <h3 class="h5">Exkluzív<span style="color: var(--primary-color);">3D</span></h3>
                <p><?php esc_html_e( 'Valósítsd meg velünk ötleteidet, és lepj meg valakit egy felejthetetlen ajándékkal!', 'exkluziv3d-theme' ); ?></p>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <h3 class="h5"><?php esc_html_e( 'Információk', 'exkluziv3d-theme' ); ?></h3>
                <?php
                if ( has_nav_menu( 'footer_information' ) ) {
                    wp_nav_menu( array(
                        'theme_location' => 'footer_information',
                        'container'      => false,
                        'menu_class'     => 'list-unstyled',
                        'depth'          => 1,
                    ) );
                }
                ?>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4">
                <h3 class="h5"><?php esc_html_e( 'Jogi tudnivalók', 'exkluziv3d-theme' ); ?></h3>
                <?php
                if ( has_nav_menu( 'footer_legal' ) ) {
                    wp_nav_menu( array(
                        'theme_location' => 'footer_legal',
                        'container'      => false,
                        'menu_class'     => 'list-unstyled',
                        'depth'          => 1,
                    ) );
                }
                ?>
            </div>
            
            <div class="col-lg-2 col-md-6 mb-4">
                <h3 class="h5"><?php esc_html_e( 'Kövess Minket', 'exkluziv3d-theme' ); ?></h3>
                <div class="social-icons d-flex gap-3">
                    <a href="https://www.facebook.com/exkluziv3d" target="_blank" data-bs-toggle="tooltip" data-bs-placement="bottom" title="<?php esc_attr_e( 'Exkluzív3D Facebook oldal', 'exkluziv3d-theme' ); ?>" class="text-white"><i class="bi bi-facebook fs-4"></i></a>
                    <a href="https://www.instagram.com/exkluziv3d/" target="_blank" data-bs-toggle="tooltip" data-bs-placement="bottom" title="<?php esc_attr_e( 'Exkluzív3D Instagram oldal', 'exkluziv3d-theme' ); ?>" class="text-white"><i class="bi bi-instagram fs-4"></i></a>
                </div>
            </div>
        </div>
        
        <hr class="my-4" style="border-color: rgba(255,255,255,0.2);">
        
        <div class="row">
            <div class="col-12 text-center">
                <!-- <div class="payment-methods-footer mb-3">
                    <a href="https://www.barion.com/hu/" target="_blank" rel="noopener noreferrer"><img src="<?php // echo get_template_directory_uri(); ?>/assets/images/payment-methods.png" style="max-height: 50px;" alt="Elfogadott fizetési módok"></a>
                </div> -->
                <p class="mb-0 small">&copy; <?php echo date( 'Y' ); ?> <?php bloginfo( 'name' ); ?> - <?php esc_html_e( 'Minden jog fenntartva.', 'exkluziv3d-theme' ); ?></p>
                <p class="developer-credit small mb-0 mt-2">
                    <?php esc_html_e('Webfejlesztés'); ?>: <a href="https://fdavid.hu/?utm_source=exkluziv3d&utm_medium=referral&utm_campaign=webshop_link" target="_blank" rel="noopener noreferrer nofollow" class="credit-link">fdavid.hu</a>
                </p>
            </div>
        </div>
    </div>
</footer>

<!-- Kosárba helyezés visszajelző toast -->
<div class="position-fixed top-0 end-0 p-3 ex3d-addtocart-toast-wrapper" style="z-index: 1080;">
    <div id="ex3dAddToCartToast" class="toast align-items-center ex3d-addtocart-toast" role="status" aria-live="polite" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body" id="ex3dAddToCartToastBody">
                <?php esc_html_e( 'A termék a kosárba került.', 'exkluziv3d-theme' ); ?>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="<?php esc_attr_e( 'Bezárás', 'exkluziv3d-theme' ); ?>"></button>
        </div>
    </div>
</div>

<!-- AJAX élő kereső modal -->
<div class="search-modal-overlay" id="search-modal" style="display: none;">
    <button class="close-search-modal" aria-label="<?php esc_attr_e('Bezárás', 'exkluziv3d-theme'); ?>">&times;</button>
    <div class="search-modal-content">
        <form role="search" method="get" class="search-form-live" action="<?php echo esc_url( home_url( '/' ) ); ?>">
            <input type="search" id="live-search-field" class="live-search-field" placeholder="<?php echo esc_attr_x( 'Mit keresel?', 'placeholder', 'exkluziv3d-theme' ); ?>" value="<?php echo get_search_query(); ?>" name="s" autocomplete="off" />
            <button type="submit" class="search-submit-live"><i class="bi bi-search"></i></button>
        </form>
        <div class="live-search-results">
            <!-- AJAX találatok -->
            <div class="search-loader" style="display: none;"></div>
        </div>
    </div>
</div>

<?php
// Globális OTP/jelszó belépés modal kijelentkezett felhasználóknak
if ( ! is_user_logged_in() ) {
    get_template_part( 'template-parts/modal-otp-login' );
}

wp_footer();
?>
</body>
</html>