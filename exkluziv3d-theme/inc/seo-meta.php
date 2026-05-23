<?php
/**
 * Global SEO meta + Product schema (no SEO plugin required)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_filter( 'wp_sitemaps_enabled', '__return_false' );

/**
 * Output favicon, apple-touch icon and manifest tags from theme assets.
 */
function ex3d_output_favicon_tags() {
    if ( is_admin() ) {
        return;
    }

    $base_dir = trailingslashit( get_template_directory() ) . 'assets/images/favicon/';
    $base_uri = trailingslashit( get_template_directory_uri() ) . 'assets/images/favicon/';

    $favicon_ico = $base_dir . 'favicon.ico';
    if ( file_exists( $favicon_ico ) ) {
        echo '<link rel="icon" href="' . esc_url( $base_uri . 'favicon.ico' ) . '" sizes="any" />' . "\n";
        echo '<link rel="shortcut icon" href="' . esc_url( $base_uri . 'favicon.ico' ) . '" />' . "\n";
    }

    $png_icons = array(
        'favicon-16x16.png'         => '16x16',
        'favicon-32x32.png'         => '32x32',
        'android-chrome-192x192.png' => '192x192',
        'android-chrome-512x512.png' => '512x512',
    );

    foreach ( $png_icons as $file_name => $size ) {
        if ( file_exists( $base_dir . $file_name ) ) {
            echo '<link rel="icon" type="image/png" sizes="' . esc_attr( $size ) . '" href="' . esc_url( $base_uri . $file_name ) . '" />' . "\n";
        }
    }

    $apple_icon = $base_dir . 'apple-touch-icon.png';
    if ( file_exists( $apple_icon ) ) {
        echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( $base_uri . 'apple-touch-icon.png' ) . '" />' . "\n";
    }

    $manifest = $base_dir . 'site.webmanifest';
    if ( file_exists( $manifest ) ) {
        echo '<link rel="manifest" href="' . esc_url( $base_uri . 'site.webmanifest' ) . '" />' . "\n";
    }
}
add_action( 'wp_head', 'ex3d_output_favicon_tags', 1 );

/**
 * Prevent duplicate tags if a dedicated SEO plugin is active.
 */
function ex3d_is_seo_plugin_active() {
    return defined( 'WPSEO_VERSION' )
        || defined( 'RANK_MATH_VERSION' )
        || defined( 'SEOPRESS_VERSION' )
        || defined( 'AIOSEO_VERSION' );
}

/**
 * Build a clean one-line description for meta tags.
 */
function ex3d_seo_clean_description( $text, $max_len = 200 ) {
    $text = wp_strip_all_tags( (string) $text, true );
    $text = preg_replace( '/\s+/', ' ', $text );
    $text = trim( (string) $text );

    if ( '' === $text ) {
        return '';
    }

    if ( function_exists( 'mb_substr' ) && function_exists( 'mb_strlen' ) ) {
        if ( mb_strlen( $text ) > $max_len ) {
            $text = mb_substr( $text, 0, $max_len - 1 ) . '...';
        }
    } elseif ( strlen( $text ) > $max_len ) {
        $text = substr( $text, 0, $max_len - 1 ) . '...';
    }

    return $text;
}

/**
 * Front page brand-focused description for meta and OG.
 */
function ex3d_get_front_page_seo_description() {
    $default = 'Az Exkluzív3D egyedi 3D nyomtatott termékeket tervez és készít: ajándékok, dekorációk és személyre szabott ötletek gyors kiszállítással.';

    /**
     * Allow easy override from child theme or custom plugin.
     */
    $value = (string) apply_filters( 'ex3d_front_page_seo_description', $default );

    return ex3d_seo_clean_description( $value, 200 );
}

/**
 * Front page brand-focused title for SEO and social tags.
 */
function ex3d_get_front_page_seo_title() {
    $default = 'Exkluzív3D.hu - Prémium 3D Nyomtatott Termékek';

    /**
     * Allow easy override from child theme or custom plugin.
     */
    $value = (string) apply_filters( 'ex3d_front_page_seo_title', $default );

    return trim( $value );
}

/**
 * Resolve image data from a post thumbnail.
 */
function ex3d_seo_image_from_post( $post_id ) {
    $post_id = (int) $post_id;
    if ( $post_id <= 0 || ! has_post_thumbnail( $post_id ) ) {
        return null;
    }

    $thumb_id = (int) get_post_thumbnail_id( $post_id );
    if ( $thumb_id <= 0 ) {
        return null;
    }

    $src = wp_get_attachment_image_src( $thumb_id, 'full' );
    if ( ! is_array( $src ) || empty( $src[0] ) ) {
        return null;
    }

    return array(
        'url'    => (string) $src[0],
        'width'  => isset( $src[1] ) ? (int) $src[1] : 0,
        'height' => isset( $src[2] ) ? (int) $src[2] : 0,
    );
}

/**
 * Resolve fallback OG image from theme assets.
 */
function ex3d_seo_default_image() {
    $theme_dir = trailingslashit( get_template_directory() );
    $theme_uri = trailingslashit( get_template_directory_uri() );

    $candidates = array(
        'assets/images/seo/og-default.jpg',
        'assets/images/seo/og-default.jpeg',
        'assets/images/seo/og-default.png',
        'assets/images/seo/og-default.webp',
        'assets/images/og-default.jpg',
        'assets/images/og-default.jpeg',
        'assets/images/og-default.png',
        'assets/images/og-default.webp',
        'assets/images/fallback-image.png',
    );

    foreach ( $candidates as $relative_path ) {
        $full_path = $theme_dir . $relative_path;
        if ( ! file_exists( $full_path ) ) {
            continue;
        }

        $width  = 0;
        $height = 0;
        $size   = @getimagesize( $full_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
        if ( is_array( $size ) ) {
            $width  = isset( $size[0] ) ? (int) $size[0] : 0;
            $height = isset( $size[1] ) ? (int) $size[1] : 0;
        }

        return array(
            'url'    => $theme_uri . $relative_path,
            'width'  => $width,
            'height' => $height,
        );
    }

    return null;
}

/**
 * Build SEO payload by current page context.
 */
function ex3d_get_seo_context_payload() {
    $site_name = get_bloginfo( 'name' );
    $title     = wp_get_document_title();
    $url       = home_url( add_query_arg( array(), $GLOBALS['wp']->request ?? '' ) );
    $type      = 'website';
    $desc      = '';
    $image     = null;
    $robots    = 'index, follow';

    if ( is_search() ) {
        $query_text = trim( (string) get_search_query() );
        $desc       = 'Keresesi talalatok: ' . $query_text . ' | ' . $site_name;
        $url        = get_search_link( $query_text );
        $type       = 'website';
        $robots     = 'noindex, follow';
    } elseif ( is_home() || is_front_page() ) {
        $title = ex3d_get_front_page_seo_title();
        $desc = ex3d_get_front_page_seo_description();
        if ( '' === $desc ) {
            $desc = get_bloginfo( 'description' );
        }
        $url  = home_url( '/' );
        $type = 'website';
    } elseif ( function_exists( 'is_shop' ) && is_shop() ) {
        $shop_id = (int) wc_get_page_id( 'shop' );
        $desc    = ex3d_seo_clean_description( get_post_field( 'post_excerpt', $shop_id ), 200 );
        if ( '' === $desc ) {
            $desc = ex3d_seo_clean_description( get_post_field( 'post_content', $shop_id ), 200 );
        }
        $url   = get_permalink( $shop_id );
        $type  = 'website';
        $image = ex3d_seo_image_from_post( $shop_id );
    } elseif ( is_singular() ) {
        $post_id = get_queried_object_id();
        $desc    = ex3d_seo_clean_description( get_post_field( 'post_excerpt', $post_id ), 200 );
        if ( '' === $desc ) {
            $desc = ex3d_seo_clean_description( get_post_field( 'post_content', $post_id ), 200 );
        }
        $url   = get_permalink( $post_id );
        $type  = 'website';
        if ( function_exists( 'is_product' ) && is_product() ) {
            $type = 'product';
        } elseif ( is_singular( 'post' ) ) {
            $type = 'article';
        }
        $image = ex3d_seo_image_from_post( $post_id );

        if ( function_exists( 'is_product' ) && is_product() ) {
            $product = wc_get_product( $post_id );
            if ( $product ) {
                $short_desc = $product->get_short_description();
                if ( '' !== trim( wp_strip_all_tags( $short_desc ) ) ) {
                    $desc = ex3d_seo_clean_description( $short_desc, 200 );
                }
            }
        }
    } elseif ( is_category() || is_tag() || is_tax() ) {
        $term = get_queried_object();
        if ( $term && ! is_wp_error( $term ) ) {
            $term_link = get_term_link( $term );
            if ( ! is_wp_error( $term_link ) ) {
                $url = $term_link;
            }

            $desc = ex3d_seo_clean_description( term_description( $term ), 200 );
            if ( '' === $desc ) {
                $desc = ex3d_seo_clean_description( (string) $term->name, 200 );
            }

            if ( 'product_cat' === $term->taxonomy || 'product_tag' === $term->taxonomy ) {
                $type = 'product.group';
            }
        }
    } elseif ( is_post_type_archive() ) {
        $post_type = get_query_var( 'post_type' );
        $post_type = is_array( $post_type ) ? reset( $post_type ) : $post_type;
        if ( $post_type ) {
            $archive_obj = get_post_type_object( $post_type );
            $desc        = $archive_obj && ! empty( $archive_obj->description )
                ? ex3d_seo_clean_description( $archive_obj->description, 200 )
                : '';
            $archive_url = get_post_type_archive_link( $post_type );
            if ( $archive_url ) {
                $url = $archive_url;
            }
        }
    }

    if ( '' === $desc ) {
        $desc = get_bloginfo( 'description' );
    }

    if ( '' === $desc && is_singular() ) {
        $desc = ex3d_seo_clean_description( get_the_title( get_queried_object_id() ), 200 );
    }

    if ( ! $image ) {
        $image = ex3d_seo_default_image();
    }

    return array(
        'title'     => $title,
        'desc'      => $desc,
        'url'       => $url,
        'type'      => $type,
        'image'     => $image,
        'site_name' => $site_name,
        'locale'    => str_replace( '_', '-', get_locale() ),
        'robots'    => $robots,
    );
}

/**
 * Output global meta description + Open Graph + Twitter cards.
 */
function ex3d_output_global_seo_meta() {
    if ( is_admin() || is_feed() || is_robots() || is_trackback() || ex3d_is_seo_plugin_active() ) {
        return;
    }

    $payload = ex3d_get_seo_context_payload();
    if ( empty( $payload['title'] ) || empty( $payload['url'] ) ) {
        return;
    }

    echo "\n";
    echo '<meta name="description" content="' . esc_attr( $payload['desc'] ) . '" />' . "\n";
    echo '<meta name="robots" content="' . esc_attr( $payload['robots'] ) . '" />' . "\n";
    echo '<link rel="canonical" href="' . esc_url( $payload['url'] ) . '" />' . "\n";

    echo '<meta property="og:type" content="' . esc_attr( $payload['type'] ) . '" />' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr( $payload['site_name'] ) . '" />' . "\n";
    echo '<meta property="og:locale" content="' . esc_attr( $payload['locale'] ) . '" />' . "\n";
    echo '<meta property="og:title" content="' . esc_attr( $payload['title'] ) . '" />' . "\n";
    echo '<meta property="og:description" content="' . esc_attr( $payload['desc'] ) . '" />' . "\n";
    echo '<meta property="og:url" content="' . esc_url( $payload['url'] ) . '" />' . "\n";

    if ( ! empty( $payload['image']['url'] ) ) {
        echo '<meta property="og:image" content="' . esc_url( $payload['image']['url'] ) . '" />' . "\n";
        if ( ! empty( $payload['image']['width'] ) ) {
            echo '<meta property="og:image:width" content="' . esc_attr( (string) (int) $payload['image']['width'] ) . '" />' . "\n";
        }
        if ( ! empty( $payload['image']['height'] ) ) {
            echo '<meta property="og:image:height" content="' . esc_attr( (string) (int) $payload['image']['height'] ) . '" />' . "\n";
        }
    }

    echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr( $payload['title'] ) . '" />' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr( $payload['desc'] ) . '" />' . "\n";

    if ( ! empty( $payload['image']['url'] ) ) {
        echo '<meta name="twitter:image" content="' . esc_url( $payload['image']['url'] ) . '" />' . "\n";
    }
}
add_action( 'wp_head', 'ex3d_output_global_seo_meta', 2 );

/**
 * Override document title on front page with brand-focused SEO title.
 */
function ex3d_filter_document_title( $title ) {
    if ( is_admin() ) {
        return $title;
    }

    if ( is_home() || is_front_page() ) {
        $custom_title = ex3d_get_front_page_seo_title();
        if ( '' !== $custom_title ) {
            return $custom_title;
        }
    }

    return $title;
}
add_filter( 'pre_get_document_title', 'ex3d_filter_document_title', 20 );

/**
 * Output Product JSON-LD schema on single product pages.
 */
function ex3d_output_product_schema_jsonld() {
    if ( is_admin() || is_feed() || is_robots() || is_trackback() || ex3d_is_seo_plugin_active() ) {
        return;
    }

    if ( ! function_exists( 'is_product' ) || ! is_product() ) {
        return;
    }

    global $post;
    if ( ! $post instanceof WP_Post ) {
        return;
    }

    $product = wc_get_product( $post->ID );
    if ( ! $product ) {
        return;
    }

    $site_name   = get_bloginfo( 'name' );
    $url         = get_permalink( $post );
    $currency    = get_woocommerce_currency();
    $in_stock    = $product->is_in_stock();
    $stock_state = $in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';

    $short_desc = $product->get_short_description();
    $long_desc  = $product->get_description();
    $desc_raw   = '' !== trim( wp_strip_all_tags( $short_desc ) ) ? $short_desc : $long_desc;

    $image_url = '';
    $image_id  = $product->get_image_id();
    if ( $image_id ) {
        $image_url = wp_get_attachment_image_url( $image_id, 'full' );
    }

    if ( ! $image_url && has_post_thumbnail( $post ) ) {
        $image_url = get_the_post_thumbnail_url( $post, 'full' );
    }

    $price = '';
    if ( $product->is_type( 'variable' ) ) {
        $price = (string) $product->get_variation_price( 'min', true );
    } else {
        $price = (string) wc_get_price_to_display( $product );
    }

    if ( '' === $price ) {
        $price = (string) $product->get_price();
    }

    $schema = array(
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        'name'        => $product->get_name(),
        'description' => ex3d_seo_clean_description( $desc_raw, 500 ),
        'url'         => $url,
        'sku'         => $product->get_sku() ? $product->get_sku() : (string) $product->get_id(),
        'brand'       => array(
            '@type' => 'Brand',
            'name'  => $site_name,
        ),
        'offers'      => array(
            '@type'           => 'Offer',
            'url'             => $url,
            'priceCurrency'   => $currency,
            'price'           => wc_format_decimal( $price, wc_get_price_decimals() ),
            'availability'    => $stock_state,
            'itemCondition'   => 'https://schema.org/NewCondition',
            'priceValidUntil' => gmdate( 'Y-m-d', strtotime( '+1 year' ) ),
        ),
    );

    if ( $image_url ) {
        $schema['image'] = array( $image_url );
    }

    $rating_count = (int) $product->get_rating_count();
    $avg_rating   = (float) $product->get_average_rating();

    if ( $rating_count > 0 && $avg_rating > 0 ) {
        $schema['aggregateRating'] = array(
            '@type'       => 'AggregateRating',
            'ratingValue' => wc_format_decimal( $avg_rating, 2 ),
            'reviewCount' => $rating_count,
        );
    }

    echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}
add_action( 'wp_head', 'ex3d_output_product_schema_jsonld', 5 );
