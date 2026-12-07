Tests
-----
php tests/run.php         PHP unit tests (no WordPress needed): Css_Compiler, Tree, Renderer, widgets.
node tests/js-parity.mjs  Editor JS CSS compiler must match the PHP compiler on tests/fixtures.
node tests/e2e.mjs        End-to-end test of the visual editor (needs a running WordPress with the
                          plugin, an admin user and Chrome; see the constants at the top of the file).
php tests/s4_test.php     (WP) Stage 4: Site Health, Widgets screen save/permissions, uninstall cleanup. Needs a WordPress install.
node tests/s4_e2e.mjs     (E2E) Stage 4: disabled widget hidden in Add panel but existing instance renders; Widgets screen; Site Health.
