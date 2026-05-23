<?php
/**
 * 3D Nyomtatott Ajándékajánló
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action('wp_ajax_get_recommendations', 'exkluziv3d_quiz_handler');
add_action('wp_ajax_nopriv_get_recommendations', 'exkluziv3d_quiz_handler');

function exkluziv3d_quiz_handler() {
    check_ajax_referer( 'exkluziv3d_quiz_nonce', 'security' );

    $survey = isset( $_POST['user_survey'] ) && is_array( $_POST['user_survey'] )
        ? wc_clean( wp_unslash( $_POST['user_survey'] ) )
        : [];

    if ( empty( $survey ) ) {
        wp_send_json_error( [ 'message' => 'Hiányzó adatok.' ] );
    }

    $results = exkluziv3d_evaluate_quiz( $survey );

    wp_send_json_success( $results );
}

function exkluziv3d_evaluate_quiz( $user_data ) {
    $recommendations = [];
    $max_score = 0;

    $products = get_posts( [
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'fields'         => 'ids',
    ] );

    foreach ( $products as $product_id ) {
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            continue;
        }

        if ( ! exkluziv3d_passes_hard_filters( $product, $user_data ) ) {
            continue;
        }

        $score = exkluziv3d_calculate_product_score( $product, $user_data );

        if ( $score > 0 ) {
            $max_score = max( $max_score, $score );
            $recommendations[] = [
                'id'    => $product_id,
                'score' => $score,
                'name'  => $product->get_name(),
                'url'   => get_permalink($product_id),
                'price' => $product->get_price_html(),
                'image' => get_the_post_thumbnail_url($product_id, 'woocommerce_thumbnail') ?: wc_placeholder_img_src()
            ];
        }
    }

    if ( empty( $recommendations ) ) {
        return [];
    }

    foreach ( $recommendations as &$recommendation ) {
        $recommendation['match_percentage'] = exkluziv3d_normalize_score(
            (int) $recommendation['score'],
            (int) $max_score
        );
    }
    unset( $recommendation );

    usort( $recommendations, function ( $a, $b ) {
        return $b['match_percentage'] <=> $a['match_percentage'];
    } );

    return array_slice( $recommendations, 0, 3 );
}


function exkluziv3d_calculate_product_score( $product, $user_data ) {
    $score = 0;
    $product_id = $product->get_id();
    $goal = sanitize_text_field( $user_data['goal'] ?? '' );
    $recipient = sanitize_text_field( $user_data['recipient'] ?? '' );
    $style_priority = sanitize_text_field( $user_data['style_priority'] ?? '' );
    $wants_personalization = sanitize_text_field( $user_data['personalization'] ?? 'no' );

    // Heuristic step 1: recipient alignment has the strongest baseline relevance.
    if ( exkluziv3d_recipient_matches_target_group( $product_id, $recipient ) ) {
        $score += 50;
    }

    // Heuristic step 2: intent alignment captures the gifting purpose context.
    if ( exkluziv3d_has_any_term_match( $product_id, $goal, [ 'pa_goal', 'pa_occasion', 'product_tag' ] ) ) {
        $score += 30;
    }

    // Heuristic step 3: style/function trade-off uses a weighted matrix.
    $utility_score = (int) get_post_meta( $product_id, '_utility_score', true );
    if ( $utility_score <= 0 ) {
        $utility_score = 3;
    }
    $utility_score = max( 1, min( 5, $utility_score ) );
    $decor_score = 6 - $utility_score;

    if ( 'function' === $style_priority ) {
        $score += ( $utility_score * 15 ) + ( $decor_score * 5 );
    } elseif ( 'style' === $style_priority ) {
        $score += ( $decor_score * 15 ) + ( $utility_score * 5 );
    } else {
        $score += ( $utility_score * 10 ) + ( $decor_score * 10 );
    }

    // Heuristic step 4: personalization bonus applies only when explicitly requested.
    $is_personalizable = exkluziv3d_is_personalizable_product( $product_id );
    if ( 'yes' === $wants_personalization && $is_personalizable ) {
        $score += 20;
    }

    return $score;
}

function exkluziv3d_recipient_matches_target_group( $product_id, $recipient ) {
    if ( empty( $recipient ) ) {
        return false;
    }

    $recipient_map = [
        'partner'           => 'partner',
        'friend'            => 'friend',
        'friend_colleague'  => 'friend',
        'parent'            => 'parent',
        'parent_grandparent'=> 'parent',
    ];

    $recipient_key = sanitize_key( $recipient );
    $normalized_recipient = $recipient_map[ $recipient_key ] ?? $recipient_key;
    $target_groups = get_post_meta( $product_id, '_target_groups', true );
    $target_groups = is_array( $target_groups ) ? array_map( 'sanitize_key', $target_groups ) : [];

    return in_array( $normalized_recipient, $target_groups, true );
}

function exkluziv3d_passes_hard_filters( $product, $user_data ) {
    // Hard filter 1: unavailable products are not eligible recommendations.
    if ( ! $product->is_in_stock() ) {
        return false;
    }

    $urgency_limit = (int) ( $user_data['urgency'] ?? 168 );
    if ( $urgency_limit <= 0 ) {
        $urgency_limit = 168;
    }

    $product_id = $product->get_id();
    $print_time = (int) get_post_meta( $product_id, '_print_time_hours', true );
    if ( $print_time <= 0 ) {
        $print_time = 12;
    }

    // Hard filter 2: products outside the requested delivery window are excluded.
    if ( $print_time > $urgency_limit ) {
        return false;
    }

    return true;
}

function exkluziv3d_normalize_score( $score, $max_score ) {
    if ( $max_score <= 0 ) {
        return 0;
    }

    $percentage = (int) round( ( $score / $max_score ) * 100 );
    return max( 0, min( 100, $percentage ) );
}

function exkluziv3d_has_any_term_match( $product_id, $term_slug, $taxonomies ) {
    if ( empty( $term_slug ) ) {
        return false;
    }

    foreach ( $taxonomies as $taxonomy ) {
        if ( taxonomy_exists( $taxonomy ) && has_term( $term_slug, $taxonomy, $product_id ) ) {
            return true;
        }
    }

    return false;
}

function exkluziv3d_is_personalizable_product( $product_id ) {
    $custom_upload = get_post_meta( $product_id, '_enable_custom_upload', true );
    $legacy_flag = get_post_meta( $product_id, '_is_customizable', true );

    return ( 'yes' === $custom_upload ) || ( 'yes' === $legacy_flag );
}


add_action( 'woocommerce_product_options_general_product_data', function () {
    $saved_target_groups = get_post_meta( get_the_ID(), '_target_groups', true );
    $saved_target_groups = is_array( $saved_target_groups ) ? $saved_target_groups : [];

    echo '<div class="options_group">';
    echo '<hr><h4>Ajándékajánló beállítások</h4>';

    woocommerce_wp_select( [
        'id'      => '_utility_score',
        'label'   => 'Hasznossági pontszám (1-5)',
        'options' => [
            '1' => '1 - Dekor',
            '2' => '2',
            '3' => '3 - Vegyes',
            '4' => '4',
            '5' => '5 - Praktikus',
        ],
    ] );

    woocommerce_wp_checkbox( [
        'id'    => '_is_customizable',
        'label' => 'Személyre szabható?',
    ] );

    woocommerce_wp_text_input( [
        'id'    => '_print_time_hours',
        'label' => 'Nyomtatási idő (óra)',
        'type'  => 'number',
    ] );

    $target_group_options = [
        'partner' => 'Páromnak',
        'friend'  => 'Barátnak / Kollégának',
        'parent'  => 'Szülőnek / Nagyszülőnek',
    ];

    echo '<p class="form-field">';
    echo '<label>Kinek ajánlott?</label>';
    echo '<span class="wrap" style="display:block; padding-top:6px;">';
    foreach ( $target_group_options as $value => $label ) {
        printf(
            '<label style="display:block; margin:0 0 6px 0;"><input type="checkbox" name="_target_groups[]" value="%1$s" %2$s /> %3$s</label>',
            esc_attr( $value ),
            checked( in_array( $value, $saved_target_groups, true ), true, false ),
            esc_html( $label )
        );
    }
    echo '</span>';
    echo '</p>';

    echo '</div>';
} );

add_action( 'woocommerce_process_product_meta', function ( $post_id ) {
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    update_post_meta( $post_id, '_utility_score', absint( $_POST['_utility_score'] ?? 3 ) );
    update_post_meta( $post_id, '_is_customizable', isset( $_POST['_is_customizable'] ) ? 'yes' : 'no' );
    update_post_meta( $post_id, '_print_time_hours', absint( $_POST['_print_time_hours'] ?? 0 ) );

    $allowed_target_groups = [ 'partner', 'friend', 'parent' ];
    $target_groups_raw = isset( $_POST['_target_groups'] ) && is_array( $_POST['_target_groups'] )
        ? wp_unslash( $_POST['_target_groups'] )
        : [];
    $target_groups = array_values(
        array_intersect(
            $allowed_target_groups,
            array_map( 'sanitize_key', $target_groups_raw )
        )
    );
    update_post_meta( $post_id, '_target_groups', $target_groups );

} );
