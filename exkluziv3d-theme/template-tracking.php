<?php
/**
 * Template Name: Csomagkövetés Oldal
 * Template Post Type: page
 *
 * @package Exkluziv3D_Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();

/**
 * ------------------------------------------------------------
 * INPUT KEZELÉS
 * ------------------------------------------------------------
 */
$tracking_id   = '';
$tracking_info = null;
$error_message = '';

if ( isset( $_GET['tracking_id'] ) ) {
    $tracking_id = sanitize_text_field( wp_unslash( $_GET['tracking_id'] ) );
}

/**
 * ------------------------------------------------------------
 * TRACKING LEKÉRÉS (nonce + backend modul)
 * ------------------------------------------------------------
 */
if ( $tracking_id !== '' ) {

    // Nonce csak akkor ellenőrzünk, ha van a linken (formból jön)
    if ( isset( $_GET['_wpnonce'] ) ) {
        $nonce_valid = wp_verify_nonce(
            sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ),
            'ex3d_tracking'
        );

        if ( ! $nonce_valid ) {
            $error_message = 'Biztonsági ellenőrzés sikertelen. Kérjük, próbáld újra.';
        }
    }

    // Ha nincs error, mehet a lekérdezés (email link is működik)
    if ( $error_message === '' ) {
        $result        = ex3d_foxpost_fetch_tracking( $tracking_id );
        $tracking_info = $result['data'];
        $error_message = $result['error'];
    }
}

?>

<div class="container section-padding">
    <header class="page-header mb-5 text-center" data-aos="fade-up">
        <h1 class="page-title display-4 fw-bold"><?php the_title(); ?></h1>
        <p class="lead text-muted mt-3">
            Add meg a rendelésedhez kapott azonosítót a csomagod állapotának megtekintéséhez.
        </p>
    </header>

    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">

            <!-- TRACKING FORM -->
            <form class="tracking-form mb-5" method="GET" action="<?php echo esc_url( get_permalink() ); ?>" data-aos="fade-up" data-aos-delay="100">
                <div class="input-group input-group-lg shadow-sm">
                    <input type="text" name="tracking_id" class="form-control" placeholder="Csomagkövetési azonosító" aria-label="Csomagkövetési azonosító" value="<?php echo esc_attr( $tracking_id ); ?>" required>
                    <?php wp_nonce_field( 'ex3d_tracking' ); ?>
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-search me-2"></i>Követés
                    </button>
                </div>
            </form>

            <!-- ERROR -->
            <?php if ( $error_message ) : ?>
                <div class="alert alert-danger text-center" role="alert" data-aos="fade-up" data-aos-delay="200">
                    <?php echo esc_html( $error_message ); ?>
                </div>

            <!-- TRACKING RESULT -->
            <?php elseif ( is_array( $tracking_info ) ) : ?>

                <div class="tracking-timeline-wrapper mt-5 pt-4 bg-white p-4 p-md-5 rounded shadow-sm" data-aos="fade-up" data-aos-delay="200">
                    <h3 class="mb-4">
                        Csomag útja:
                        <span class="fw-normal text-primary">
                            <?php echo esc_html( $tracking_id ); ?>
                        </span>
                    </h3>

                    <ul class="timeline-v2">
                        <?php
                        $parcel_type = $tracking_info['parcelType'] ?? 'NORMAL';

                        foreach ( $tracking_info['traces'] as $trace ) :

                            $status      = isset( $trace['status'] ) ? (string) $trace['status'] : '';
                            $long_name   = isset( $trace['longName'] ) ? (string) $trace['longName'] : '';
                            $status_date = isset( $trace['statusDate'] ) ? (string) $trace['statusDate'] : '';

                            // Alap szöveg
                            $display_text = $long_name;

                            // RECEIVE státusz felülírás (visszaküldés felismeréssel)
                            if ( $status === 'RECEIVE' ) {
                                if ( in_array( $parcel_type, [ 'RE', 'XRE', 'IRE', 'RETURN' ], true ) ) {
                                    $display_text = 'Csomagod (vissza)kézbesítésre került, a feladó átvette.';
                                } else {
                                    $display_text = 'Csomagod kézbesítésre került, a címzett átvette.';
                                }
                            }

                            $allowed_html = [
                                'a' => [
                                    'href'   => true,
                                    'target' => true,
                                    'title'  => true,
                                ],
                            ];

                            $formatted_date = '';
                            $timestamp = strtotime( $status_date );
                            if ( $timestamp ) {
                                $formatted_date = date_i18n( 'Y.m.d. H:i', $timestamp );
                            }
                        ?>
                            <li class="timeline-item-v2 active">
                                <div class="timeline-marker-v2">
                                    <i class="bi <?php echo esc_attr( ex3d_foxpost_icon_for_status( $status ) ); ?>"></i>
                                </div>
                                <div class="timeline-content-v2">
                                    <h5 class="timeline-title">
                                        <?php echo wp_kses( $display_text, $allowed_html ); ?>
                                    </h5>

                                    <?php if ( $formatted_date ) : ?>
                                        <p class="timeline-date text-muted">
                                            <?php echo esc_html( $formatted_date ); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

            <?php endif; ?>

        </div>
    </div>
</div>

<?php
get_footer();
