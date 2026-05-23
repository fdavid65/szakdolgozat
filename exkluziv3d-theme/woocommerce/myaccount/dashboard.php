<?php

/* My Account Dashboard */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$current_user = wp_get_current_user();

?>

<!-- Köszöntő -->
<div class="mb-5">
	<h2 class="h3 fw-bold mb-2">
		<?php printf( esc_html__( 'Szia, %s!', 'woocommerce' ),  esc_html( $current_user->display_name ) ); ?>
	</h2>
	<p class="text-muted">
		<?php esc_html_e( 'Itt gyorsan elérheted a fiókod legfontosabb részeit és a weboldal hasznos oldalait.', 'exkluziv3d-theme' ); ?>
	</p>
</div>

<!-- 1. Szekció: Fiókom kezelése -->
<h4 class="fw-bold mb-4"><?php esc_html_e( 'Fiókom kezelése', 'exkluziv3d-theme' ); ?></h4>
<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-5">

    <!-- Rendeléseim -->
    <div class="col">
        <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>" class="card h-100 border-0 shadow-sm text-center text-decoration-none dashboard-card">
            <div class="card-body p-4">
                <div class="mb-3 text-primary"><i class="bi bi-box-seam display-4"></i></div>
                <h5 class="card-title text-dark fw-bold">Rendeléseim</h5>
                <p class="card-text text-muted small">Tekintsd meg és kövesd nyomon a korábbi rendeléseidet.</p>
            </div>
        </a>
    </div>

    <!-- Címeim -->
    <div class="col">
        <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-address' ) ); ?>" class="card h-100 border-0 shadow-sm text-center text-decoration-none dashboard-card">
            <div class="card-body p-4">
                <div class="mb-3 text-primary"><i class="bi bi-geo-alt display-4"></i></div>
                <h5 class="card-title text-dark fw-bold">Címeim</h5>
                <p class="card-text text-muted small">Szerkeszd a szállítási és számlázási címeidet.</p>
            </div>
        </a>
    </div>

    <!-- Fiókadatok -->
    <div class="col">
        <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>" class="card h-100 border-0 shadow-sm text-center text-decoration-none dashboard-card">
            <div class="card-body p-4">
                <div class="mb-3 text-primary"><i class="bi bi-person-circle display-4"></i></div>
                <h5 class="card-title text-dark fw-bold">Fiókadatok</h5>
                <p class="card-text text-muted small">Módosítsd a nevedet, e-mail címedet vagy jelszavadat.</p>
            </div>
        </a>
    </div>

    <!-- Átvevőhelyek -->
    <div class="col">
        <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'atvevohelyek' ) ); ?>" class="card h-100 border-0 shadow-sm text-center text-decoration-none dashboard-card">
            <div class="card-body p-4">
                <div class="mb-3 text-primary"><i class="bi bi-inbox display-4"></i></div>
                <h5 class="card-title text-dark fw-bold">Átvevőhelyek</h5>
                <p class="card-text text-muted small">Mentsd el kedvenc átvevőhelyeidet!</p>
            </div>
        </a>
    </div>

    <!-- Visszajelzés -->
    <!-- <div class="col">
        <a href="<?php // echo esc_url( wc_get_account_endpoint_url( 'visszajelzes' ) ); ?>" class="card h-100 border-0 shadow-sm text-center text-decoration-none dashboard-card">
            <div class="card-body p-4">
                <div class="mb-3 text-primary"><i class="bi bi-chat-text display-4"></i></div>
                <h5 class="card-title text-dark fw-bold">Visszajelzés</h5>
                <p class="card-text text-muted small">Oszd meg velünk a véleményedet!</p>
            </div>
        </a>
    </div> -->

</div>

<!-- 2. Szekció: Hasznos linkek -->
<h4 class="fw-bold mb-4"><?php esc_html_e( 'Hasznos linkek és Információk', 'exkluziv3d-theme' ); ?></h4>
<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">

    <!-- Ajándékkereső -->
    <div class="col">
        <?php
            $quiz_url = add_query_arg(
                [
                    'utm_source'   => 'website',
                    'utm_medium'   => 'account',
                    'utm_campaign' => 'feature',
                    'utm_content'  => 'dashboard_quiz_card',
                ],
                home_url('/ajandekkereso/')
            );
        ?>
            <a href="<?php echo esc_url( $quiz_url ); ?>" 
            class="card h-100 border-0 shadow-sm text-center text-decoration-none dashboard-card">

            <div class="card-body p-4">
                <div class="mb-3 text-primary"><i class="bi bi-search display-4"></i></div>
                <h5 class="card-title text-dark fw-bold">Ajándékkereső</h5>
                <p class="card-text text-muted small">Találd meg a tökéletes ajándékot egyszerűen és gyorsan.</p>
            </div>
        </a>
    </div>

    <!-- Termékeink -->
    <div class="col">
        <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="card h-100 border-0 shadow-sm text-center text-decoration-none dashboard-card">
            <div class="card-body p-4">
                <div class="mb-3 text-primary"><i class="bi bi-shop display-4"></i></div>
                <h5 class="card-title text-dark fw-bold">Termékeink</h5>
                <p class="card-text text-muted small">Fedezd fel legújabb termékeinket és folytasd a vásárlást.</p>
            </div>
        </a>
    </div>

    <!-- Cikkeink (Feltételezve, hogy a blog a /cikkek/ vagy a post page) -->
    <div class="col">
        <a href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ); ?>" class="card h-100 border-0 shadow-sm text-center text-decoration-none dashboard-card">
            <div class="card-body p-4">
                <div class="mb-3 text-primary"><i class="bi bi-file-earmark-text display-4"></i></div>
                <h5 class="card-title text-dark fw-bold">Cikkeink</h5>
                <p class="card-text text-muted small">Olvasd el legfrissebb bejegyzéseinket és tippjeinket.</p>
            </div>
        </a>
    </div>

    <!-- ÁSZF (URL-t ellenőrizd!) -->
    <div class="col">
        <a href="/altalanos-szerzodesi-feltetelek" class="card h-100 border-0 shadow-sm text-center text-decoration-none dashboard-card">
            <div class="card-body p-4">
                <div class="mb-3 text-primary"><i class="bi bi-file-text display-4"></i></div>
                <h5 class="card-title text-dark fw-bold">ÁSZF</h5>
                <p class="card-text text-muted small">Olvasd el az általános szerződési feltételeinket.</p>
            </div>
        </a>
    </div>

    <!-- Adatkezelés (URL-t ellenőrizd!) -->
    <div class="col">
        <a href="/adatkezelesi-tajekoztato" class="card h-100 border-0 shadow-sm text-center text-decoration-none dashboard-card">
            <div class="card-body p-4">
                <div class="mb-3 text-primary"><i class="bi bi-shield-lock display-4"></i></div>
                <h5 class="card-title text-dark fw-bold">Adatkezelés</h5>
                <p class="card-text text-muted small">Tudj meg többet arról, hogyan kezeljük az adataidat.</p>
            </div>
        </a>
    </div>

    <!-- Elállás (URL-t ellenőrizd!) -->
    <div class="col">
        <a href="/elallas" class="card h-100 border-0 shadow-sm text-center text-decoration-none dashboard-card">
            <div class="card-body p-4">
                <div class="mb-3 text-primary"><i class="bi bi-arrow-return-left display-4"></i></div>
                <h5 class="card-title text-dark fw-bold">Elállás</h5>
                <p class="card-text text-muted small">Ismerd meg a vásárlástól való elállás feltételeit.</p>
            </div>
        </a>
    </div>

</div>