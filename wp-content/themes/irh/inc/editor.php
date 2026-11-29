<?php
/**
 * Posting, editing and removing blog posts from the front of the site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turn the form's date (YYYY-MM-DD) into a full WordPress post date.
 * Keeps the original time of day when the date of an existing post is unchanged.
 */
function irh_post_date_from_form( string $date, ?WP_Post $existing ): string {
	$parsed = DateTime::createFromFormat( '!Y-m-d', $date, wp_timezone() );
	if ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $date ) {
		return $existing ? $existing->post_date : current_time( 'mysql' );
	}
	if ( $existing && substr( $existing->post_date, 0, 10 ) === $date ) {
		return $existing->post_date;
	}
	if ( $date === wp_date( 'Y-m-d' ) ) {
		return current_time( 'mysql' );
	}
	return $date . ' 12:00:00';
}

add_action( 'admin_post_irh_save_post', function () {
	check_admin_referer( 'irh_save_post' );

	$post_id  = absint( $_POST['post_id'] ?? 0 );
	$existing = $post_id ? get_post( $post_id ) : null;

	if ( $post_id ) {
		if ( ! $existing || $existing->post_type !== 'post' || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( 'You can’t edit this post.', 403 );
		}
	} elseif ( ! current_user_can( 'publish_posts' ) ) {
		wp_die( 'You need to sign in to post.', 403 );
	}

	$title = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
	if ( $title === '' ) {
		$title = 'Untitled';
	}
	$content   = isset( $_POST['content'] ) && is_string( $_POST['content'] ) ? $_POST['content'] : ''; // Slashed, as wp_insert_post expects.
	$post_date = irh_post_date_from_form( sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ), $existing );

	$data = [
		'post_type'     => 'post',
		'post_status'   => 'publish',
		'post_title'    => wp_slash( $title ),
		'post_content'  => $content,
		'post_date'     => $post_date,
		'post_date_gmt' => get_gmt_from_date( $post_date ),
		'edit_date'     => true,
	];
	if ( $post_id ) {
		$data['ID'] = $post_id;
	}

	// The date is a "date published" label, so a future date still publishes now
	// instead of being scheduled.
	$publish_now = function ( $post_data ) {
		if ( $post_data['post_status'] === 'future' ) {
			$post_data['post_status'] = 'publish';
		}
		return $post_data;
	};
	add_filter( 'wp_insert_post_data', $publish_now );
	$saved = wp_insert_post( $data, true );
	remove_filter( 'wp_insert_post_data', $publish_now );

	if ( is_wp_error( $saved ) ) {
		wp_die( esc_html( $saved->get_error_message() ), 500 );
	}

	// Read length: what was typed, or an estimate from the word count.
	$minutes = absint( $_POST['read_length'] ?? 0 );
	if ( $minutes < 1 ) {
		$minutes = irh_estimate_minutes( wp_unslash( $content ) );
	}
	update_post_meta( $saved, 'irh_read_length', $minutes );

	wp_set_post_tags( $saved, sanitize_text_field( wp_unslash( $_POST['tags'] ?? '' ) ), false );

	$citations = isset( $_POST['irh_sources'] ) && is_array( $_POST['irh_sources'] ) ? wp_unslash( $_POST['irh_sources'] ) : [];
	irh_set_post_sources( $saved, array_filter( $citations, 'is_string' ) );

	wp_safe_redirect( get_permalink( $saved ) );
	exit;
} );

add_action( 'admin_post_irh_delete_post', function () {
	$post_id = absint( $_POST['post_id'] ?? 0 );
	check_admin_referer( 'irh_delete_post_' . $post_id );

	$post = get_post( $post_id );
	if ( ! $post || $post->post_type !== 'post' || ! current_user_can( 'delete_post', $post_id ) ) {
		wp_die( 'You can’t remove this post.', 403 );
	}

	// Moved to the WordPress trash, so a mistaken removal can be undone from
	// the dashboard (Posts → Trash) for 30 days.
	wp_trash_post( $post_id );

	wp_safe_redirect( add_query_arg( 'removed', '1', home_url( '/' ) ) . '#blog' );
	exit;
} );
