<?php
/**
 * Git webhook receiver for irh.lillyrosenthal.org.
 *
 * GitHub calls this URL after every push. If the request is signed with the
 * webhook password from config.local.php, it starts
 * ~/deploy/irh.lillyrosenthal.org.sh in the background.
 *
 * GitHub webhook settings:
 *   Payload URL:  https://irh.lillyrosenthal.org/webhook.php
 *   Content type: application/json
 *   Secret:       the 'webhook_password' value from config.local.php
 *
 * Manual trigger:
 *   curl --data-urlencode "password=THE-PASSWORD" https://irh.lillyrosenthal.org/webhook.php
 */

const IRH_SITE   = 'irh.lillyrosenthal.org';
const IRH_BRANCH = 'main';

header( 'Content-Type: text/plain; charset=utf-8' );
header( 'Cache-Control: no-store' );

function irh_webhook_reply( int $status, string $message ): void {
	http_response_code( $status );
	echo $message, "\n";
	exit;
}

if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'POST' ) {
	header( 'Allow: POST' );
	irh_webhook_reply( 405, 'POST only.' );
}

$config = is_readable( __DIR__ . '/config.local.php' ) ? include __DIR__ . '/config.local.php' : null;
$secret = is_array( $config ) ? (string) ( $config['webhook_password'] ?? '' ) : '';
if ( $secret === '' || stripos( $secret, 'CHANGE-ME' ) === 0 ) {
	irh_webhook_reply( 500, 'Webhook password is not configured.' );
}

$body      = (string) file_get_contents( 'php://input' );
$signature = (string) ( $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '' );
$manual    = isset( $_POST['password'] ) && is_string( $_POST['password'] );

if ( $signature !== '' ) {
	$authorized = hash_equals( 'sha256=' . hash_hmac( 'sha256', $body, $secret ), $signature );
} else {
	$authorized = $manual && hash_equals( $secret, $_POST['password'] );
}
if ( ! $authorized ) {
	irh_webhook_reply( 403, 'Forbidden.' );
}

// GitHub sends a "ping" when the webhook is first created.
$event = (string) ( $_SERVER['HTTP_X_GITHUB_EVENT'] ?? '' );
if ( $event === 'ping' ) {
	irh_webhook_reply( 200, 'pong' );
}

// Only pushes to the deploy branch trigger a deploy.
if ( $event === 'push' ) {
	$payload = json_decode( $_POST['payload'] ?? $body, true );
	$ref     = is_array( $payload ) ? (string) ( $payload['ref'] ?? '' ) : '';
	if ( $ref !== 'refs/heads/' . IRH_BRANCH ) {
		irh_webhook_reply( 200, 'Ignored: not a push to ' . IRH_BRANCH . '.' );
	}
} elseif ( $event !== '' ) {
	irh_webhook_reply( 200, 'Ignored event: ' . preg_replace( '/[^a-z_]/', '', $event ) );
}

// Find ~/deploy/irh.lillyrosenthal.org.sh
$home = '';
if ( function_exists( 'posix_getpwuid' ) && function_exists( 'posix_geteuid' ) ) {
	$home = (string) ( posix_getpwuid( posix_geteuid() )['dir'] ?? '' );
}
if ( $home === '' ) {
	$home = dirname( __DIR__ ); // DreamHost: /home/USER/irh.lillyrosenthal.org
}
$script = (string) ( $config['deploy_script'] ?? $home . '/deploy/' . IRH_SITE . '.sh' );

if ( ! is_file( $script ) ) {
	irh_webhook_reply( 500, 'Deploy script not found.' );
}
if ( ! function_exists( 'exec' ) ) {
	irh_webhook_reply( 500, 'exec() is disabled on this server.' );
}

// Run in the background so GitHub gets its answer right away. The script
// writes its own log to ~/deploy/deploy.logs/irh.lillyrosenthal.org.deploy.log.
exec( 'nohup /bin/bash ' . escapeshellarg( $script ) . ' > /dev/null 2>&1 &' );

irh_webhook_reply( 202, 'Deploy started.' );
