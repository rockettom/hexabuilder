# HexaBuilder

A fast, container-based page builder for WordPress. Nested flexbox / CSS Grid containers and widgets, clean HTML, one static CSS file per page, and your content stays when you deactivate the plugin.

This repository is the free edition (`main`). The code is licensed GPL-2.0-or-later (see `LICENSE`). Downloads: [Releases](https://github.com/rockettom/hexabuilder/releases/latest).

## Requirements
- WordPress 7.0 or newer, PHP 8.3 or newer.

## Layout of the repository
- `hexabuilder.php`, `src/` - the plugin (namespace `HexaBuilder`, prefix `hexa_`, REST namespace `hexa/v1`).
- `editor-src/` - source of the visual editor (React); the built file is `assets/editor/editor.js` (`npm ci && npm run build` in `editor-src/`).
- `tests/` - PHP unit tests (`php tests/run.php`), editor/PHP CSS parity (`node tests/js-parity.mjs`) and WordPress integration tests (see `tests/README.txt`; they change the data of the site they run on - use a throw-away site).
- `tools/build-zip.py <folder>` - builds the installable ZIP and checks its contents.
- `.wordpress-org/` - banners, icons and screenshots for the WordPress.org plugin page (sources of the banner and icon: `tools/wporg-assets/`).

## Releases
A version bump on `main` (header `Version`, `HEXA_VERSION` and readme `Stable tag` must match) makes the *Release Free* workflow publish a GitHub release and then upload the same checked package to WordPress.org (`.github/workflows/deploy-wporg.yml`, script `tools/deploy-wporg.sh`: `trunk/`, `tags/<version>/`, `assets/`). It needs the repository secrets `SVN_USERNAME` and `SVN_PASSWORD`. A readme- or assets-only change can be sent with *Deploy to WordPress.org* › Run workflow (dry run first); an existing tag is never changed.

## Extending
Add-ons can register widgets and ship their own assets; see the 1.8.0 entry in `CHANGELOG.md` (extension API 1, `HEXA_API_VERSION`).

## Security
Please report vulnerabilities privately to support@hexaapp.org instead of opening a public issue.
