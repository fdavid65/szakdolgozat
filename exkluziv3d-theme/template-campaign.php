<?php
/**
 * Template Name: Kampány Oldalsablon
 */

get_header(); 

$hero_bg = get_field('campaign_hero_bg');
$subtitle = get_field('campaign_subtitle');
?>

<!-- Hero -->
<header class="campaign-hero text-white d-flex align-items-center justify-content-center text-center" 
        style="background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('<?php echo esc_url($hero_bg['url'] ?? ''); ?>') no-repeat center center / cover; min-height: 60vh;">
    <div class="container" data-aos="zoom-in">
        <h1 class="display-3 fw-bold mb-3"><?php the_title(); ?></h1>
        <?php if($subtitle): ?>
            <p class="lead fs-3"><?php echo esc_html($subtitle); ?></p>
        <?php endif; ?>
    </div>
</header>

<div class="container py-5">
    
    <!-- Timeline Termékek -->
    <section class="campaign-timeline my-5">
        <?php 
        for ($i = 1; $i <= 4; $i++): 
            $product_obj = get_field("item_{$i}_product");
            $text = get_field("item_{$i}_text");
            
            if (!$product_obj) continue;

            $product = wc_get_product($product_obj->ID);
            $is_even = ($i % 2 == 0);
        ?>
        
        <div class="row align-items-center mb-5 gy-4 <?php echo $is_even ? 'flex-lg-row-reverse' : ''; ?>" data-aos="<?php echo $is_even ? 'fade-left' : 'fade-right'; ?>">
            <!-- Termék képe -->
            <div class="col-lg-6 text-center">
                <div class="position-relative d-inline-block">
                    <?php echo $product->get_image('large', ['class' => 'img-fluid rounded-4 shadow-lg hover-lift']); ?>
                    <div class="position-absolute bottom-0 end-0 m-3">
                        <span class="badge bg-primary fs-5 p-3 shadow"><?php echo $product->get_price_html(); ?></span>
                    </div>
                </div>
            </div>
            <!-- Szöveg -->
            <div class="col-lg-6 <?php echo $is_even ? 'pe-lg-5' : 'ps-lg-5'; ?>">
                <h2 class="fw-bold mb-3"><?php echo esc_html($product->get_name()); ?></h2>
                <p class="text-muted fs-5 mb-4"><?php echo esc_html($text); ?></p>
                <a href="<?php echo get_permalink($product_obj->ID); ?>" class="btn btn-dark btn-lg rounded-pill px-4">
                    Megnézem a részleteket <i class="bi bi-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
        <?php endfor; ?>
    </section>

    <?php
    /*
     * Campaign CTA visibility toggle
     * Controlled via ACF field: show_campaign_quiz_cta
     * Default: enabled (true)
     */
    if ( get_field('show_campaign_quiz_cta') ) : ?>
    <!-- Ajándékkereső -->
    <section class="quiz-cta-section my-5 p-5 rounded-5 bg-primary text-white text-center shadow-lg" data-aos="flip-up">
        <h2 class="display-5 fw-bold mb-3"><?php echo get_field('quiz_cta_title') ?: 'Nem tudsz dönteni?'; ?></h2>
        <p class="lead mb-4 opacity-75"><?php echo get_field('quiz_cta_desc') ?: 'Használd intelligens algoritmusunkat a tökéletes választáshoz!'; ?></p>
        <?php
            $campaign_slug = sanitize_title( get_post_field( 'post_name', get_post() ) );

            $quiz_url = add_query_arg(
                [
                    'utm_source'   => 'website',
                    'utm_medium'   => 'internal',
                    'utm_campaign' => 'campaign_' . $campaign_slug,
                    'utm_content'  => 'quiz_cta',
                ],
                home_url('/ajandekkereso/')
            );
        ?>
        <a href="<?php echo esc_url($quiz_url); ?>" 
        class="btn btn-light btn-lg rounded-pill px-5 py-3 fw-bold text-primary shadow">
            Kvíz indítása <i class="bi bi-magic ms-2"></i>
        </a>
    </section>
    <?php endif; ?>

    <!-- Galéria -->
    <?php
    $gallery_images = array();
    for ($j = 1; $j <= 6; $j++) {
        $img = get_field("gallery_{$j}");
        if ($img) $gallery_images[$j] = $img;
    }
    if ( ! empty($gallery_images) ) : ?>
    <section class="campaign-gallery my-5 py-5 border-top">
        <h2 class="text-center fw-bold mb-5">Galéria</h2>
        <div class="row g-3">
            <?php foreach ($gallery_images as $j => $img): ?>
                <div class="col-6 col-md-4" data-aos="fade-up" data-aos-delay="<?php echo $j * 100; ?>">
                    <a href="<?php echo esc_url($img['url']); ?>" class="glightbox d-block overflow-hidden rounded-4 shadow-sm">
                        <img src="<?php echo esc_url($img['sizes']['medium_large']); ?>" alt="Galéria kép" class="img-fluid hover-zoom" style="height: 250px; width: 100%; object-fit: cover;">
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Közösségi média -->
    <?php
    $icon_labels = array(
        'bi-facebook'   => 'Facebook',
        'bi-instagram'  => 'Instagram',
        'bi-tiktok'     => 'TikTok',
        'bi-youtube'    => 'YouTube',
        'bi-pinterest'  => 'Pinterest',
        'bi-linkedin'   => 'LinkedIn',
        'bi-twitter-x'  => 'Twitter / X',
        'bi-whatsapp'   => 'WhatsApp',
        'bi-telegram'   => 'Telegram',
        'bi-snapchat'   => 'Snapchat',
    );
    $social_items = array();
    for ($s = 1; $s <= 6; $s++) {
        $s_url     = get_field("social_{$s}_url");
        $s_icon    = get_field("social_{$s}_icon");
        $s_tooltip = get_field("social_{$s}_tooltip");
        if ($s_url && $s_icon) {
            $social_items[] = array(
                'url'     => $s_url,
                'icon'    => $s_icon,
                'tooltip' => $s_tooltip ?: ($icon_labels[$s_icon] ?? ''),
            );
        }
    }
    if (!empty($social_items)) : ?>
    <section class="campaign-social my-5 py-4 border-top text-center" data-aos="fade-up">
        <h3 class="fw-bold mb-4">Kövess!</h3>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <?php foreach ($social_items as $item): ?>
            <a href="<?php echo esc_url($item['url']); ?>"
               target="_blank" rel="noopener noreferrer"
               class="btn btn-outline-secondary rounded-circle d-inline-flex align-items-center justify-content-center"
               style="width:52px;height:52px;"
               data-bs-toggle="tooltip"
               data-bs-placement="bottom"
               title="<?php echo esc_attr($item['tooltip']); ?>">
                <i class="bi <?php echo esc_attr($item['icon']); ?> fs-4"></i>
            </a>
            <?php endforeach; ?>
        </div>
    </section>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var tooltipEls = [].slice.call(document.querySelectorAll('.campaign-social [data-bs-toggle="tooltip"]'));
        tooltipEls.forEach(function (el) { new bootstrap.Tooltip(el); });
    });
    </script>
    <?php endif; ?>

</div>

<?php get_footer(); ?>