<?php
/**
 * Homepage: hero with the newest post overlapping its bottom edge, then the
 * rest of the blog cards (newest first).
 */
get_header();

$irh_hero         = get_header_image();

$irh_posts = new WP_Query( [
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => -1,
	'orderby'             => 'date',
	'order'               => 'DESC',
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
] );
$irh_has_posts = $irh_posts->have_posts();
?>

<section class="hero<?php echo $irh_has_posts ? ' hero-with-latest' : ''; ?>" aria-labelledby="hero-title">
	<?php if ( $irh_hero ) : ?>
		<img class="hero-image" src="<?php echo esc_url( $irh_hero ); ?>" alt="" fetchpriority="high">
	<?php endif; ?>
	<div class="hero-text">
		<h1 id="hero-title"><?php echo esc_html( IRH_PROJECT_TITLE ); ?></h1>
		<p class="hero-byline">by <?php echo esc_html( IRH_PROJECT_AUTHOR ); ?></p>
	</div>
</section>

<div class="blog wrap-narrow" id="blog">
	<?php if ( $irh_has_posts ) : ?>
		<div class="latest">
			<?php
			$irh_posts->the_post();
			get_template_part( 'template-parts/card', null, [ 'featured' => true ] );
			?>
		</div>
	<?php endif; ?>

	<?php if ( isset( $_GET['removed'] ) ) : ?>
		<p class="notice" role="status">The post was removed. (It stays in the WordPress trash for 30 days in case that was a mistake.)</p>
	<?php endif; ?>

	<?php if ( $irh_posts->have_posts() ) : ?>
		<ul class="cards cards-earlier" aria-label="Earlier posts">
			<?php
			while ( $irh_posts->have_posts() ) {
				$irh_posts->the_post();
				echo '<li>';
				get_template_part( 'template-parts/card' );
				echo '</li>';
			}
			?>
		</ul>
	<?php elseif ( ! $irh_has_posts ) : ?>
		<p class="empty">
			No posts yet.
			<?php if ( irh_can_edit() ) : ?>
				<a href="<?php echo esc_url( irh_url( 'write' ) ); ?>">Write the first one.</a>
			<?php else : ?>
				The first one is on its way.
			<?php endif; ?>
		</p>
	<?php endif; ?>
	<?php wp_reset_postdata(); ?>
</div>

<?php
get_footer();
