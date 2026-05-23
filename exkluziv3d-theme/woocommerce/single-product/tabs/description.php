<?php
/**
 * Description tab
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 2.0.0
 */

defined( 'ABSPATH' ) || exit;

global $post;

$heading = apply_filters( 'woocommerce_product_description_heading', __( 'Description', 'woocommerce' ) );

$description_content = apply_filters( 'the_content', $post->post_content );

$ex3d_merge_classes = static function ( $tag, $attrs, $classes ) {
    $class_string = trim( preg_replace( '/\s+/', ' ', $classes ) );

    if ( preg_match( '/\bclass=("|\')(.*?)\1/i', $attrs, $matches ) ) {
        $existing_classes = preg_split( '/\s+/', trim( $matches[2] ) );
        $new_classes      = preg_split( '/\s+/', $class_string );
        $merged_classes   = array_unique( array_filter( array_merge( $existing_classes, $new_classes ) ) );
        $merged_attr      = 'class="' . esc_attr( implode( ' ', $merged_classes ) ) . '"';
        $attrs            = preg_replace( '/\bclass=("|\')(.*?)\1/i', $merged_attr, $attrs, 1 );
    } else {
        $attrs .= ' class="' . esc_attr( $class_string ) . '"';
    }

    return '<' . $tag . $attrs . '>';
};

$description_content = preg_replace_callback(
    '/<h3\b([^>]*)>/i',
    static function ( $matches ) use ( $ex3d_merge_classes ) {
        return '<hr class="my-4">' . $ex3d_merge_classes( 'h3', $matches[1], 'h5 fw-semibold mt-4 mb-2' );
    },
    $description_content
);

$description_content = preg_replace_callback(
    '/<h2\b([^>]*)>/i',
    static function ( $matches ) use ( $ex3d_merge_classes ) {
        return $ex3d_merge_classes( 'h2', $matches[1], 'h3 fw-semibold mb-3' );
    },
    $description_content
);

$description_content = preg_replace_callback(
    '/<p\b([^>]*)>/i',
    static function ( $matches ) use ( $ex3d_merge_classes ) {
        return $ex3d_merge_classes( 'p', $matches[1], 'text-muted mb-3' );
    },
    $description_content
);

$description_content = preg_replace_callback(
    '/<ul\b([^>]*)>/i',
    static function ( $matches ) use ( $ex3d_merge_classes ) {
        return $ex3d_merge_classes( 'ul', $matches[1], 'ps-3 mb-4' );
    },
    $description_content
);

$description_content = preg_replace_callback(
    '/<ol\b([^>]*)>/i',
    static function ( $matches ) use ( $ex3d_merge_classes ) {
        return $ex3d_merge_classes( 'ol', $matches[1], 'ps-3 mb-4' );
    },
    $description_content
);

$description_content = preg_replace_callback(
    '/<li\b([^>]*)>/i',
    static function ( $matches ) use ( $ex3d_merge_classes ) {
        return $ex3d_merge_classes( 'li', $matches[1], 'mb-2' );
    },
    $description_content
);
?>

<div class="product-description container">
    <div class="row">
        <div class="col">
            <?php if ( $heading ) : ?>
                <h2 class="h3 fw-semibold mb-3"><?php echo esc_html( $heading ); ?></h2>
            <?php endif; ?>

            <?php echo wp_kses_post( $description_content ); ?>
        </div>
    </div>
</div>
