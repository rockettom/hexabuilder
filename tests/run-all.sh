#!/usr/bin/env bash
# Runs the whole HexaBuilder (Free) test suite against a THROW-AWAY WordPress site.
#
#   HEXA_WP_LOAD=/path/to/wp/wp-load.php HEXA_BASE=http://127.0.0.1:8099 tests/run-all.sh
#
# Needs: PHP 8.3, node 18+, `npm i playwright-core` inside tests/ (or NODE_PATH-style install),
# a running site at HEXA_BASE with HexaBuilder active, an admin user admin / admin123,
# and a Chromium (HEXA_CHROME=/path/to/chrome, or Playwright's own browser).
# HEXA_TEST_DESTRUCTIVE=1 also runs the uninstall check (DELETES all HexaBuilder data of the site).
set -u
cd "$(dirname "$0")"
: "${HEXA_WP_LOAD:?set HEXA_WP_LOAD to the wp-load.php of the test site}"
export HEXA_WP_LOAD HEXA_BASE="${HEXA_BASE:-http://127.0.0.1:8099}"
fails=0; total=0
run() { # name, command...
	local name="$1"; shift
	total=$((total + 1))
	local out; out="$("$@" 2>&1)"; local rc=$?
	if [ $rc -ne 0 ] || grep -qE '^(FAIL|FAILED)|Fatal error|Uncaught' <<<"$out"; then
		fails=$((fails + 1)); echo "FAIL  $name"; grep -E '^(FAIL|FAILED)|Fatal error|Uncaught|Error|waiting for |resolved to|\.mjs:[0-9]+' <<<"$out" | head -12 | sed 's/^/        /'
	else
		echo "ok    $name ($(grep -cE '^ok' <<<"$out") checks)"
	fi
}
prep() { php prepare.php >/dev/null || { echo "prepare.php failed"; exit 2; }; }

run "unit tests (run.php)"            php run.php
run "editor/PHP CSS parity"          node js-parity.mjs
prep
run "security"                        php security_test.php
run "switched-off widgets are kept"  php keep_off_test.php
run "saved in the site language"     php locale_test.php
run "REST + render"                   php rest_render_test.php
run "widgets 1.7"                     php widgets170_test.php
run "widgets 1.8"                     php widgets180_test.php
run "widgets moved from PRO (1.9.0)"  php moved_widgets_test.php
run "p4 (templates/globals)"          php p4_test.php
prep
run "stage 4 (site health, widgets)"  php s4_test.php
prep; export S4_ID="$(php s4_setup.php)"
run "stage 4 e2e"                     node s4_e2e.mjs
prep
run "e2e editor"                      node e2e.mjs
prep
run "e2e import banner"               node e2e-import.mjs
run "e2e media"                       node e2e-media.mjs
run "e2e stage 3"                     node e2e-stage3.mjs
prep
run "widgets 1.14"                    php widgets_1140_test.php
run "e2e elements inside widgets"     node e2e-slots.mjs # uses the page made by the line above
prep
run "blocks 1.15"                     php widgets_1150_test.php
run "e2e blocks 1.15"                 node e2e-blocks.mjs # uses the pages made by the line above
prep
run "blocks 1.16"                     php widgets_1160_test.php
run "e2e blocks 1.16"                 node e2e-blocks2.mjs # uses the pages made by the line above
prep
run "blocks 1.17"                     php widgets_1170_test.php
run "e2e blocks 1.17"                 node e2e-blocks3.mjs # uses the pages made by the line above
run "site data and HexaApp menu"     php menu_1180_test.php
run "e2e HexaApp menu"                node e2e-menu.mjs
echo "----"; echo "$((total - fails)) of $total groups passed"
exit $((fails > 0))
