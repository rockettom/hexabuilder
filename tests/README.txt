Tests
-----
WARNING: the WordPress tests change the data of the site they run on. Use a throw-away test site.

Everything at once:
  HEXA_WP_LOAD=/path/to/wp/wp-load.php HEXA_BASE=http://127.0.0.1:8099 tests/run-all.sh
  Needs PHP 8.3, node 18+, `npm i playwright-core` inside tests/, a running test site with HexaBuilder
  active and an admin user admin / admin123. HEXA_CHROME=/path/to/chrome is optional (default: the browser
  Playwright installed). HEXA_TEST_DESTRUCTIVE=1 also runs the uninstall check (DELETES all HexaBuilder
  data of that site).

Environment variables used by the individual tests: HEXA_WP_LOAD (wp-load.php of the test site),
HEXA_BASE (site URL), HEXA_CHROME, S4_ID (page made by s4_setup.php).

php tests/prepare.php     Resets the settings and creates the pages/images the e2e tests read
                          (e2e_id.txt, imp_id.txt, media_id.txt). run-all.sh runs it before each group,
                          because the tests change the pages they use.
php tests/run.php         PHP unit tests (no WordPress needed): Css_Compiler, Tree, Renderer, widgets, licence gate.
node tests/js-parity.mjs  Editor JS CSS compiler must match the PHP compiler on tests/fixtures.
php tests/security_test.php, rest_render_test.php, widgets170_test.php, widgets180_test.php, moved_widgets_test.php, p4_test.php
                          (WP) hostile data, REST permissions, rendering of widgets, templates.
php tests/s4_test.php     (WP) Site Health, Widgets screen save/permissions; with HEXA_TEST_DESTRUCTIVE=1 also uninstall.php.
node tests/e2e.mjs        End-to-end test of the visual editor.
node tests/s4_e2e.mjs     (needs s4_setup.php, S4_ID) disabled widget hidden in the Add panel, Widgets screen, Site Health.
node tests/e2e-import.mjs, e2e-media.mjs, e2e-stage3.mjs
                          import banner, media library, copy/paste, history and restore of the original content.
The PRO tests (licence states, PRO widgets, saved sections) live in the private hexabuilder-pro repository.
