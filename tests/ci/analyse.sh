#!/usr/bin/env bash
# Static checks of a plugin without running it: PHPStan (wrong calls and types) and PHP_CodeSniffer
# (security rules of WordPress, code that does not work from PHP 8.3 up).
#
#   tests/ci/analyse.sh <plugin-folder> [--baseline]
#
# Known, checked reports are listed in <plugin-folder>/tests/phpstan-baseline.neon, so only new ones fail.
# --baseline writes that file again: read what is in it before you commit it.
# Used by the GitHub workflows of all HexaApp plugins; needs git, curl and PHP 8.3.
#   HEXA_CACHE   folder for the downloads, default: ~/.cache/hexa-tests
set -euo pipefail
HERE="$(cd "$(dirname "$0")/../.." && pwd)"; DIR="$(cd "$1" && pwd)"
CACHE="${HEXA_CACHE:-$HOME/.cache/hexa-tests}/analyse-1"; V="$CACHE/vendor"; mkdir -p "$V"

phar() { [ -s "$CACHE/$2" ] || { curl -fsSL --retry 3 -o "$CACHE/$2.part" "$1" && mv "$CACHE/$2.part" "$CACHE/$2"; }; }
pack() { [ -d "$V/$1" ] || { rm -rf "$V/$1.part"; mkdir -p "$(dirname "$V/$1")"; git clone -q --depth 1 --branch "$3" "https://github.com/$2" "$V/$1.part" 2>/dev/null; mv "$V/$1.part" "$V/$1"; }; }
phar https://github.com/phpstan/phpstan/releases/download/2.4.1/phpstan.phar phpstan.phar
phar https://github.com/PHPCSStandards/PHP_CodeSniffer/releases/download/4.0.4/phpcs.phar phpcs.phar
pack php-stubs/wordpress-stubs php-stubs/wordpress-stubs v7.2.0
pack php-stubs/woocommerce-stubs php-stubs/woocommerce-stubs v11.4.1
pack szepeviktor/phpstan-wordpress szepeviktor/phpstan-wordpress v2.0.5
pack wpcs WordPress/WordPress-Coding-Standards 3.4.1
pack utils PHPCSStandards/PHPCSUtils 1.2.3
pack extra PHPCSStandards/PHPCSExtra 1.5.1
pack compat PHPCompatibility/PHPCompatibility 10.0.0-alpha3
pack compat-paragonie PHPCompatibility/PHPCompatibilityParagonie 2.0.0-alpha5
pack compat-wp PHPCompatibility/PHPCompatibilityWP 3.0.0-alpha3

MAIN="$(grep -lE '^[[:space:]]*\*[[:space:]]*Plugin Name:' "$DIR"/*.php | head -1)"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
cat > "$TMP/load.php" <<PHP
<?php
spl_autoload_register( static function ( \$class ) {
	\$file = '$V/szepeviktor/phpstan-wordpress/src/' . str_replace( '\\\\', '/', substr( \$class, 30 ) ) . '.php';
	if ( str_starts_with( \$class, 'SzepeViktor\\\\PHPStan\\\\WordPress\\\\' ) && is_file( \$file ) ) {
		require \$file;
	}
} );
defined( 'WPINC' ) || define( 'WPINC', 'wp-includes' );
PHP
# Constants of the plugin (and of HexaBuilder), whose values are known only while WordPress runs.
grep -hoE "define\( '[A-Z_]+'" "$MAIN" "$HERE/hexabuilder.php" | sort -u | sed -E "s/define\( '(.*)'/defined( '\1' ) || define( '\1', '\1' );/" >> "$TMP/load.php"
{
	echo "includes:"
	echo "  - $V/szepeviktor/phpstan-wordpress/extension.neon"
	[ "${2:-}" != --baseline ] && [ -f "$DIR/tests/phpstan-baseline.neon" ] && echo "  - $DIR/tests/phpstan-baseline.neon"
	cat <<NEON
parameters:
  level: 5
  phpVersion: 80300
  tmpDir: $CACHE/phpstan
  treatPhpDocTypesAsCertain: false
  reportUnmatchedIgnoredErrors: false
  paths: [$DIR/src, $MAIN]
  ignoreErrors:
    # Classes of the other plugins and of Freemius: they are asked for only when they are there.
    - { identifier: class.notFound, message: '#(class|Class) (HexaAddOns\\\\(Pro\\\\|Modules)|HexaBuilder\\\\Pro\\\\|Freemius)#' }
    - { identifier: requireOnce.fileNotFound, message: '#freemius/start\.php#' }
    - { identifier: function.notFound, message: '#fs_dynamic_init#' }
  scanFiles: [$V/php-stubs/woocommerce-stubs/woocommerce-stubs.php]
  dynamicConstantNames: [HEXA_API_VERSION, HEXA_VERSION, HEXAADDONS_VERSION, HEXATHEMES_VERSION]
NEON
	# Extensions use the classes of HexaBuilder.
	[ "$(basename "$MAIN")" = hexabuilder.php ] || echo "  scanDirectories: [$HERE/src]"
} > "$TMP/phpstan.neon"

bad=0
echo "== PHPStan"
if [ "${2:-}" = --baseline ]; then
	php -d memory_limit=3G "$CACHE/phpstan.phar" analyse -c "$TMP/phpstan.neon" --autoload-file="$TMP/load.php" --no-progress --generate-baseline="$DIR/tests/phpstan-baseline.neon" --allow-empty-baseline
else
	php -d memory_limit=3G "$CACHE/phpstan.phar" analyse -c "$TMP/phpstan.neon" --autoload-file="$TMP/load.php" --no-progress --error-format=raw || bad=1
fi
echo "== PHP_CodeSniffer"
cat > "$TMP/phpcs.xml" <<XML
<?xml version="1.0"?>
<ruleset name="HexaApp">
	<config name="installed_paths" value="$V/wpcs,$V/utils,$V/extra,$V/compat,$V/compat-paragonie,$V/compat-wp"/>
	<config name="testVersion" value="8.3-"/>
	<rule ref="WordPress.Security"/>
	<rule ref="WordPress.DB.PreparedSQL"/>
	<rule ref="WordPress.DB.PreparedSQLPlaceholders"/>
	<rule ref="PHPCompatibilityWP">
		<!-- PHP 8.6: trim() also cuts the form feed, which changes nothing for us. -->
		<exclude name="PHPCompatibility.ParameterValues.NewTrimCharactersDefault"/>
		<!-- Wrong report for a ternary inside match(). -->
		<exclude name="PHPCompatibility.Operators.RemovedTernaryAssociativity"/>
	</rule>
</ruleset>
XML
php -d memory_limit=1G "$CACHE/phpcs.phar" --standard="$TMP/phpcs.xml" --extensions=php --parallel=4 -s --report=emacs "$DIR/src" "$MAIN" || bad=1
[ $bad = 0 ] && echo "Nothing new."
exit $bad
