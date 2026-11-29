<?php
/**
 * Fallback template: tag pages, search results, plain pages and "not found".
 */
get_header();

if ( is_singular() ) :
	while ( have_posts() ) :
		the_post();
		?>
		<article class="post wrap-narrow">
			<header class="post-header">
				<h1 class="post-title"><?php the_title(); ?></h1>
			</header>
			<div class="post-content"><?php the_content(); ?></div>
		</article>
		<?php
	endwhile;
else :
	if ( is_tag() ) {
		$irh_kicker  = 'Tag';
		$irh_heading = single_tag_title( '', false );
	} elseif ( is_search() ) {
		$irh_kicker  = 'Search';
		$irh_heading = '“' . get_search_query() . '”';
	} elseif ( is_404() ) {
		$irh_kicker  = 'Error 404';
		$irh_heading = 'Page not found';
	} elseif ( is_archive() ) {
		$irh_kicker  = 'Archive';
		$irh_heading = wp_strip_all_tags( get_the_archive_title() );
	} else {
		$irh_kicker  = '';
		$irh_heading = 'The Blog';
	}
	?>
	<section class="blog blog-archive wrap-narrow">
		<header class="page-header">
			<?php if ( $irh_kicker ) : ?>
				<p class="kicker"><?php echo esc_html( $irh_kicker ); ?></p>
			<?php endif; ?>
			<h1 class="page-title"><?php echo esc_html( $irh_heading ); ?></h1>
		</header>

		<?php if ( have_posts() ) : ?>
			<ul class="cards">
				<?php
				while ( have_posts() ) {
					the_post();
					echo '<li>';
					get_template_part( 'template-parts/card' );
					echo '</li>';
				}
				?>
			</ul>
			<?php the_posts_pagination( [ 'prev_text' => '← Newer', 'next_text' => 'Older →' ] ); ?>
		<?php else : ?>
			<p class="empty"><?php echo is_404() ? 'That page doesn’t exist.' : 'Nothing here yet.'; ?></p>
		<?php endif; ?>

		<p class="post-back"><a href="<?php echo esc_url( home_url( '/#blog' ) ); ?>">← All posts</a></p>
	</section>
	<?php
endif;

get_footer();
