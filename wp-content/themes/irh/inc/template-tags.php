<?php
/**
 * Small helpers used by the templates.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IRH_PROJECT_TITLE  = 'Policy Approaches to Reduce Unemployment During the Automation Scare of the 1960s';
const IRH_PROJECT_AUTHOR = 'Lillian Rosenthal';
const IRH_PROJECT_INTRO  = 'I am studying the conflict over policy approaches to reduce unemployment during the automation scare of the 1960s because I want to find out why the government adopted certain policies to combat unemployment like job retraining and not other, more ambitious policies like the government as the employer of last resort and universal basic income in order to help my audience understand how the government can approach AI regulation in a way that protects people’s livelihoods to deal with the 20% unemployment prediction we are currently facing.';

/** True when the visitor is signed in and allowed to post. */
function irh_can_edit(): bool {
	return is_user_logged_in() && current_user_can( 'edit_posts' );
}

/** Estimated reading time in minutes for a piece of content. */
function irh_estimate_minutes( string $content ): int {
	$words = str_word_count( wp_strip_all_tags( strip_shortcodes( $content ) ) );
	return max( 1, (int) ceil( $words / 225 ) );
}

/** Read length in minutes: what Lilly entered, otherwise an estimate. */
function irh_read_minutes( int $post_id ): int {
	$minutes = (int) get_post_meta( $post_id, 'irh_read_length', true );
	if ( $minutes < 1 ) {
		$minutes = irh_estimate_minutes( (string) get_post_field( 'post_content', $post_id ) );
	}
	return $minutes;
}

function irh_read_length( int $post_id ): string {
	return irh_read_minutes( $post_id ) . ' min read';
}

/** Tag list for a post, as links to each tag's page. */
function irh_tags_html( int $post_id ): string {
	$tags = get_the_tags( $post_id );
	if ( ! $tags || is_wp_error( $tags ) ) {
		return '';
	}
	$html = '<ul class="tags" aria-label="Tags">';
	foreach ( $tags as $tag ) {
		$html .= sprintf(
			'<li><a href="%s" rel="tag">%s</a></li>',
			esc_url( get_tag_link( $tag ) ),
			esc_html( $tag->name )
		);
	}
	return $html . '</ul>';
}

/** Plain-text opening of a post for the cards (CSS trims it to three lines). */
function irh_card_excerpt( WP_Post $post ): string {
	$text = $post->post_excerpt !== '' ? $post->post_excerpt : $post->post_content;
	// Keep a space where one paragraph ends and the next begins.
	$text = preg_replace( '#</(p|div|h[1-6]|li|blockquote)>|<br\s*/?>#i', '$0 ', $text );
	$text = wp_strip_all_tags( strip_shortcodes( $text ), true );
	return wp_trim_words( $text, 75, '…' );
}

/** Edit / Remove controls, shown only when signed in. */
function irh_post_actions_html( int $post_id ): string {
	if ( ! irh_can_edit() || ! current_user_can( 'edit_post', $post_id ) ) {
		return '';
	}
	return sprintf(
		'<p class="post-actions"><a class="btn btn-small" href="%s">Edit</a> <button type="button" class="btn btn-small btn-danger" data-delete-post="%d" data-nonce="%s" data-title="%s">Remove</button></p>',
		esc_url( irh_url( 'write', [ 'post' => $post_id ] ) ),
		$post_id,
		esc_attr( wp_create_nonce( 'irh_delete_post_' . $post_id ) ),
		esc_attr( get_the_title( $post_id ) )
	);
}
