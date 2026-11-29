<?php
/**
 * A single blog post: title, date, read length, tags, content, works cited, tags.
 */
get_header();

while ( have_posts() ) :
	the_post();
	$irh_id      = get_the_ID();
	$irh_tags    = irh_tags_html( $irh_id );
	$irh_sources = irh_get_post_sources( $irh_id );
	?>
	<article class="post wrap-narrow">
		<header class="post-header">
			<h1 class="post-title"><?php the_title(); ?></h1>
			<p class="post-dateline">
				<time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( get_the_date( 'F j, Y' ) ); ?></time>
			</p>
			<p class="post-read"><?php echo esc_html( irh_read_length( $irh_id ) ); ?></p>
			<?php echo $irh_tags; // phpcs:ignore -- escaped in helper ?>
			<?php echo irh_post_actions_html( $irh_id ); // phpcs:ignore -- escaped in helper ?>
		</header>

		<div class="post-content">
			<?php the_content(); ?>
		</div>

		<?php if ( $irh_sources ) : ?>
			<section class="works-cited" aria-labelledby="works-cited-title">
				<h2 id="works-cited-title">Works Cited</h2>
				<ul class="citations">
					<?php foreach ( $irh_sources as $irh_source ) : ?>
						<li><?php echo irh_format_citation( $irh_source->post_title ); // phpcs:ignore -- escaped in helper ?></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<footer class="post-footer">
			<?php echo $irh_tags; // phpcs:ignore -- escaped in helper ?>
			<p class="post-back"><a href="<?php echo esc_url( home_url( '/#blog' ) ); ?>">← All posts</a></p>
		</footer>
	</article>
	<?php
endwhile;

get_footer();
