<?php
/**
 * Template Name: Kapcsolat Sablon (Minimal)
 */

get_header(); ?>

<div class="container py-5 d-flex flex-column align-items-center justify-content-center" style="min-height: 70vh;">
    
    <div class="row w-100 justify-content-center">
        <div class="col-lg-6 col-md-8">
            
            <!-- Fejléc -->
            <div class="text-center mb-5">
                <h1 class="fw-bold mb-3"><?php the_title(); ?></h1>
                <p class="text-muted">
                    Kérdésed van? Írj egy üzenetet, és hamarosan válaszolok!
                    <br>
                    E-mail: <a href="mailto:info@exkluziv3d.hu" class="text-primary text-decoration-none fw-bold">info@exkluziv3d.hu</a>
                </p>
            </div>

            <!-- Űrlap Kártya -->
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-body p-5">
                    
                    <form id="exkluziv3d-contact-form" class="needs-validation" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" novalidate>
                        
                        <!-- Név (Lebegő címke) -->
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control bg-light border-0" id="contact_name" name="contact_name" placeholder="Név" required>
                            <label for="contact_name">Név</label>
                            <div class="invalid-feedback">Kérjük, add meg a neved!</div>
                        </div>

                        <!-- Email (Lebegő címke) -->
                        <div class="form-floating mb-3">
                            <input type="email" class="form-control bg-light border-0" id="contact_email" name="contact_email" placeholder="name@example.com" required>
                            <label for="contact_email">E-mail cím</label>
                            <div class="invalid-feedback">Helyes e-mail cím szükséges!</div>
                        </div>

                        <!-- Tárgy (Lebegő címke) -->
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control bg-light border-0" id="contact_subject" name="contact_subject" placeholder="Tárgy" required>
                            <label for="contact_subject">Tárgy</label>
                            <div class="invalid-feedback">Kérjük, add meg a tárgyat!</div>
                        </div>

                        <!-- Üzenet (Lebegő címke) -->
                        <div class="form-floating mb-4">
                            <textarea class="form-control bg-light border-0" placeholder="Írj ide..." id="contact_message" name="contact_message" style="height: 150px" required></textarea>
                            <label for="contact_message">Üzenet</label>
                            <div class="invalid-feedback">Az üzenet nem lehet üres!</div>
                        </div>

                        <!-- Biztonság -->
                        <?php wp_nonce_field('exkluziv3d_contact_nonce', 'security'); ?>
                        <input type="hidden" name="action" value="exkluziv3d_send_contact_mail">

                        <!-- Gomb -->
                        <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold text-uppercase d-flex justify-content-center align-items-center gap-2 shadow-sm">
                            <span>Küldés</span>
                            <i class="bi bi-send-fill"></i>
                            <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                        </button>

                        <!-- Visszajelzés -->
                        <div id="form-message" class="mt-3 text-center small"></div>

                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<?php get_footer(); ?>