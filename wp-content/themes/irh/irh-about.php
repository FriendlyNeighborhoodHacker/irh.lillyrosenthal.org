<?php
/**
 * About: the research question behind the project.
 */
get_header();
?>
<section class="about wrap-narrow">
	<header class="page-header">
		<p class="kicker">About</p>
		<h1 class="page-title">The research question</h1>
		<p class="page-sub"><?php echo esc_html( IRH_PROJECT_TITLE ); ?>, by <?php echo esc_html( IRH_PROJECT_AUTHOR ); ?></p>
	</header>

	<p class="intro-text"><?php echo esc_html( IRH_PROJECT_INTRO ); ?></p>

	<p class="post-back"><a href="<?php echo esc_url( home_url( '/#blog' ) ); ?>">Read the blog →</a></p>
</section>
<?php
get_footer();
