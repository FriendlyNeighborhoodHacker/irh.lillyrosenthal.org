<?php
/**
 * Works cited.
 *
 * Every cited work is stored once, as an "irh_source" entry whose title is the
 * full citation. Posts point at the works they cite (post meta "irh_source",
 * one row per work), so a work used by several posts appears once on the
 * Sources page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'irh_source', [
		'labels'              => [
			'name'          => 'Works Cited',
			'singular_name' => 'Work',
			'add_new_item'  => 'Add work',
			'edit_item'     => 'Edit citation',
			'search_items'  => 'Search works',
		],
		'public'              => false,
		'show_ui'             => true, // Lets Lilly fix a typo in a citation from the dashboard.
		'show_in_menu'        => true,
		'menu_icon'           => 'dashicons-book-alt',
		'supports'            => [ 'title' ],
		'exclude_from_search' => true,
		'rewrite'             => false,
	] );
} );

/** Tidy a citation typed into the form. */
function irh_clean_citation( string $text ): string {
	return trim( sanitize_text_field( $text ) );
}

/** Form used to decide whether two citations are the same work. */
function irh_normalize_citation( string $text ): string {
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$text = str_replace( [ '*', '“', '”', '‘', '’', '"', "'" ], '', $text );
	$text = preg_replace( '/\s+/u', ' ', $text );
	$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	return trim( $text, " \t\n\r.,;" );
}

/**
 * Key used to alphabetize. As in a printed bibliography, leading quotes and
 * symbols are ignored, and so is a leading "A", "An" or "The".
 */
function irh_citation_sort_key( string $text ): string {
	$key = (string) preg_replace( '/^[^\p{L}\p{N}]+/u', '', irh_normalize_citation( $text ) );
	return (string) preg_replace( '/^(?:a|an|the)\s+/u', '', $key );
}

/** Citation as HTML: *asterisks* become italics and links become clickable. */
function irh_format_citation( string $text ): string {
	$html = esc_html( $text );
	$html = preg_replace( '/\*([^*]+)\*/', '<em>$1</em>', $html );
	return make_clickable( $html );
}

// Keep the "same work?" fingerprint current however a citation is saved.
add_action( 'save_post_irh_source', function ( $post_id, $post ) {
	update_post_meta( $post_id, 'irh_norm', md5( irh_normalize_citation( $post->post_title ) ) );
}, 10, 2 );

/** Find the stored work matching a citation, or add it. Returns its ID (0 if empty). */
function irh_get_or_create_source( string $citation ): int {
	$citation = irh_clean_citation( $citation );
	if ( $citation === '' ) {
		return 0;
	}
	$existing = get_posts( [
		'post_type'      => 'irh_source',
		'post_status'    => 'publish',
		'meta_key'       => 'irh_norm',
		'meta_value'     => md5( irh_normalize_citation( $citation ) ),
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	] );
	if ( $existing ) {
		return (int) $existing[0];
	}
	$id = wp_insert_post( wp_slash( [
		'post_type'   => 'irh_source',
		'post_status' => 'publish',
		'post_title'  => $citation,
	] ) );
	return is_wp_error( $id ) ? 0 : (int) $id;
}

/** Replace the list of works a post cites. */
function irh_set_post_sources( int $post_id, array $citations ): void {
	$ids = [];
	foreach ( $citations as $citation ) {
		$id = irh_get_or_create_source( (string) $citation );
		if ( $id && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}
	delete_post_meta( $post_id, 'irh_source' );
	foreach ( $ids as $id ) {
		add_post_meta( $post_id, 'irh_source', $id );
	}
	irh_prune_unused_sources();
}

/** Sort works alphabetically by citation. */
function irh_sort_sources( array $sources ): array {
	usort( $sources, function ( $a, $b ) {
		return strnatcasecmp( irh_citation_sort_key( $a->post_title ), irh_citation_sort_key( $b->post_title ) );
	} );
	return $sources;
}

/** Works cited by one post, alphabetized. */
function irh_get_post_sources( int $post_id ): array {
	$ids = array_filter( array_map( 'intval', get_post_meta( $post_id, 'irh_source' ) ) );
	if ( ! $ids ) {
		return [];
	}
	return irh_sort_sources( get_posts( [
		'post_type'      => 'irh_source',
		'post_status'    => 'publish',
		'post__in'       => $ids,
		'posts_per_page' => -1,
		'orderby'        => 'none',
	] ) );
}

/**
 * Every work cited by at least one published post, alphabetized, each with the
 * posts that cite it in ->cited_in.
 */
function irh_get_all_cited_sources(): array {
	global $wpdb;
	$rows = $wpdb->get_results(
		"SELECT pm.meta_value AS source_id, p.ID AS post_id
		 FROM {$wpdb->postmeta} pm
		 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = 'irh_source' AND p.post_type = 'post' AND p.post_status = 'publish'
		 ORDER BY p.post_date DESC"
	);
	$cited_in = [];
	foreach ( $rows as $row ) {
		$cited_in[ (int) $row->source_id ][] = (int) $row->post_id;
	}
	if ( ! $cited_in ) {
		return [];
	}
	$sources = get_posts( [
		'post_type'      => 'irh_source',
		'post_status'    => 'publish',
		'post__in'       => array_keys( $cited_in ),
		'posts_per_page' => -1,
		'orderby'        => 'none',
	] );
	foreach ( $sources as $source ) {
		$source->cited_in = array_values( array_unique( $cited_in[ $source->ID ] ) );
	}
	return irh_sort_sources( $sources );
}

/** Every stored citation, alphabetized — the search list in the post editor. */
function irh_all_source_texts(): array {
	$sources = irh_sort_sources( get_posts( [
		'post_type'      => 'irh_source',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'none',
	] ) );
	return array_values( array_map( function ( $source ) {
		return $source->post_title;
	}, $sources ) );
}

/** Delete works that no post (published, draft or trashed) cites any more. */
function irh_prune_unused_sources(): void {
	global $wpdb;
	$unused = $wpdb->get_col(
		"SELECT s.ID FROM {$wpdb->posts} s
		 WHERE s.post_type = 'irh_source'
		 AND NOT EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} pm
			WHERE pm.meta_key = 'irh_source' AND pm.meta_value = s.ID
		 )"
	);
	foreach ( $unused as $id ) {
		wp_delete_post( (int) $id, true );
	}
}

// When a post is deleted for good, drop works nothing else cites.
add_action( 'deleted_post', function ( $post_id, $post ) {
	if ( $post && $post->post_type === 'post' ) {
		irh_prune_unused_sources();
	}
}, 10, 2 );
