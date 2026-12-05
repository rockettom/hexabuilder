# HexaBuilder - changelog

The latest releases are listed in readme.txt. Full history:

## 1.6.4

* Changed: the Widgets screen no longer lists planned packs (Forms, WooCommerce, ACF). New widgets are announced only when they exist.

## 1.6.3

* Fix: pasting an element applies the same rules as saving (widgets keep only their own settings; visibility, CSS class and anchor ID are not per-device).
* Fix: a duplicated or pasted element does not copy the anchor ID (it must be unique on the page).
* Fix: the Posts grid preview in the editor leaves out the page being edited, as on the front end.

## 1.6.2

* Fix: on a small screen the editor's desktop view now shows the real desktop layout (scaled down) - tablet rules no longer leaked into it.
* Fix: a tablet/mobile change of one border or flex setting no longer resets the others.
* Fix: elements hidden on the current device stay visible (faded) and selectable in the editor.
* Fix: an anchor ID can be used only once per page.
* Fix: the extra CSS class is applied in the editor preview of every widget.

## 1.6.1

* New: Quote and Icon box texts now use the rich text editor (paragraphs, bold, lists, links).
* New: layers can be renamed (double-click), selecting a layer scrolls the preview to it.
* New: arrows to move a container up or down next to its properties icon in the preview.
* New: change history panel - jump back to any earlier step.
* New: a new page's link (slug) follows its title until it is published.
* Fix: copy/paste now keeps the advanced settings of widgets.

## 1.6.0

* New: "Advanced" settings for every widget and container - margin, width, alignment, typography (size, weight, text align), border, corner radius, shadow, opacity, hide on desktop/tablet/mobile, extra CSS class and anchor ID.
* Advanced settings can be set per device (tablet/mobile) and are compiled to safe, whitelisted CSS.

## 1.5.0

* New: hover and selection frames in the editor for every element, with the properties icon (right) and the container's properties icon (left).
* New: rich text toolbar (bold, italic, underline, lists, headings, quote, alignment, links, HTML view) in all rich text fields.
* New: the Image widget shows a sample picture in the editor until an image is chosen.
* New: Icon list - a different icon for every item, or the same icon for all.
* New: the Notice text is rich text.
* New: page title can be edited in the builder; a new page shows "Publish" (then "Save"), "Save draft" and "Preview".
* Fix: "View page" on a new page no longer gives a 404; unsaved changes are saved first.
* Fix: pages created in the builder are saved as real drafts (WordPress deletes auto-drafts after a week).

## 1.4.1

* Change: the "Edit with HexaBuilder" button in the block editor now sits in the top toolbar, next to the list view button.

## 1.4.0

* New widgets (also in the Free version): Icon list, Numbers, Notice and Quote.

## 1.3.6

* Fix: a Posts grid on a builder post could call itself without end and crash the page (the grid no longer lists the page it is on, and dynamic widgets are not rendered inside their own excerpts).
* Fix: "Update" in the classic editor (or Quick Edit, or another plugin) no longer replaces the content of a builder page with an old copy; the page is always generated from its layout.
* Fix: with an expired licence, pages with a premium widget saved by an older version (or pointing to a deleted category) could not be saved at all.
* Fix: Posts grid kept only the first 100 terms of a taxonomy; any existing term is now accepted.
* Fix: colours changed in the editor were not written to the site stylesheet until the settings were saved in wp-admin.
* Fix: the Free copy is now really switched off when PRO is active, and deleting one copy never removes the data the other one still uses.

## 1.3.5

* New: optional "Upgrade to PRO" link (shown only without a licence, only when a product page URL is configured).

## 1.3.4

* Fix (PRO build): with an active licence the Widgets screen shows "Coming soon" for planned packs instead of "PRO widget packs".

## 1.3.3

* Fix (PRO build): planned packs (Forms, WooCommerce, ACF) are no longer shown as owned.

## 1.3.2

* Change (PRO build): uninstall cleanup moved from uninstall.php to the Freemius `after_uninstall` hook (required by Freemius deployment). Same behaviour: data is only removed when "Delete all plugin data" is enabled.

## 1.3.1

* Change: one paid plan, no site tiers (removed the site-limit logic and the "too many sites" state).
* New: renew / manage licence link in the editor banner and on the Widgets screen (PRO build).
* New: HexaBuilder Free and PRO can no longer run together - PRO switches the Free copy off.
* New: privacy policy text for the Freemius licensing service (PRO build).

## 1.3.0

* New: Freemius integration for the PRO package (licence activation, account page, one paid plan "pro"). The package published on WordPress.org does not include the SDK.

## 1.2.2

* New: Posts grid can list any public content type (custom post types) and filter by any public taxonomy term, not only post categories.

## 1.2.1

* Fix: saving in the editor now purges page caches (WP Rocket, LiteSpeed, W3 Total Cache, WP Super Cache, WP Fastest Cache, Breeze, Cache Enabler, SiteGround) so the live page shows the change immediately. New action `hexa_post_saved` for custom cache layers.

## 1.2.0

* New: PRO "Essentials" widget pack (licensed add-on, not part of the wp.org build): Accordion / FAQ (optional FAQ schema), Tabs (keyboard accessible), Pricing plan, Testimonial, Icon box, Posts grid.
* New: repeater field type for widgets with lists of items.
* New: Polish translation updated.

## 1.1.0

* New: licence infrastructure for a future paid add-on (licence states, 14-day grace period, read-only premium widgets after expiry). The free plugin contains no locked features and makes no external calls.

## 1.0.0

* Change: internal prefix is now "hexa_" (options, post meta, hooks, REST namespace hexa/v1). Data from earlier test builds is migrated automatically on the first load.
* New: Widgets screen (HexaBuilder > Widgets) - turn widgets on or off in the editor and see the planned PRO packs. Disabling a widget only hides it from the Add panel; existing content is never changed.
* New: WordPress Site Health integration (debug information and a CSS directory check).
* Removed: the temporary Dev screen and its setting.
* Fix: React is no longer bundled; the editor uses the React provided by WordPress (the script went from 263 KB to 40 KB).
* Fix: uninstall now also removes the template, stylesheet-stamp and CSS epoch data when "Delete all plugin data" is enabled.
* Docs: source location and build instructions (`npm install && npm run build`).

## 0.4.1

* Performance: changing design tokens or the theme only rewrites one small stylesheet; page stylesheets are recompiled lazily, one page at a time, when a page is viewed (no timeouts on large sites).
* Fix: a duplicated page (Duplicate Post and similar plugins) or a page whose stylesheet file is missing now gets its stylesheet regenerated automatically.
* Security: pasted elements are validated again (nesting depth, allowed properties, field types, link protocols).
* Import: Gutenberg image blocks become Image widgets.
* The editor screen is excluded from page caches.

## 0.4.0

* New widgets: Image (media library, responsive srcset), Spacer, Divider.
* New: copy, cut and paste of elements (Ctrl+C / X / V), also between pages.
* New: "Style" tab - edit global design tokens (colours, spacing) with live preview; theme colours shown read-only.
* New: "Restore original content" and a link to the WordPress revision history in the editor's More menu.

## 0.3.2

* New: saving from the builder now creates WordPress revisions that include the layout; restoring a revision brings the layout back and rebuilds the page.
* Docs: build instructions for the editor sources (see "Source code").

## 0.3.1

* New: "Import existing content" - a page that already has content (block editor or classic) opens with a banner; one click converts it into containers and widgets (headings, buttons, groups/columns, text). Review and undo before saving.

## 0.3.0

* New: theme integration - fonts are inherited, the theme colour palette becomes theme-* design tokens, block themes provide the container width, the editor preview loads the theme stylesheets.
* New: page templates - Theme default, Full width (theme header and footer kept) and Canvas.
* New: "Theme button" style for the Button widget (uses the theme's own button styling).
* New: Theme integration panel in the settings (can be switched off).

## 0.2.0

* Renamed to HexaBuilder (data from the pre-release "WP Power Builder" is migrated automatically; deactivate the old plugin first).
* New: full-screen visual editor - layers tree with drag & drop, properties panel generated from the widget schema, live preview in an iframe, Desktop/Tablet/Mobile editing, undo/redo, keyboard shortcuts, save with validation warnings.
* New: REST API (hexa/v1): save layout, server-side widget preview, edit-lock refresh.
* New: a backup of the original content is kept when the builder first takes over a page that already has content.
* New: "Edit with HexaBuilder" panel in the block editor.
* Fix: button widget no longer stretches to the full width of a flex column.

## 0.1.1

* Fix: "Edit with HexaBuilder" showed "not allowed to access this page" (editor request is now handled before WordPress checks page access).

## 0.1.0

* Initial development build: layout tree, renderer, CSS compiler, 3 widgets, canvas template, uninstall option, pl_PL translation.

