#!/bin/bash
#
# Run the site on this computer for previewing changes:
#
#   ./deploy/local-preview.sh        then open http://localhost:8047
#
# The first run downloads WordPress into .local/ (ignored by git) and sets it
# up with a small SQLite database, so no MySQL is needed. The theme folder is
# linked, not copied: edit the theme files and refresh the browser.
#
# Local sign-in password: history1960   (this is NOT the real site's password)
# Start over with a clean local site:  rm -rf .local

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
LOCAL="$ROOT/.local"
WEB="$LOCAL/site"
PORT="${PORT:-8047}"
URL="http://localhost:$PORT"
SQLITE="$WEB/wp-content/plugins/sqlite-database-integration"

mkdir -p "$LOCAL"

if [ ! -f "$LOCAL/wp-cli.phar" ]; then
	echo "Downloading WP-CLI"
	curl -fsSL -o "$LOCAL/wp-cli.phar" https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
fi
wpcli() {
	php "$LOCAL/wp-cli.phar" --path="$WEB" "$@"
}

if [ ! -f "$WEB/wp-includes/version.php" ]; then
	wpcli core download --skip-content
fi
mkdir -p "$WEB/wp-content/themes" "$WEB/wp-content/plugins"

if [ ! -d "$SQLITE" ]; then
	echo "Downloading the SQLite database plugin"
	curl -fsSL -o "$LOCAL/sqlite.zip" https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip
	unzip -q -o "$LOCAL/sqlite.zip" -d "$WEB/wp-content/plugins/"
fi
sed -e "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$SQLITE#" \
	-e "s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" \
	"$SQLITE/db.copy" > "$WEB/wp-content/db.php"

ln -sfn "$ROOT/wp-content/themes/irh" "$WEB/wp-content/themes/irh"
cp "$ROOT/wp-config.php" "$ROOT/webhook.php" "$WEB/"

if [ ! -f "$WEB/config.local.php" ]; then
	cat > "$WEB/config.local.php" <<'PHP'
<?php
// Local preview only. Nothing here is a real secret.
return [
	'webhook_password' => 'local-preview',
	'db_name'          => 'local',
	'db_user'          => 'local',
	'db_password'      => 'local',
	'db_host'          => 'localhost',
	'salt'             => 'local-preview-salt',
];
PHP
fi

if ! wpcli core is-installed > /dev/null 2>&1; then
	wpcli core install --url="$URL" --title="Independent Research in History" \
		--admin_user="lilly" --admin_password="history1960" --admin_email="lilly@example.com" --skip-email
	wpcli user update lilly --display_name="Lilly" > /dev/null
	wpcli option update blogdescription "Policy approaches to reduce unemployment during the automation scare of the 1960s" > /dev/null
	wpcli post delete 1 2 3 --force > /dev/null 2>&1 || true
	wpcli theme activate irh
	wpcli option update permalink_structure '/%postname%/' > /dev/null
fi

# Pin the address (also keeps things working if PORT changes).
wpcli option update home "$URL" > /dev/null
wpcli option update siteurl "$URL" > /dev/null

echo
echo "Preview running at $URL   (sign-in password: history1960)"
echo "Press Ctrl+C to stop."
echo
cd "$WEB"
exec php -S "localhost:$PORT" -t "$WEB"
