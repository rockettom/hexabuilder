#!/usr/bin/env bash
# Creates and starts a THROW-AWAY WordPress site for the tests (SQLite, no MySQL needed).
#
#   tests/ci/make-site.sh <new-folder> <port> <plugin>...
#
# <plugin> is a folder (copied as it is) or a slug from WordPress.org (downloaded). Folder names are kept,
# "folder=slug" installs it under another name, "slug@1.2.3" takes that version. Every plugin is activated in the given order.
# Used by the GitHub workflows of all HexaApp plugins; works the same on a computer.
#   WP_VERSION   WordPress version, default: latest
#   HEXA_CACHE   folder for the downloads, default: ~/.cache/hexa-tests
#   HEXA_MU      extra must-use plugin files, separated by spaces
#   HEXA_CONFIG  extra PHP for wp-config.php
# The admin user is admin / admin123. Outgoing HTTP is blocked, so a test never reaches a real service.
set -euo pipefail
DIR="$1"; PORT="$2"; shift 2
CACHE="${HEXA_CACHE:-$HOME/.cache/hexa-tests}"; WPV="${WP_VERSION:-latest}"
[ -e "$DIR" ] && { echo "$DIR already exists, choose a new folder" >&2; exit 1; }
mkdir -p "$CACHE" "$(dirname "$DIR")"
get() { [ -s "$CACHE/$2" ] || { curl -fsSL --retry 3 -o "$CACHE/$2.part" "$1" && mv "$CACHE/$2.part" "$CACHE/$2"; }; }

if [ "$WPV" = latest ]; then get https://wordpress.org/latest.zip wp-latest.zip; else get "https://wordpress.org/wordpress-$WPV.zip" "wp-$WPV.zip"; fi
get https://github.com/wp-cli/wp-cli/releases/download/v2.12.0/wp-cli-2.12.0.phar wp-cli.phar
get https://downloads.wordpress.org/plugin/sqlite-database-integration.zip sqlite-database-integration.zip

TMP="$(mktemp -d)"; unzip -q "$CACHE/wp-$WPV.zip" -d "$TMP"; mv "$TMP/wordpress" "$DIR"; rmdir "$TMP"
DIR="$(cd "$DIR" && pwd)"
P="$DIR/wp-content/plugins"; MU="$DIR/wp-content/mu-plugins"; mkdir -p "$MU"
unzip -q "$CACHE/sqlite-database-integration.zip" -d "$P"
sed "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$P/sqlite-database-integration#; s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" \
	"$P/sqlite-database-integration/db.copy" > "$DIR/wp-content/db.php"

cat > "$MU/hexa-test-offline.php" <<'PHP'
<?php
// Tests only: refuse outgoing HTTP except to the test server itself.
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
	return in_array( wp_parse_url( $url, PHP_URL_HOST ), array( '127.0.0.1', 'localhost' ), true ) ? $pre : new WP_Error( 'blocked', 'offline test' );
}, 10, 3 );
PHP
for f in ${HEXA_MU:-}; do cp "$f" "$MU/"; done

wp() { php -d memory_limit=512M "$CACHE/wp-cli.phar" --allow-root --path="$DIR" "$@"; }
wp config create --dbname=x --dbuser=x --dbpass=x --skip-check --quiet --extra-php <<PHP
define( 'WP_DEBUG', true ); define( 'WP_DEBUG_LOG', true ); define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_ENVIRONMENT_TYPE', 'local' ); define( 'DISABLE_WP_CRON', true );
${HEXA_CONFIG:-}
PHP
wp core install --url="http://127.0.0.1:$PORT" --title=Test --admin_user=admin --admin_password=admin123 --admin_email=a@example.com --skip-email --quiet

for src in "$@"; do
	slug="${src##*=}"; from="${src%%=*}"
	if [ -d "$from" ]; then
		slug="$(basename "$slug")"; mkdir -p "$P/$slug"
		tar -C "$from" --exclude=.git --exclude=node_modules -cf - . | tar -C "$P/$slug" -xf -
	else
		zip="${slug/@/.}.zip"; slug="${slug%@*}"
		get "https://downloads.wordpress.org/plugin/$zip" "$zip"; unzip -q "$CACHE/$zip" -d "$P"
	fi
	wp plugin activate "$slug" --quiet || true
	# Freemius ends the first request after activation early, so ask again before calling it a failure.
	wp plugin is-active "$slug" || wp plugin is-active "$slug" || { echo "Plugin $slug is not active" >&2; exit 1; }
done

PHP_CLI_SERVER_WORKERS=6 nohup php -d memory_limit=512M -d upload_max_filesize=32M -d post_max_size=32M \
	-S "127.0.0.1:$PORT" -t "$DIR" > "$DIR/server.log" 2>&1 &
echo $! > "$DIR/server.pid"
for _ in $(seq 30); do curl -fsS -o /dev/null "http://127.0.0.1:$PORT/wp-login.php" 2>/dev/null && { echo "Test site ready: $DIR (http://127.0.0.1:$PORT, WordPress $(wp core version))"; exit 0; }; sleep 1; done
echo "The test site does not answer" >&2; tail -20 "$DIR/server.log" >&2; exit 1
