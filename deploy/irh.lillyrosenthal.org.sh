#!/bin/bash
#
# Deploy script for irh.lillyrosenthal.org
#
# Lives on the server at ~/deploy/irh.lillyrosenthal.org.sh and is started by
# webhook.php after every push to GitHub (it can also be run by hand).
#
# What it does:
#   1. Checks out the repository to ~/deploy/irh.lillyrosenthal.org
#   2. Downloads WordPress into the web root if it is not there yet
#   3. Copies the theme, wp-config.php and webhook.php into the web root
#   4. Copies config.local.php from ~/deploy/irh.lillyrosenthal.org.secrets/
#   5. Installs WordPress and creates the "lilly" account on the first run
#   6. Writes a DEPLOYED file (date, time, git revision) into the web root
#
# Settings can be overridden with environment variables (IRH_REPO, IRH_BRANCH,
# IRH_WEBROOT, IRH_URL, IRH_DEPLOY_DIR), which is mostly useful for testing.

set -euo pipefail

if [ -z "${HOME:-}" ]; then
	HOME="$(getent passwd "$(id -u)" | cut -d: -f6)"
	export HOME
fi
export PATH="$HOME/bin:/usr/local/bin:/usr/bin:/bin:${PATH:-}"

SITE="irh.lillyrosenthal.org"
REPO="${IRH_REPO:-git@github.com:FriendlyNeighborhoodHacker/irh.lillyrosenthal.org.git}"
BRANCH="${IRH_BRANCH:-main}"
DEPLOY_DIR="${IRH_DEPLOY_DIR:-$HOME/deploy}"
CHECKOUT="$DEPLOY_DIR/$SITE"
SECRETS_DIR="$DEPLOY_DIR/$SITE.secrets"
SECRETS="$SECRETS_DIR/config.local.php"
WEBROOT="${IRH_WEBROOT:-$HOME/$SITE}"
URL="${IRH_URL:-https://$SITE}"
LOG_DIR="$DEPLOY_DIR/deploy.logs"
LOCK_DIR="$DEPLOY_DIR/locks"
LOG="$LOG_DIR/$SITE.deploy.log"
THEME="irh"

mkdir -p "$DEPLOY_DIR" "$LOG_DIR" "$LOCK_DIR"

# Log everything; also show it on screen when run by hand.
if [ -t 1 ]; then
	exec > >(tee -a "$LOG") 2>&1
else
	exec >> "$LOG" 2>&1
fi

# One deploy at a time. A second push waits for the first deploy to finish.
if command -v flock > /dev/null 2>&1; then
	exec 9> "$LOCK_DIR/$SITE.lock"
	flock 9
fi

echo
echo "=== Deploy started $(date '+%Y-%m-%d %H:%M:%S %Z') ==="
trap 'echo "!!! Deploy FAILED (line $LINENO) $(date "+%Y-%m-%d %H:%M:%S %Z")"' ERR

# --- 1. Check out the repository -------------------------------------------
if [ -d "$CHECKOUT/.git" ]; then
	git -C "$CHECKOUT" fetch --prune origin
	git -C "$CHECKOUT" checkout -q -B "$BRANCH" "origin/$BRANCH"
	git -C "$CHECKOUT" reset -q --hard "origin/$BRANCH"
else
	git clone -q --branch "$BRANCH" "$REPO" "$CHECKOUT"
fi
REVISION="$(git -C "$CHECKOUT" rev-parse HEAD)"
echo "Checked out $BRANCH at $REVISION"

# --- 2. Secrets --------------------------------------------------------------
if [ ! -f "$SECRETS" ]; then
	echo "Missing $SECRETS (copy config.local.example.php there and fill it in)."
	exit 1
fi

# Read one value out of config.local.php.
secret() {
	php -r '$c = require $argv[1]; echo $c[$argv[2]] ?? "";' "$SECRETS" "$1"
}

# --- 3. WP-CLI ---------------------------------------------------------------
if command -v wp > /dev/null 2>&1; then
	WP=(wp)
else
	if [ ! -f "$DEPLOY_DIR/wp-cli.phar" ]; then
		echo "Downloading WP-CLI"
		curl -fsSL -o "$DEPLOY_DIR/wp-cli.phar" https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
	fi
	WP=(php "$DEPLOY_DIR/wp-cli.phar")
fi
wpcli() {
	"${WP[@]}" --path="$WEBROOT" "$@"
}

# --- 4. WordPress core -------------------------------------------------------
mkdir -p "$WEBROOT"
if [ ! -f "$WEBROOT/wp-includes/version.php" ]; then
	echo "Downloading WordPress"
	wpcli core download --skip-content
fi
mkdir -p "$WEBROOT/wp-content/themes" "$WEBROOT/wp-content/plugins" "$WEBROOT/wp-content/uploads"

# --- 5. Deploy the code ------------------------------------------------------
# A wp-config.php that did not come from this repository (for example from a
# one-click install) is moved out of the web root, next to the secrets.
if [ -f "$WEBROOT/wp-config.php" ] && ! grep -q "config.local.php" "$WEBROOT/wp-config.php"; then
	mv "$WEBROOT/wp-config.php" "$SECRETS_DIR/wp-config.php.replaced-$(date +%Y%m%d-%H%M%S)"
	echo "Moved the previous wp-config.php into $SECRETS_DIR"
fi

rsync -a --delete "$CHECKOUT/wp-content/themes/$THEME/" "$WEBROOT/wp-content/themes/$THEME/"
install -m 644 "$CHECKOUT/wp-config.php" "$WEBROOT/wp-config.php"
install -m 644 "$CHECKOUT/webhook.php" "$WEBROOT/webhook.php"
install -m 600 "$SECRETS" "$WEBROOT/config.local.php"

# Pretty permalinks need this on Apache. Never overwrites an existing file.
if [ ! -f "$WEBROOT/.htaccess" ]; then
	cat > "$WEBROOT/.htaccess" <<'HTACCESS'
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
HTACCESS
fi
echo "Code deployed to $WEBROOT"

# --- 6. First-time WordPress install ----------------------------------------
if ! wpcli core is-installed > /dev/null 2>&1; then
	echo "Installing WordPress"
	LILLY_PASSWORD="$(secret lilly_password)"
	LILLY_EMAIL="$(secret lilly_email)"
	if [ -z "$LILLY_PASSWORD" ] || [ -z "$LILLY_EMAIL" ] || [[ "$LILLY_PASSWORD" == CHANGE-ME* ]]; then
		echo "lilly_password and lilly_email must be set in config.local.php for the first install."
		exit 1
	fi
	# Install with a throwaway password, then set the real one from inside
	# WordPress, so the real password never appears on a command line or in
	# this log.
	wpcli core install \
		--url="$URL" \
		--title="Independent Research in History" \
		--admin_user="lilly" \
		--admin_email="$LILLY_EMAIL" \
		--admin_password="$(php -r 'echo bin2hex(random_bytes(24));')" \
		--skip-email
	wpcli eval '$c = require ABSPATH . "config.local.php"; wp_set_password( $c["lilly_password"], get_user_by( "login", "lilly" )->ID );'
	# Pin the site address rather than trusting WP-CLI's guess.
	wpcli option update home "$URL"
	wpcli option update siteurl "$URL"
	wpcli user update lilly --display_name="Lilly" --first_name="Lillian" --last_name="Rosenthal" || true
	wpcli option update blogdescription "Policy approaches to reduce unemployment during the automation scare of the 1960s" || true
	# Remove the sample content WordPress creates.
	wpcli post delete 1 2 3 --force > /dev/null 2>&1 || true
fi

if [ "$(wpcli theme list --status=active --field=name)" != "$THEME" ]; then
	wpcli theme activate "$THEME"
fi
if [ -z "$(wpcli option get permalink_structure 2> /dev/null || true)" ]; then
	wpcli option update permalink_structure '/%postname%/'
fi
# The theme rebuilds its own URL rules (/sources/, /write/) on the next page load.
wpcli option delete irh_rewrite_version > /dev/null 2>&1 || true

# --- 7. Keep this script up to date ------------------------------------------
SELF="$DEPLOY_DIR/$SITE.sh"
NEW="$CHECKOUT/deploy/$SITE.sh"
if [ -f "$NEW" ] && ! cmp -s "$NEW" "$SELF"; then
	install -m 755 "$NEW" "$SELF.new"
	mv "$SELF.new" "$SELF"
	echo "Deploy script updated (takes effect on the next deploy)"
fi

# --- 8. DEPLOYED stamp -------------------------------------------------------
{
	echo "Deployed: $(date '+%Y-%m-%d %H:%M:%S %Z')"
	echo "Revision: $REVISION"
	echo "Commit:   $(git -C "$CHECKOUT" log -1 --format='%s (%cd)' --date=format:'%Y-%m-%d %H:%M')"
} > "$WEBROOT/DEPLOYED"

echo "=== Deploy finished $(date '+%Y-%m-%d %H:%M:%S %Z') ==="
