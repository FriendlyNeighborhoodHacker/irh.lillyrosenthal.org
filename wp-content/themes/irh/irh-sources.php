<?php
/**
 * Sources: every work cited across the blog, alphabetical, no duplicates.
 */
get_header();

$irh_sources = irh_get_all_cited_sources();
$irh_count   = count( $irh_sources );
?>
<section class="sources wrap-narrow">
	<header class="page-header">
		<p class="kicker">Bibliography</p>
		<h1 class="page-title">Sources</h1>
		<p class="page-sub">
			<?php if ( $irh_count ) : ?>
				<?php echo esc_html( sprintf( _n( '%d work', '%d works', $irh_count, 'irh' ), $irh_count ) ); ?> cited across the blog, in alphabetical order.
			<?php else : ?>
				Every work cited across the blog, in alphabetical order.
			<?php endif; ?>
		</p>
	</header>

	<?php if ( $irh_sources ) : ?>
		<ul class="citations citations-all">
			<?php foreach ( $irh_sources as $irh_source ) : ?>
				<li>
					<?php echo irh_format_citation( $irh_source->post_title ); // phpcs:ignore -- escaped in helper ?>
					<span class="cited-in">Cited in:
						<?php
						$irh_links = [];
						foreach ( $irh_source->cited_in as $irh_post_id ) {
							$irh_links[] = sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $irh_post_id ) ), esc_html( get_the_title( $irh_post_id ) ) );
						}
						echo implode( '; ', $irh_links ); // phpcs:ignore -- escaped above
						?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p class="empty">No sources yet. They appear here as posts cite them.</p>
	<?php endif; ?>
</section>
<?php
get_footer();
