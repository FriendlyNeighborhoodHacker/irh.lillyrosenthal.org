<?php
/**
 * WordPress configuration for irh.lillyrosenthal.org.
 *
 * Nothing secret lives in this file. Database credentials and keys come from
 * config.local.php, which the deploy script copies in from
 * ~/deploy/irh.lillyrosenthal.org.secrets/config.local.php.
 */

$irh_local = __DIR__ . '/config.local.php';
if ( ! is_readable( $irh_local ) ) {
	http_response_code( 500 );
	exit( 'Site is not configured yet: config.local.php is missing.' );
}
$irh_config = require $irh_local;

define( 'DB_NAME', $irh_config['db_name'] ?? '' );
define( 'DB_USER', $irh_config['db_user'] ?? '' );
define( 'DB_PASSWORD', $irh_config['db_password'] ?? '' );
define( 'DB_HOST', $irh_config['db_host'] ?? 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

// All eight WordPress keys are derived from the single "salt" secret.
foreach ( [ 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' ] as $irh_key ) {
	define( $irh_key, hash_hmac( 'sha256', $irh_key, (string) ( $irh_config['salt'] ?? '' ) ) );
}

$table_prefix = $irh_config['table_prefix'] ?? 'wp_';

define( 'WP_DEBUG', ! empty( $irh_config['debug'] ) );

// Code changes arrive through git deploys, not the in-dashboard file editor.
define( 'DISALLOW_FILE_EDIT', true );

unset( $irh_local, $irh_config, $irh_key );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
