#!/usr/bin/env bash
# Runs the official Plugin Check of WordPress.org on an installed plugin; errors and warnings fail.
#   tests/ci/plugin-check.sh /path/to/wordpress <slug>
set -uo pipefail
SITE="$1"; SLUG="$2"; CLI="${HEXA_CACHE:-$HOME/.cache/hexa-tests}/wp-cli.phar"
cd /  # "wp plugin check <slug>" prefers a folder of that name in the current folder over the installed plugin.
out="$(php -d memory_limit=1G "$CLI" --allow-root --path="$SITE" plugin check "$SLUG" --format=csv 2>&1)"; rc=$?
echo "$out"
if [ $rc -ne 0 ] || grep -qE '(^|,)(ERROR|WARNING)(,|$)|Fatal error' <<<"$out"; then echo "Plugin Check: FAILED"; exit 1; fi
echo "Plugin Check: no errors, no warnings"
