<?php

/* Hozzászólások sablon */

if ( post_password_required() ) { return; } ?>

<div id="comments" class="comments-area mt-5 pt-5 border-top">

	<?php if ( have_comments() ) : ?>
		<h3 class="comments-title mb-4 h4 fw-bold">
			<?php
			$comments_number = get_comments_number();
			if ( '1' === $comments_number ) {
				printf( _x( 'Egy vélemény a(z) &ldquo;%s&rdquo; bejegyzéshez', 'comments title', 'exkluziv3d-theme' ), get_the_title() );
			} else {
				printf(
					/* 1: number of comments, 2: post title */
					_nx(
						'%1$s vélemény a(z) &ldquo;%2$s&rdquo; bejegyzéshez',
						'%1$s vélemény a(z) &ldquo;%2$s&rdquo; bejegyzéshez',
						$comments_number,
						'comments title',
						'exkluziv3d-theme'
					),
					number_format_i18n( $comments_number ),
					get_the_title()
				);
			}
			?>
		</h3>

		<ol class="comment-list list-unstyled ps-0">
			<?php
				wp_list_comments(
					array(
						'style'       => 'ol',
						'short_ping'  => true,
						'avatar_size' => 50,
                        'walker'      => new Exkluziv3D_Comment_Walker(),
					)
				);
			?>
		</ol>

        <!-- Lapozó -->
		<?php if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) : ?>
            <nav class="navigation comment-navigation d-flex justify-content-between mb-4">
                <div class="nav-previous"><?php previous_comments_link( __( '&larr; Régebbi vélemények', 'exkluziv3d-theme' ) ); ?></div>
                <div class="nav-next"><?php next_comments_link( __( 'Újabb vélemények &rarr;', 'exkluziv3d-theme' ) ); ?></div>
            </nav>
        <?php endif; ?>

	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() && post_type_supports( get_post_type(), 'comments' ) ) : ?>
		<p class="no-comments alert alert-info"><?php _e( 'A hozzászólások le vannak tiltva.', 'exkluziv3d-theme' ); ?></p>
	<?php endif; ?>

    <!-- Hozzászólás form -->
	<?php
	comment_form( array(
        'class_form'           => 'comment-form mt-4',
        'title_reply'          => __( 'Szólj hozzá!', 'exkluziv3d-theme' ),
        'title_reply_before'   => '<h4 id="reply-title" class="comment-reply-title fw-bold mb-3">',
        'title_reply_after'    => '</h4>',
        'submit_button'        => '<button name="%1$s" type="submit" id="%2$s" class="%3$s">%4$s</button>',
        'submit_field'         => '<div class="form-submit mt-3">%1$s %2$s</div>',
        'class_submit'         => 'btn btn-primary',
        'comment_field'        => '<div class="comment-form-comment mb-3"><label for="comment" class="form-label">' . _x( 'Hozzászólás', 'noun', 'exkluziv3d-theme' ) . '</label><textarea id="comment" name="comment" cols="45" rows="5" class="form-control" required="required"></textarea></div>',
    ) );
	?>

</div>