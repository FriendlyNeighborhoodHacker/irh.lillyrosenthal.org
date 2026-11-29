<?php
/**
 * One blog card: title, tags, first three lines, read length.
 * Expects to run inside the loop.
 *
 * Pass [ 'featured' => true ] for the large "latest post" card on the homepage.
 */
$irh_post     = get_post();
$irh_featured = ! empty( $args['featured'] );
$irh_heading  = $irh_featured ? 'h2' : 'h3';
?>
<article class="card<?php echo $irh_featured ? ' card-featured' : ''; ?>">
	<?php if ( $irh_featured ) : ?>
		<p class="card-kicker">Latest post</p>
	<?php endif; ?>
	<<?php echo $irh_heading; ?> class="card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></<?php echo $irh_heading; ?>>
	<?php echo irh_tags_html( $irh_post->ID ); // phpcs:ignore -- escaped in helper ?>
	<p class="card-excerpt"><?php echo esc_html( irh_card_excerpt( $irh_post ) ); ?></p>
	<p class="card-meta"><?php echo esc_html( irh_read_length( $irh_post->ID ) ); ?></p>
	<?php echo irh_post_actions_html( $irh_post->ID ); // phpcs:ignore -- escaped in helper ?>
</article>
