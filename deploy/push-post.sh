#!/bin/bash
#
# Copy a post from the local preview site (deploy/local-preview.sh) to the
# real site.
#
#   ./deploy/push-post.sh            list the local posts and their numbers
#   ./deploy/push-post.sh 8          copy local post number 8 to production
#   ./deploy/push-post.sh -y 8       same, without the "are you sure?" question
#
# What gets copied: title, content, date published, web address (slug), read
# length, tags, works cited, and any images in the content that were uploaded
# to the local site. Works cited are matched against the ones production
# already has, so nothing is duplicated on the Sources page.
#
# Running it again for the same post updates the production post (matched by
# its web address) instead of creating a second copy.
#
# Needs SSH access to the server. Override the server with IRH_SSH.

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
LOCAL_WEB="$ROOT/.local/site"
SITE="irh.lillyrosenthal.org"
SSH_TARGET="${IRH_SSH:-lillydebate@vps47444.dreamhostps.com}"
# For testing only: import into a WordPress folder on this computer instead.
TEST_PATH="${IRH_PUSH_TEST_PATH:-}"

ASSUME_YES=0
if [ "${1:-}" = "-y" ]; then
	ASSUME_YES=1
	shift
fi
POST_ID="${1:-}"

if [ ! -f "$LOCAL_WEB/wp-includes/version.php" ] || [ ! -f "$ROOT/.local/wp-cli.phar" ]; then
	echo "There is no local preview site yet. Run ./deploy/local-preview.sh first." >&2
	exit 1
fi
local_wp() {
	php "$ROOT/.local/wp-cli.phar" --path="$LOCAL_WEB" "$@"
}

if [ -z "$POST_ID" ]; then
	echo "Posts on the local site:"
	echo
	local_wp post list --post_type=post --post_status=publish --fields=ID,post_date,post_title
	echo
	echo "Copy one to production with:  ./deploy/push-post.sh NUMBER"
	exit 0
fi
case "$POST_ID" in
	'' | *[!0-9]*) echo "The post number must be a number, for example: ./deploy/push-post.sh 8" >&2; exit 1 ;;
esac

WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

# --- 1. Read the post out of the local site ----------------------------------
cat > "$WORK/export.php" <<'PHP'
<?php
$post = get_post( (int) $args[0] );
if ( ! $post || $post->post_type !== 'post' ) {
	WP_CLI::error( 'There is no local post number ' . $args[0] . '.' );
}
if ( $post->post_status !== 'publish' ) {
	WP_CLI::error( 'Local post ' . $post->ID . ' is not published (status: ' . $post->post_status . ').' );
}

$citations = [];
foreach ( get_post_meta( $post->ID, 'irh_source' ) as $source_id ) {
	$source = get_post( (int) $source_id );
	if ( $source && $source->post_type === 'irh_source' ) {
		$citations[] = $source->post_title;
	}
}

// Images uploaded to the local site and used in the content.
$uploads = wp_get_upload_dir();
$files   = [];
if ( preg_match_all( '#' . preg_quote( $uploads['baseurl'], '#' ) . '/([^"\'\s<>)]+)#', $post->post_content, $found ) ) {
	foreach ( array_unique( $found[1] ) as $relative ) {
		$relative = rawurldecode( strtok( $relative, '?#' ) );
		if ( strpos( $relative, '..' ) === false && is_file( $uploads['basedir'] . '/' . $relative ) ) {
			$files[] = $relative;
		}
	}
}

echo base64_encode( wp_json_encode( [
	'title'          => $post->post_title,
	'content'        => $post->post_content,
	'slug'           => $post->post_name,
	'date'           => $post->post_date,
	'comment_status' => $post->comment_status,
	'read_length'    => (int) get_post_meta( $post->ID, 'irh_read_length', true ),
	'tags'           => wp_get_post_tags( $post->ID, [ 'fields' => 'names' ] ),
	'citations'      => $citations,
	'files'          => array_values( array_unique( $files ) ),
	'uploads_dir'    => $uploads['basedir'],
	'uploads_url'    => $uploads['baseurl'],
	'home_url'       => untrailingslashit( home_url() ),
] ) );
PHP

PAYLOAD="$(local_wp eval-file "$WORK/export.php" "$POST_ID")"
if [ -z "$PAYLOAD" ]; then
	echo "Could not read local post $POST_ID." >&2
	exit 1
fi

field() {
	php -r '$p = json_decode( base64_decode( $argv[1] ), true ); $v = $p[ $argv[2] ]; echo is_array( $v ) ? implode( "\n", $v ) : $v;' "$PAYLOAD" "$1"
}
count() {
	php -r '$p = json_decode( base64_decode( $argv[1] ), true ); echo count( $p[ $argv[2] ] );' "$PAYLOAD" "$1"
}

if [ -n "$TEST_PATH" ]; then
	DESTINATION="the test site at $TEST_PATH"
else
	DESTINATION="https://$SITE"
fi

echo "Post:         $(field title)"
echo "Published:    $(field date)"
echo "Tags:         $(count tags)"
echo "Works cited:  $(count citations)"
echo "Images:       $(count files)"
echo "Going to:     $DESTINATION"
echo

if [ "$ASSUME_YES" -ne 1 ]; then
	read -r -p "Copy this post to production? [y/N] " ANSWER
	case "$ANSWER" in
		y | Y | yes | Yes) ;;
		*) echo "Nothing was copied."; exit 0 ;;
	esac
fi

# --- 2. Copy the images ------------------------------------------------------
if [ "$(count files)" -gt 0 ]; then
	field files > "$WORK/files.txt"
	echo "Copying images"
	if [ -n "$TEST_PATH" ]; then
		rsync -a --files-from="$WORK/files.txt" "$(field uploads_dir)/" "$TEST_PATH/wp-content/uploads/"
	else
		rsync -a --files-from="$WORK/files.txt" "$(field uploads_dir)/" "$SSH_TARGET:$SITE/wp-content/uploads/"
	fi
fi

# --- 3. Create or update the post on production -----------------------------
{
	echo '<?php'
	echo "\$irh_payload = '$PAYLOAD';"
	cat <<'PHP'
$p = json_decode( base64_decode( $irh_payload ), true );
if ( ! is_array( $p ) ) {
	WP_CLI::error( 'The post did not arrive intact.' );
}
if ( ! function_exists( 'irh_set_post_sources' ) ) {
	WP_CLI::error( 'The irh theme is not active on this site. Deploy the site first.' );
}
$author = get_user_by( 'login', IRH_AUTHOR_LOGIN );
if ( ! $author ) {
	WP_CLI::error( 'There is no "' . IRH_AUTHOR_LOGIN . '" account on this site.' );
}
// Save as Lilly, so WordPress keeps the formatting exactly as she wrote it.
wp_set_current_user( $author->ID );

// Point images and links at this site instead of the local one.
$content = str_replace(
	[ $p['uploads_url'], $p['home_url'] ],
	[ wp_get_upload_dir()['baseurl'], untrailingslashit( home_url() ) ],
	$p['content']
);

$existing = get_posts( [
	'name'        => $p['slug'],
	'post_type'   => 'post',
	'post_status' => [ 'publish', 'draft', 'pending', 'private', 'future' ],
	'numberposts' => 1,
] );

$data = [
	'post_type'      => 'post',
	'post_status'    => 'publish',
	'post_author'    => $author->ID,
	'post_title'     => $p['title'],
	'post_content'   => $content,
	'post_name'      => $p['slug'],
	'post_date'      => $p['date'],
	'post_date_gmt'  => get_gmt_from_date( $p['date'] ),
	'comment_status' => $p['comment_status'],
	'edit_date'      => true,
];
if ( $existing ) {
	$data['ID'] = $existing[0]->ID;
}

// As in the site's own editor: a date later than "now" still publishes now.
add_filter( 'wp_insert_post_data', function ( $post_data ) {
	if ( $post_data['post_status'] === 'future' ) {
		$post_data['post_status'] = 'publish';
	}
	return $post_data;
} );

$id = wp_insert_post( wp_slash( $data ), true );
if ( is_wp_error( $id ) ) {
	WP_CLI::error( $id->get_error_message() );
}

update_post_meta( $id, 'irh_read_length', max( 1, (int) $p['read_length'] ) );
wp_set_post_tags( $id, $p['tags'], false );
irh_set_post_sources( $id, $p['citations'] );

WP_CLI::success( ( $existing ? 'Updated: ' : 'Posted: ' ) . get_permalink( $id ) );
PHP
} > "$WORK/import.php"

if [ -n "$TEST_PATH" ]; then
	php "$ROOT/.local/wp-cli.phar" --path="$TEST_PATH" eval-file - < "$WORK/import.php"
else
	# Same way of finding WP-CLI as the deploy script.
	ssh "$SSH_TARGET" '
		export PATH="$HOME/bin:/usr/local/bin:/usr/bin:/bin:$PATH"
		if command -v wp > /dev/null 2>&1; then
			wp --path="$HOME/'"$SITE"'" eval-file -
		else
			php "$HOME/deploy/wp-cli.phar" --path="$HOME/'"$SITE"'" eval-file -
		fi
	' < "$WORK/import.php"
fi
