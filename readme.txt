=== HexaBuilder ===
Contributors: rockettom
Tags: page builder, layout, containers, flexbox, grid
Requires at least: 7.0
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.3.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A fast, container-based page builder. Clean HTML, one static CSS file per page, and your content stays when you deactivate the plugin.

== Description ==

HexaBuilder builds pages from nested flexbox / CSS Grid containers and widgets.

* Clean, minimal HTML (semantic tags, no wrapper soup)
* One static CSS file per page - no inline style blocks in your content
* Design tokens as CSS variables
* "Canvas" template: full-width pages without theme header and footer
* Your content (post_content) is never removed - even if you deactivate or uninstall the plugin
* No external requests and no tracking in the free version

* Visual editor: layers tree with drag & drop, properties panel, live preview, Desktop / Tablet / Mobile editing, undo / redo, copy & paste
* Widgets: Heading, Text, Button, Image, Spacer, Divider (switch them on or off under HexaBuilder > Widgets)
* Theme integration: inherits theme fonts, uses the theme colour palette as design tokens, follows the theme's content width
* Import: convert existing block-editor or classic content into containers and widgets (with a backup of the original)
* Page templates: Theme default, Full width, Canvas
* Translations: English, Polish (pl_PL)

== Installation ==

1. Upload the plugin and activate it.
2. Go to HexaBuilder > Settings and choose the content types.
3. Edit a page and click "Edit with HexaBuilder".

== Frequently Asked Questions ==

= What happens if I deactivate the plugin? =
Your page text and content stay. The layout (columns, spacing, backgrounds) needs the plugin's stylesheets, so it will be lost until you reactivate it.

= Does the plugin delete my data on uninstall? =
Only if you enable "Delete all plugin data" in the settings. Page content is never deleted.

== Privacy ==

The free version makes no external requests. See the plugin's section in Settings > Privacy for details about the optional licensing service.

== Source code ==

The visual editor is written in React (JSX). The compiled file `assets/editor/editor.js` is generated from the human-readable sources shipped in this plugin:

* Sources: `editor-src/src/` (JSX / JS), build script `editor-src/build.mjs`, dependencies `editor-src/package.json` and `editor-src/package-lock.json`.
* Public repository: https://github.com/rockettom/hexabuilder

To rebuild `assets/editor/editor.js` (Node.js 18 or newer):

`cd editor-src`
`npm install && npm run build`

The build uses esbuild and zustand (MIT licensed). React and ReactDOM are not bundled - the editor uses the copies that ship with WordPress. The `node_modules` folder is not part of the plugin package.

== Screenshots ==

1. The visual editor with the layers tree, the canvas and the properties panel.
2. The Widgets screen.

== Changelog ==

= 1.3.5 =
* New: optional "Upgrade to PRO" link (shown only without a licence, only when a product page URL is configured).

= 1.3.4 =
* Fix (PRO build): with an active licence the Widgets screen shows "Coming soon" for planned packs instead of "PRO widget packs".

= 1.3.3 =
* Fix (PRO build): planned packs (Forms, WooCommerce, ACF) are no longer shown as owned.

= 1.3.2 =
* Change (PRO build): uninstall cleanup moved from uninstall.php to the Freemius `after_uninstall` hook (required by Freemius deployment). Same behaviour: data is only removed when "Delete all plugin data" is enabled.

= 1.3.1 =
* Change: one paid plan, no site tiers (removed the site-limit logic and the "too many sites" state).
* New: renew / manage licence link in the editor banner and on the Widgets screen (PRO build).
* New: HexaBuilder Free and PRO can no longer run together - PRO switches the Free copy off.
* New: privacy policy text for the Freemius licensing service (PRO build).

= 1.3.0 =
* New: Freemius integration for the PRO package (licence activation, account page, one paid plan "pro"). The package published on WordPress.org does not include the SDK.

= 1.2.2 =
* New: Posts grid can list any public content type (custom post types) and filter by any public taxonomy term, not only post categories.

= 1.2.1 =
* Fix: saving in the editor now purges page caches (WP Rocket, LiteSpeed, W3 Total Cache, WP Super Cache, WP Fastest Cache, Breeze, Cache Enabler, SiteGround) so the live page shows the change immediately. New action `hexa_post_saved` for custom cache layers.

= 1.2.0 =
* New: PRO "Essentials" widget pack (licensed add-on, not part of the wp.org build): Accordion / FAQ (optional FAQ schema), Tabs (keyboard accessible), Pricing plan, Testimonial, Icon box, Posts grid.
* New: repeater field type for widgets with lists of items.
* New: Polish translation updated.

= 1.1.0 =
* New: licence infrastructure for a future paid add-on (licence states, 14-day grace period, read-only premium widgets after expiry). The free plugin contains no locked features and makes no external calls.

= 1.0.0 =
* Change: internal prefix is now "hexa_" (options, post meta, hooks, REST namespace hexa/v1). Data from earlier test builds is migrated automatically on the first load.
* New: Widgets screen (HexaBuilder > Widgets) - turn widgets on or off in the editor and see the planned PRO packs. Disabling a widget only hides it from the Add panel; existing content is never changed.
* New: WordPress Site Health integration (debug information and a CSS directory check).
* Removed: the temporary Dev screen and its setting.
* Fix: React is no longer bundled; the editor uses the React provided by WordPress (the script went from 263 KB to 40 KB).
* Fix: uninstall now also removes the template, stylesheet-stamp and CSS epoch data when "Delete all plugin data" is enabled.
* Docs: source location and build instructions (`npm install && npm run build`).

= 0.4.1 =
* Performance: changing design tokens or the theme only rewrites one small stylesheet; page stylesheets are recompiled lazily, one page at a time, when a page is viewed (no timeouts on large sites).
* Fix: a duplicated page (Duplicate Post and similar plugins) or a page whose stylesheet file is missing now gets its stylesheet regenerated automatically.
* Security: pasted elements are validated again (nesting depth, allowed properties, field types, link protocols).
* Import: Gutenberg image blocks become Image widgets.
* The editor screen is excluded from page caches.

= 0.4.0 =
* New widgets: Image (media library, responsive srcset), Spacer, Divider.
* New: copy, cut and paste of elements (Ctrl+C / X / V), also between pages.
* New: "Style" tab - edit global design tokens (colours, spacing) with live preview; theme colours shown read-only.
* New: "Restore original content" and a link to the WordPress revision history in the editor's More menu.

= 0.3.2 =
* New: saving from the builder now creates WordPress revisions that include the layout; restoring a revision brings the layout back and rebuilds the page.
* Docs: build instructions for the editor sources (see "Source code").

= 0.3.1 =
* New: "Import existing content" - a page that already has content (block editor or classic) opens with a banner; one click converts it into containers and widgets (headings, buttons, groups/columns, text). Review and undo before saving.

= 0.3.0 =
* New: theme integration - fonts are inherited, the theme colour palette becomes theme-* design tokens, block themes provide the container width, the editor preview loads the theme stylesheets.
* New: page templates - Theme default, Full width (theme header and footer kept) and Canvas.
* New: "Theme button" style for the Button widget (uses the theme's own button styling).
* New: Theme integration panel in the settings (can be switched off).

= 0.2.0 =
* Renamed to HexaBuilder (data from the pre-release "WP Power Builder" is migrated automatically; deactivate the old plugin first).
* New: full-screen visual editor - layers tree with drag & drop, properties panel generated from the widget schema, live preview in an iframe, Desktop/Tablet/Mobile editing, undo/redo, keyboard shortcuts, save with validation warnings.
* New: REST API (hexa/v1): save layout, server-side widget preview, edit-lock refresh.
* New: a backup of the original content is kept when the builder first takes over a page that already has content.
* New: "Edit with HexaBuilder" panel in the block editor.
* Fix: button widget no longer stretches to the full width of a flex column.

= 0.1.1 =
* Fix: "Edit with HexaBuilder" showed "not allowed to access this page" (editor request is now handled before WordPress checks page access).

= 0.1.0 =
* Initial development build: layout tree, renderer, CSS compiler, 3 widgets, canvas template, uninstall option, pl_PL translation.
