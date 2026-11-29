<?php
/**
 * Top bar (sign in), masthead and navigation.
 */
$irh_signed_in = irh_can_edit();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Skip to content</a>

<div class="topbar">
	<div class="wrap topbar-inner">
		<span class="topbar-date"><?php echo esc_html( wp_date( 'l, F j, Y' ) ); ?></span>
		<div class="topbar-actions">
			<?php if ( $irh_signed_in ) : ?>
				<span class="topbar-who">Signed in as <?php echo esc_html( wp_get_current_user()->display_name ); ?></span>
				<a class="btn btn-small btn-blue" href="<?php echo esc_url( irh_url( 'write' ) ); ?>">New post</a>
				<a class="topbar-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Sign out</a>
			<?php else : ?>
				<button type="button" class="topbar-link" data-open-dialog="signin-dialog">Sign in as Lilly</button>
			<?php endif; ?>
		</div>
	</div>
</div>

<header class="masthead">
	<div class="wrap">
		<a class="masthead-title" href="<?php echo esc_url( home_url( '/' ) ); ?>">Independent Research in History</a>
		<p class="masthead-sub">Automation, Unemployment <span aria-hidden="true">&amp;</span><span class="screen-reader-text">and</span> Public Policy <span class="masthead-dot" aria-hidden="true">·</span> A research journal by <?php echo esc_html( IRH_PROJECT_AUTHOR ); ?></p>
	</div>
</header>

<nav class="nav" aria-label="Main">
	<ul class="wrap nav-list">
		<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>>Home</a></li>
		<li><a href="<?php echo esc_url( home_url( '/#blog' ) ); ?>">Blog</a></li>
		<li><a href="<?php echo esc_url( irh_url( 'about' ) ); ?>"<?php echo irh_is_page( 'about' ) ? ' aria-current="page"' : ''; ?>>About</a></li>
		<li><a href="<?php echo esc_url( irh_url( 'sources' ) ); ?>"<?php echo irh_is_page( 'sources' ) ? ' aria-current="page"' : ''; ?>>Sources</a></li>
	</ul>
</nav>

<main id="main">
