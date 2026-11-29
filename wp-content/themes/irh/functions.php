<?php
/**
 * IRH theme setup.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IRH_VERSION', '1.1.0' );

// The WordPress username behind the "Sign in as Lilly" button.
if ( ! defined( 'IRH_AUTHOR_LOGIN' ) ) {
	define( 'IRH_AUTHOR_LOGIN', 'lilly' );
}

require __DIR__ . '/inc/template-tags.php';
require __DIR__ . '/inc/sources.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/editor.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', [ 'search-form', 'gallery', 'caption', 'style', 'script' ] );

	// The hero photo can be swapped under Appearance → Customize → Header Image.
	add_theme_support( 'custom-header', [
		'default-image' => get_theme_file_uri( 'assets/img/hero_image.jpeg' ),
		'width'         => 2000,
		'height'        => 1200,
		'flex-width'    => true,
		'flex-height'   => true,
		'header-text'   => false,
	] );
} );

// The site has its own top bar, so the WordPress toolbar stays out of the way.
add_filter( 'show_admin_bar', '__return_false' );

add_action( 'wp_enqueue_scripts', function () {
	// Version is null on purpose: these URLs must be passed through untouched.
	wp_enqueue_style(
		'irh-fonts',
		'https://fonts.googleapis.com/css2?family=Libre+Franklin:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,700;0,900;1,500;1,700&family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;1,8..60,400;1,8..60,600&family=Special+Elite&family=UnifrakturCook:wght@700&display=swap',
		[],
		null
	);
	wp_enqueue_style( 'irh-fonts-masthead', 'https://fonts.googleapis.com/css2?family=Manufacturing+Consent&display=swap', [], null );

	$css = get_theme_file_path( 'assets/css/main.css' );
	wp_enqueue_style( 'irh-main', get_theme_file_uri( 'assets/css/main.css' ), [], (string) filemtime( $css ) );

	$js = get_theme_file_path( 'assets/js/main.js' );
	wp_enqueue_script( 'irh-main', get_theme_file_uri( 'assets/js/main.js' ), [], (string) filemtime( $js ), true );

	if ( irh_is_page( 'write' ) ) {
		$editor_js = get_theme_file_path( 'assets/js/editor.js' );
		wp_enqueue_script( 'irh-editor', get_theme_file_uri( 'assets/js/editor.js' ), [], (string) filemtime( $editor_js ), true );
		wp_localize_script( 'irh-editor', 'IRH_EDITOR', [
			'library' => irh_all_source_texts(),
		] );
	}
} );

add_filter( 'wp_resource_hints', function ( $urls, $relation ) {
	if ( $relation === 'preconnect' ) {
		$urls[] = [ 'href' => 'https://fonts.gstatic.com', 'crossorigin' ];
	}
	return $urls;
}, 10, 2 );

/* -------------------------------------------------------------------------
 * The built-in pages: /about/, /sources/ and /write/
 * ---------------------------------------------------------------------- */

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'irh_page';
	return $vars;
} );

add_action( 'init', function () {
	add_rewrite_rule( '^about/?$', 'index.php?irh_page=about', 'top' );
	add_rewrite_rule( '^sources/?$', 'index.php?irh_page=sources', 'top' );
	add_rewrite_rule( '^write/?$', 'index.php?irh_page=write', 'top' );

	if ( get_option( 'irh_rewrite_version' ) !== IRH_VERSION ) {
		flush_rewrite_rules( false );
		update_option( 'irh_rewrite_version', IRH_VERSION );
	}
}, 20 );

/** Which built-in page is being shown ('about', 'sources', 'write' or ''). */
function irh_current_page(): string {
	$page = (string) get_query_var( 'irh_page' );
	return in_array( $page, [ 'about', 'sources', 'write' ], true ) ? $page : '';
}

function irh_is_page( string $page ): bool {
	return irh_current_page() === $page;
}

/** URL of a built-in page; works with or without pretty permalinks. */
function irh_url( string $page, array $args = [] ): string {
	$url = get_option( 'permalink_structure' )
		? home_url( '/' . $page . '/' )
		: add_query_arg( 'irh_page', $page, home_url( '/' ) );
	return $args ? add_query_arg( $args, $url ) : $url;
}

add_action( 'parse_query', function ( $query ) {
	if ( $query->is_main_query() && in_array( $query->get( 'irh_page' ), [ 'about', 'sources', 'write' ], true ) ) {
		$query->is_home = false;
	}
} );

// These pages exist even when the blog has no posts yet.
add_filter( 'pre_handle_404', function ( $handled, $query ) {
	return ( $query->is_main_query() && in_array( $query->get( 'irh_page' ), [ 'about', 'sources', 'write' ], true ) ) ? true : $handled;
}, 10, 2 );

add_action( 'template_redirect', function () {
	if ( irh_is_page( 'write' ) ) {
		if ( ! irh_can_edit() ) {
			wp_safe_redirect( add_query_arg( 'signin', 'required', home_url( '/' ) ) );
			exit;
		}
		nocache_headers();
	}
} );

add_filter( 'template_include', function ( $template ) {
	$page = irh_current_page();
	if ( $page ) {
		$found = locate_template( 'irh-' . $page . '.php' );
		if ( $found ) {
			return $found;
		}
	}
	return $template;
} );

add_filter( 'document_title_parts', function ( $parts ) {
	$page = irh_current_page();
	if ( $page === 'about' ) {
		$parts['title'] = 'About';
	} elseif ( $page === 'sources' ) {
		$parts['title'] = 'Sources';
	} elseif ( $page === 'write' ) {
		$parts['title'] = empty( $_GET['post'] ) ? 'New post' : 'Edit post';
	}
	if ( $page ) {
		unset( $parts['tagline'] );
		$parts['site'] = get_bloginfo( 'name' );
	}
	return $parts;
} );

add_filter( 'body_class', function ( $classes ) {
	$page = irh_current_page();
	if ( $page ) {
		$classes   = array_diff( $classes, [ 'home', 'blog' ] );
		$classes[] = 'irh-' . $page;
	}
	return $classes;
} );
