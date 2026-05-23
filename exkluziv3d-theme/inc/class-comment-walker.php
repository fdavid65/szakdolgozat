<?php
/**
 * Egyedi Comment Walker a Bootstrap 5 elrendezéshez.
 */

if (!class_exists('Exkluziv3D_Comment_Walker')) {
    class Exkluziv3D_Comment_Walker extends Walker_Comment {
        
        protected function html5_comment( $comment, $depth, $args ) {
            $tag = ( 'div' === $args['style'] ) ? 'div' : 'li';
            ?>
            <<?php echo $tag; ?> id="comment-<?php comment_ID(); ?>" <?php comment_class( $this->has_children ? 'parent mb-3' : 'mb-3', $comment ); ?>>
                <article id="div-comment-<?php comment_ID(); ?>" class="comment-body d-flex p-3 rounded border bg-light">
                    <div class="flex-shrink-0 me-3">
                        <?php if ( 0 != $args['avatar_size'] ) echo get_avatar( $comment, $args['avatar_size'], '', '', ['class' => 'rounded-circle shadow-sm'] ); ?>
                    </div>

                    <div class="flex-grow-1">
                        <div class="comment-meta d-flex justify-content-between align-items-center mb-2">
                            <div class="comment-author vcard">
                                <?php printf( '<b class="fn text-dark">%s</b>', get_comment_author_link( $comment ) ); ?>
                            </div>

                            <div class="comment-metadata small text-muted">
                                <a href="<?php echo esc_url( get_comment_link( $comment, $args ) ); ?>" class="text-muted text-decoration-none">
                                    <time datetime="<?php comment_time( 'c' ); ?>">
                                        <?php printf( '%1$s - %2$s', get_comment_date( '', $comment ), get_comment_time() ); ?>
                                    </time>
                                </a>
                                <?php edit_comment_link( __( 'Szerkesztés' ), ' <span class="edit-link ms-2">', '</span>' ); ?>
                            </div>
                        </div>

                        <div class="comment-content text-secondary">
                             <?php if ( '0' == $comment->comment_approved ) : ?>
                                <div class="alert alert-warning py-1 px-2 small mb-2"><?php _e( 'A hozzászólásod moderálásra vár.' ); ?></div>
                            <?php endif; ?>
                            <?php comment_text(); ?>
                        </div>

                        <?php
                        comment_reply_link(
                            array_merge(
                                $args,
                                array(
                                    'add_below' => 'div-comment',
                                    'depth'     => $depth,
                                    'max_depth' => $args['max_depth'],
                                    'before'    => '<div class="reply mt-2 text-end">',
                                    'after'     => '</div>',
                                    'reply_text' => '<i class="bi bi-reply-fill"></i> Válasz',
                                    'class'      => 'btn btn-sm btn-outline-primary border-0'
                                )
                            )
                        );
                        ?>
                    </div>
                </article>
            <?php
        }
    }
}