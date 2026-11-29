<?php
/**
 * "Sign in as Lilly": a password-only sign-in for the one author account.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IRH_SIGNIN_MAX_TRIES = 5;
const IRH_SIGNIN_LOCKOUT   = 15 * MINUTE_IN_SECONDS;

function irh_signin_throttle_key(): string {
	return 'irh_signin_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
}

function irh_handle_signin(): void {
	$redirect = wp_validate_redirect( wp_unslash( $_POST['redirect_to'] ?? '' ), home_url( '/' ) );
	$redirect = remove_query_arg( 'signin', $redirect );

	$key   = irh_signin_throttle_key();
	$tries = (int) get_transient( $key );
	if ( $tries >= IRH_SIGNIN_MAX_TRIES ) {
		wp_safe_redirect( add_query_arg( 'signin', 'locked', $redirect ) );
		exit;
	}

	// Passwords are used exactly as typed (WordPress expects them slashed).
	$password = isset( $_POST['pwd'] ) && is_string( $_POST['pwd'] ) ? $_POST['pwd'] : '';
	$user     = wp_signon( [
		'user_login'    => IRH_AUTHOR_LOGIN,
		'user_password' => $password,
		'remember'      => true,
	] );

	if ( is_wp_error( $user ) ) {
		set_transient( $key, $tries + 1, IRH_SIGNIN_LOCKOUT );
		wp_safe_redirect( add_query_arg( 'signin', 'failed', $redirect ) );
		exit;
	}

	delete_transient( $key );
	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_nopriv_irh_signin', 'irh_handle_signin' );
add_action( 'admin_post_irh_signin', 'irh_handle_signin' );

/** Message for the sign-in dialog after a redirect, or ''. */
function irh_signin_message(): string {
	switch ( $_GET['signin'] ?? '' ) {
		case 'failed':
			return 'That password didn’t work. Please try again.';
		case 'locked':
			return 'Too many tries. Please wait 15 minutes and try again.';
		case 'required':
			return 'Please sign in to write or edit posts.';
	}
	return '';
}
