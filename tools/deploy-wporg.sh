#!/usr/bin/env bash
# Uploads the Free plugin to the WordPress.org plugin directory (SVN).
#
#   tools/deploy-wporg.sh <built-plugin-folder> [assets-folder]
#
# <built-plugin-folder>: the unpacked Free ZIP made by tools/build-zip.py (the "hexabuilder" folder),
#                        so exactly the checked package goes to WordPress.org, never the raw repository.
# [assets-folder]:       banners, icons and screenshots for the directory page (default: .wordpress-org).
#
# Environment:
#   SVN_USERNAME, SVN_PASSWORD  WordPress.org login and the separate SVN password (only from CI secrets).
#   DRY_RUN=1                   do everything except the final commit and print what would change.
#   SVN_URL                     defaults to https://plugins.svn.wordpress.org/hexabuilder
#
# What it does: trunk/ = the package, assets/ = the assets folder, tags/<version>/ = copy of trunk.
# An existing tag is never changed (WordPress.org users may already have that version); for a
# readme or assets-only change keep the version and the script updates trunk and assets only.
set -euo pipefail
BUILD="$(cd "${1:?built plugin folder}" && pwd)"
ASSETS="$(cd "${2:-.wordpress-org}" && pwd)"
SVN_URL="${SVN_URL:-https://plugins.svn.wordpress.org/hexabuilder}"
WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

[ -f "$BUILD/hexabuilder.php" ] || { echo "No hexabuilder.php in $BUILD" >&2; exit 1; }
[ -d "$BUILD/freemius" ] && { echo "PRO code (freemius/) in the package – refusing." >&2; exit 1; }
VERSION="$(sed -nE 's/^[[:space:]]*\*[[:space:]]*Version:[[:space:]]*([^[:space:]]+).*/\1/p' "$BUILD/hexabuilder.php" | head -n1)"
STABLE="$(sed -nE 's/^Stable tag:[[:space:]]*([^[:space:]]+).*/\1/p' "$BUILD/readme.txt" | head -n1)"
[ "$VERSION" = "$STABLE" ] || { echo "Version $VERSION != Stable tag $STABLE" >&2; exit 1; }
echo "HexaBuilder $VERSION -> $SVN_URL"

AUTH=(--non-interactive --no-auth-cache)
if [ -n "${SVN_USERNAME:-}" ]; then AUTH+=(--username "$SVN_USERNAME" --password "${SVN_PASSWORD:-}"); fi

svn checkout -q --depth immediates "${AUTH[@]}" "$SVN_URL" "$WORK/svn"
cd "$WORK/svn"
mkdir -p trunk assets tags
svn update -q --set-depth infinity "${AUTH[@]}" trunk assets

rsync -rc --delete --exclude='.svn' "$BUILD/" trunk/
rsync -rc --delete --exclude='.svn' "$ASSETS/" assets/

svn add -q --force --parents trunk assets tags >/dev/null
svn status | awk '/^!/ {print substr($0, 9)}' | while IFS= read -r f; do svn rm -q "$f@"; done
for f in assets/*.png; do [ -e "$f" ] && svn propset -q svn:mime-type image/png "$f"; done
for f in assets/*.jpg; do [ -e "$f" ] && svn propset -q svn:mime-type image/jpeg "$f"; done

if svn ls "${AUTH[@]}" "$SVN_URL/tags/$VERSION" >/dev/null 2>&1; then
	echo "tags/$VERSION already exists – leaving it unchanged (trunk and assets are still updated)."
else
	svn cp -q trunk "tags/$VERSION"
	echo "New tag: tags/$VERSION"
fi

echo "--- changes ---"
svn status | sed -E 's/^(.{8})/\1 /' | head -200
[ -n "$(svn status)" ] || { echo "Nothing to commit."; exit 0; }

if [ "${DRY_RUN:-0}" = "1" ]; then
	echo "DRY_RUN=1: nothing was committed."
	exit 0
fi
svn commit -q "${AUTH[@]}" -m "HexaBuilder $VERSION"
echo "Committed HexaBuilder $VERSION to WordPress.org."
