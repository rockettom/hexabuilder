=== HexaBuilder ===
Contributors: tmzaappl
Tags: page builder, layout, containers, flexbox, grid
Requires at least: 7.0
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.4.0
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
* Widgets (14): Heading, Text, Button, Image, Spacer, Divider, Icon list, Numbers, Notice, Quote, Video, Gallery, Social icons, Shortcode (switch them on or off under HexaBuilder > Widgets)
* Container backgrounds: image, gradient and colour overlay, set per device; ready-made Hero and Call to action sections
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

== External services ==

The Video widget can show videos hosted on YouTube or Vimeo. Nothing is loaded from these services when the page opens: the visitor sees a cover with a play button, and only after clicking it is the video player loaded from the service, which then receives the visitor's IP address and browser data.

* YouTube (Google): the privacy-enhanced player at youtube-nocookie.com is used. Terms: https://www.youtube.com/t/terms - Privacy: https://policies.google.com/privacy
* Vimeo: the player at player.vimeo.com is used with the "do not track" option. Terms: https://vimeo.com/terms - Privacy: https://vimeo.com/privacy

No other external services are used.

== Screenshots ==

1. The visual editor with the layers tree, the canvas and the properties panel.
2. The Widgets screen.

== Changelog ==
= 1.4.0 =
* New widgets: Video (YouTube, Vimeo or a media library file; the YouTube/Vimeo player loads only after a click), Gallery (columns per device, lightbox), Social icons, Shortcode (output of other plugins, e.g. contact forms).
* New: container background - image from the media library (size, position, repeat, fixed), two-colour gradient and colour overlay, each per device.
* New: ready-made "Hero section" and "Call to action" sections in the Add panel.

= 1.3.7 =
* Fix: activation no longer creates default settings before an import of older data can run (defaults apply automatically until settings are saved).
* Changed: the media library address (ajaxurl) in the editor is added with the WordPress script API instead of an inline script tag.
* Changed: the WordPress.org package no longer contains translation files or the one-time import of pre-release data; translations are delivered by translate.wordpress.org.
* Changed: readme contributor is the WordPress.org account that owns the plugin.

= 1.3.6 =
* Fix: the editor failed to open with a critical error in 1.3.4-1.3.5 (licensing helper out of date).
* Changed: the move arrows in the preview now move the selected element itself (container or widget) and appear only on the selected element, so a click never moves something else by accident. The preview follows the moved element.
* New: Alt+Up / Alt+Down move the selected element; the up/down buttons in the properties panel are greyed out at the first/last position.
* Fix: a button can be centred or aligned with the margin "auto" and width settings in any container.
* Changed: advanced settings that have no effect are hidden - no typography for Divider, Spacer and Image; text alignment is shown only where the widget has no alignment field of its own.

= 1.3.5 =
* Fix: container move arrows - one clear set, greyed out at the first/last position and hidden when there is nothing to swap with.
* New: colour fields have a "no colour (transparent)" button, so a container's background can be cleared.

= 1.3.4 =
* Changed: the Widgets screen no longer lists planned packs (Forms, WooCommerce, ACF). New widgets are announced only when they exist. The PRO widgets list shows only existing PRO widgets.

= 1.3.3 =
* Fix: pasting an element applies the same rules as saving (widgets keep only their own settings; visibility, CSS class and anchor ID are not per-device).
* Fix: a duplicated or pasted element does not copy the anchor ID (it must be unique on the page).

= 1.3.2 =
* Fix: on a small screen the editor's desktop view now shows the real desktop layout (scaled down) - tablet rules no longer leaked into it.
* Fix: a tablet/mobile change of one border or flex setting no longer resets the others.
* Fix: elements hidden on the current device stay visible (faded) and selectable in the editor.
* Fix: an anchor ID can be used only once per page.
* Fix: the extra CSS class is applied in the editor preview of every widget.
* Fix: the PRO widget list on the Widgets screen was out of date.

= 1.3.1 =
* New: Quote and Icon box texts now use the rich text editor (paragraphs, bold, lists, links).
* New: layers can be renamed (double-click), selecting a layer scrolls the preview to it.
* New: arrows to move a container up or down next to its properties icon in the preview.
* New: change history panel - jump back to any earlier step.
* New: a new page's link (slug) follows its title until it is published.
* Fix: copy/paste now keeps the advanced settings of widgets.

= 1.3.0 =
* New: "Advanced" settings for every widget and container - margin, width, alignment, typography (size, weight, text align), border, corner radius, shadow, opacity, hide on desktop/tablet/mobile, extra CSS class and anchor ID.
* Advanced settings can be set per device (tablet/mobile) and are compiled to safe, whitelisted CSS.

= 1.2.0 =
* New widgets: Icon list (a different icon per item or one for all), Numbers, Notice and Quote.
* New: hover and selection frames in the editor for every element, with the properties icon (right) and the container's properties icon (left).
* New: rich text toolbar (bold, italic, underline, lists, headings, quote, alignment, links, HTML view) in rich text fields.
* New: the Image widget shows a sample picture in the editor until an image is chosen.
* New: page title can be edited in the builder; a new page shows "Publish" (then "Save"), "Save draft" and "Preview".
* Fix: "View page" on a new page no longer gives a 404; unsaved changes are saved first.
* Fix: pages created in the builder are saved as real drafts (WordPress deletes auto-drafts after a week).

= 1.1.1 =
* Change: the "Edit with HexaBuilder" button in the block editor now sits in the top toolbar, next to the list view button.

= 1.1.0 =
* New widgets: Notice and Quote.

= Earlier versions =
See CHANGELOG.md in the plugin folder or https://github.com/rockettom/hexabuilder
