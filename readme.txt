=== HexaBuilder ===
Contributors: rockettom
Tags: page builder, layout, containers, flexbox, grid
Requires at least: 7.0
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.6.4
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
* Widgets (10): Heading, Text, Button, Image, Spacer, Divider, Icon list, Numbers, Notice, Quote (switch them on or off under HexaBuilder > Widgets)
* PRO widgets: Accordion / FAQ (with FAQ structured data), Tabs, Pricing plan, Testimonial, Icon box, Posts grid
* Advanced settings for every widget and container: margin, width, alignment, typography, border, corner radius, shadow, opacity, hide on desktop / tablet / mobile, extra CSS class and anchor ID - compiled to safe, whitelisted CSS
* Rich text editing (bold, lists, links, headings, alignment) in text fields
* Change history panel, renameable layers, move arrows for containers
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
= 1.6.4 =
* Changed: the Widgets screen no longer lists planned packs (Forms, WooCommerce, ACF). New widgets are announced only when they exist.

= 1.6.3 =
* Fix: pasting an element applies the same rules as saving (widgets keep only their own settings; visibility, CSS class and anchor ID are not per-device).
* Fix: a duplicated or pasted element does not copy the anchor ID (it must be unique on the page).
* Fix: the Posts grid preview in the editor leaves out the page being edited, as on the front end.

= 1.6.2 =
* Fix: on a small screen the editor's desktop view now shows the real desktop layout (scaled down) - tablet rules no longer leaked into it.
* Fix: a tablet/mobile change of one border or flex setting no longer resets the others.
* Fix: elements hidden on the current device stay visible (faded) and selectable in the editor.
* Fix: an anchor ID can be used only once per page.
* Fix: the extra CSS class is applied in the editor preview of every widget.

= 1.6.1 =
* New: Quote and Icon box texts now use the rich text editor (paragraphs, bold, lists, links).
* New: layers can be renamed (double-click), selecting a layer scrolls the preview to it.
* New: arrows to move a container up or down next to its properties icon in the preview.
* New: change history panel - jump back to any earlier step.
* New: a new page's link (slug) follows its title until it is published.
* Fix: copy/paste now keeps the advanced settings of widgets.

= 1.6.0 =
* New: "Advanced" settings for every widget and container - margin, width, alignment, typography (size, weight, text align), border, corner radius, shadow, opacity, hide on desktop/tablet/mobile, extra CSS class and anchor ID.
* Advanced settings can be set per device (tablet/mobile) and are compiled to safe, whitelisted CSS.

= 1.5.0 =
* New: hover and selection frames in the editor for every element, with the properties icon (right) and the container's properties icon (left).
* New: rich text toolbar (bold, italic, underline, lists, headings, quote, alignment, links, HTML view) in all rich text fields.
* New: the Image widget shows a sample picture in the editor until an image is chosen.
* New: Icon list - a different icon for every item, or the same icon for all.
* New: the Notice text is rich text.
* New: page title can be edited in the builder; a new page shows "Publish" (then "Save"), "Save draft" and "Preview".
* Fix: "View page" on a new page no longer gives a 404; unsaved changes are saved first.
* Fix: pages created in the builder are saved as real drafts (WordPress deletes auto-drafts after a week).

= 1.4.1 =
* Change: the "Edit with HexaBuilder" button in the block editor now sits in the top toolbar, next to the list view button.

= 1.4.0 =
* New widgets (also in the Free version): Icon list, Numbers, Notice and Quote.

= Earlier versions =
See CHANGELOG.md in the plugin folder or https://github.com/rockettom/hexabuilder
