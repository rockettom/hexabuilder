=== HexaBuilder ===
Contributors: hexaapp
Tags: page builder, layout, containers, flexbox, grid
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.18.1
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
* Widgets (43): Heading, Text, Button (with an icon), Image, Image box, Image carousel, HTML, Spacer, Divider, Icon list, Numbers, Notice, Quote, Video, Gallery, Social icons, Shortcode, Star rating, Icon, Map, Breadcrumbs, Table of contents, Accordion / FAQ (with FAQ structured data) and Tabs with any elements inside, Testimonial, Icon box, Connector (arrows between elements), Dimensions on a photo, Stamp, Brace, Winding path, Photo in parts, Paper photo, Trait scale, Folded leaflet, Envelope, Metro line, Exploded layers, Letters with photos, Text around a shape, Slider, Progress bars, Animated numbers (switch them on or off under HexaBuilder > Widgets)
* Container layouts: rows and columns, grid, free board with elements dragged to any place, stairs, newspaper columns, cork board, honeycomb of hexagons, and even cards whose titles and buttons always line up
* Container backgrounds: image, gradient and colour overlay, set per device; ready-made Hero and Call to action sections
* Advanced settings for every widget and container: margin, width, alignment, typography, border, corner radius, shadow, opacity, hide on desktop / tablet / mobile, extra CSS class and anchor ID - compiled to safe, whitelisted CSS
* Copy and paste a style between elements, import and export layouts as JSON files
* Rich text editing (bold, lists, links, headings, alignment) in text fields
* Icon picker: more than 2,000 searchable icons from Lucide (https://lucide.dev, ISC licence, bundled in assets/icons - no external requests)
* Change history panel, renameable layers, move arrows for containers
* Theme integration: inherits theme fonts, uses the theme colour palette as design tokens, follows the theme's content width
* Import: convert existing block-editor or classic content into containers and widgets (with a backup of the original)
* Page templates: Theme default, Full width, Canvas
* Translations: English, Polish (pl_PL)

== Installation ==

1. Upload the plugin and activate it.
2. Go to HexaApp > Settings (HexaBuilder) and choose the content types.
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
* Website: https://hexaapp.org
* Support: support@hexaapp.org
* Public repository: https://github.com/rockettom/hexabuilder

To rebuild `assets/editor/editor.js` (Node.js 18 or newer):

`cd editor-src`
`npm install && npm run build`

The build uses esbuild and zustand (MIT licensed). React and ReactDOM are not bundled - the editor uses the copies that ship with WordPress. The `node_modules` folder is not part of the plugin package.

== External services ==

The Video widget can show videos hosted on YouTube or Vimeo. Nothing is loaded from these services when the page opens: the visitor sees a cover with a play button, and only after clicking it is the video player loaded from the service, which then receives the visitor's IP address and browser data.

* YouTube (Google): the privacy-enhanced player at youtube-nocookie.com is used. Terms: https://www.youtube.com/t/terms - Privacy: https://policies.google.com/privacy
* Vimeo: the player at player.vimeo.com is used with the "do not track" option. Terms: https://vimeo.com/terms - Privacy: https://vimeo.com/privacy

The Map widget can show a map from OpenStreetMap or Google Maps. Here too nothing is loaded when the page opens: the visitor sees a placeholder with a "Show map" button, and only after clicking it is the map loaded from the chosen service, which then receives the visitor's IP address and browser data. The coordinates or the address entered in the widget are sent to the service as part of the map address.

* OpenStreetMap: the embedded map at www.openstreetmap.org is used. Terms: https://wiki.osmfoundation.org/wiki/Terms_of_Use - Privacy: https://osmfoundation.org/wiki/Privacy_Policy
* Google Maps: the embedded map at www.google.com/maps is used. Terms: https://maps.google.com/help/terms_maps/ - Privacy: https://policies.google.com/privacy

No other external services are used.

== Screenshots ==

1. The visual editor: layers tree, live canvas and the properties panel of a grid container.
2. The Add panel with ready-made containers, sections and widgets.
3. The Widgets screen: search, groups and switches for every widget.

== Changelog ==
= 1.18.1 =
* Fix: default texts of new widgets and ready-made sections (and the preview in the editor) are now in the language of the page, not in the language of the person who works in the admin. A Polish administrator of an English site gets English texts. Labels of the editor stay in the language of the user.
* Texts already saved in your pages do not change.
* For developers: Storage::in_content_locale() runs a callback in the language of a page.

= 1.18.0 =
* One menu for all HexaApp plugins: a single HexaApp item on the left (licences, start, widgets, settings, skins, modules) instead of three.
* New orange HexaApp icon in the top bar, also on the site itself: a big menu with every screen, a search and the number of new orders, bookings and messages.
* New screens Logo and colours, Fonts, Header, Footer and Texts and contact. The logo, colours, company name, phone, e-mail, address, tax number, address for notifications, terms and privacy policy are entered once and used by the skin and the modules of HexaAddOns.
* All licences on one screen.
* Widgets: a "?" next to every widget says what it is for, what can be set and what is similar, and shows it on an example page. Free and PRO widgets are listed separately, with a filter.
* Fix: an editor could not open lists such as quizzes, loop cards or post templates, although they had the right to edit them.
* For developers: filters hexa_app_menu, hexa_app_menu_foot, hexa_app_menu_current, hexa_site_data, hexa_site_url and hexa_widget_help, action hexa_site_everywhere.

= 1.17.0 =
* New container layout: Free board. Drag the elements with the mouse to any place, also over each other, change their width with a handle and rotate them. The whole board, with its texts, scales like a picture; a tablet and a phone can have their own arrangement.
* New container layout: Stairs. Every element starts lower and further to the right than the one before.
* New container layout: Newspaper. The text flows through several columns under a shared heading and picture.
* New container layout: Cork board. Elements become notes and photos pinned a little askew.
* New widget: Folded leaflet: a cover and three panels that unfold after a click. Every panel can hold any elements.
* New widget: Envelope: opens after a click and lets out a card with an invitation, a coupon or any elements.
* New widget: Metro line: stops, interchanges and branches, from left to right or from the top down.
* New widget: Exploded layers: the layers of a product move apart, each with its description.
* New widget: Letters with photos: big lettering with a different photo in every letter.
* New widget: Text around a shape: a text that flows along the edge of a cut-out picture, a circle, an oval, a diamond or a slanted cut.
* New ready-made sections: Free board, Stairs, Newspaper and Cork board.

= 1.16.0 =
* New widget: Brace: a curly brace or a square bracket with a caption that embraces several elements next to it. It takes their height or width by itself.
* New widget: Winding path: stages along a winding road or line, with numbers or icons. On a phone the path moves to the left side.
* New widget: Photo in parts: one photo divided into strips or rectangles with gaps, like a picture made of several canvases.
* New widget: Paper photo: a picture as an instant photo, a print or torn paper, with tape, rotation and a caption.
* New widget: Trait scale: a marker between two poles, for example mild and sharp.
* New: containers can have a torn paper edge at the top, at the bottom or on all sides, set per device.
* New ready-made sections: Elements with a brace and Torn paper.

= 1.15.0 =
* New layout: Honeycomb: everything you put in the container (texts, icons, pictures, other containers) becomes a hexagon and the rows fit into each other, with a different number of columns on each device.
* New layout: Even cards: titles, texts and buttons of neighbouring cards always stand in the same rows, whatever the length of the texts.
* New widget: Connector: an arrow or a line between any two elements of the page. It follows them when the layout changes, for example when columns go one under another on a phone.
* New widget: Dimensions on a photo: lines with arrows and measurements on a picture, for example the width and height of a piece of furniture.
* New widget: Stamp: a round stamp with texts along the arc, an icon or a text in the middle and an optional worn ink effect.
* Developers: field types `range` (a number with a slider) and `node` (another element of the page), and `editor_js` in assets() for a script that also draws in the editor.

= 1.14.0 =
* New widget: Image box: a picture, a heading and a text in one element, with the picture above, on the left or on the right and an optional link.
* New widget: Image carousel: several pictures side by side (a different number on desktop, tablet and phone), with arrows, dots, swiping, optional autoplay with a pause button and a lightbox.
* New widget: HTML: your own code on the page. Scripts, styles and embedded frames are kept only for people who are allowed to add them (the unfiltered_html right in WordPress); for everyone else the code is cleaned on save.
* New: Tabs and Accordion / FAQ can hold any elements - pictures, buttons, columns, other widgets - under the text of each item.
* New: Button: an icon before or after the text.
* Developers: field types `code` and `slot` (a place for elements inside a widget item), Widget_Base::guard() for checks that depend on who saves, and `uses` in assets() for widgets that share the CSS and JS of another widget.

= 1.13.0 =
* New: padding and margin can be set for each side separately (top, bottom, left, right). One common value stays the default; the sides are under "Each side separately" and work per device too.

= 1.12.0 =
* New: Start screen: three steps to a ready page and the state of your HexaApp plugins and licences in one place.
* New: in Layers, elements show their text instead of only a type name, and the list works with the keyboard and screen readers.
* New: Slider: the title of the first slide can be the main heading of the page (H1).
* Improved: every field in the editor has a label for screen readers, and on a phone the editor says that it needs a wider screen.

= 1.11.2 =
* Fix: Colours, borders and spacing set on a widget work also when the header or footer uses the same widget (for example the text colour of an outline button).
* Fix: Texts that widgets add on their own (labels, messages) are saved in the language of the site, not in the language of the person who saves the page. Follows the page language in Polylang and WPML.

= 1.11.1 =
* Fix: The editor shows the colours and fonts of the page also with the Ipsum theme (WordPress 7.2): the theme's styles were cut off at a media query.
* Fix: Elements with display conditions set in PRO stay hidden when PRO is switched off.

= 1.11.0 =
* New: every widget and container has its own icon - in the Add panel, in Layers and on the Widgets screen.
* New: option groups in the properties panel can be folded. The editor remembers what is open, and a dot shows where something is set.
* New: the Widgets screen has search, groups, a tab for each plugin and one click to switch a whole group.
* New: colour pickers and plain names on the Settings screen and on the Style tab.
* Change: simpler wording in the editor; the page layout is now chosen in the "More" menu and "Import a layout" is easier to find.
* Faster: the icon database (about 590 KB) is loaded only when you choose an icon, not every time the editor opens.
* Fix: some buttons in the side panels were light grey on white.
* For add-on developers: filters hexa_widget_icon (icon of a widget) and hexa_widget_is_pro (the PRO label).

= 1.10.0 =
* Fix: widgets and settings of a switched-off plugin or module (e.g. a HexaAddOns module) are no longer removed when the page is saved. They stay in the layout, the editor shows them as "Unavailable widget", and they work again after the module is switched back on.
* New: search and groups in the Add panel.
* For add-on developers: filter hexa_widget_group (group of a widget in the Add panel) and the "menu" key of hexa_editor_config (items of the "More" menu).

= 1.9.0 =
* New in the free version: 7 widgets that were PRO until now - Accordion / FAQ (with FAQ structured data), Tabs, Testimonial, Icon box, Slider (image carousel with keyboard control and a pause button), Progress bars and Animated numbers. Pages made with them in HexaBuilder PRO keep their content: the widget IDs did not change.

= 1.8.0 =
* New for add-on developers (extension API 1): widgets from other plugins can ship their own CSS and JS (Widget_Base::asset_base()), add-ons license their own widget packs (filter hexa_can_edit_pack), name them on the Widgets screen (filter hexa_pack_label) and hook in on the hexa_loaded action after checking HEXA_API_VERSION. Nothing changes for existing pages.

= 1.7.2 =
* Fix: the viewport meta tag is no longer printed twice on block themes (the check added in the previous version did not detect core's tag).

= 1.7.1 =
* Fix: on block themes (e.g. Twenty Twenty-Five) the Canvas template printed the page title and the viewport meta tag twice; the Wide template printed the viewport tag twice.

= 1.7.0 =
* New: icon picker with search and more than 2,000 icons (Lucide, ISC licence) in the Icon and Icon list widgets. Only the icons used on a page are added to it, as inline SVG; nothing is loaded from external servers. Existing icons and pages keep working.

= 1.6.3 =
* Requirement: the minimum PHP version is now 8.3 (was 8.2). On older PHP the plugin shows a notice and does not load.

= 1.6.2 =
* Dev: the editor settings block and the breadcrumbs structured data are printed with wp_print_inline_script_tag() / wp_get_inline_script_tag() instead of hand-written script tags.
* Template variables use the plugin prefix (hexabuilder_).
* Plugin URI now points to the plugin page, different from the author URI.

= 1.6.1 =
* Fix: "Full width" pages in block themes (Twenty Twenty-Two to Twenty Twenty-Five) loaded the theme's scripts in the wrong order, so the mobile menu and other interactive blocks did not work. "Canvas" pages are built the same safe way.
* Fix: the Settings screen now confirms the save and tells you which values were out of range and corrected.
* Fix: uninstalling with "Delete data" now also removes the remaining internal options.
* Breadcrumbs: an item without a title is shown as "(no title)" instead of an empty link.
* Stylesheet folders get an empty index.php, and the stored plugin version is updated after an update copied without activation.

= 1.6.0 =
* New widgets: Breadcrumbs (home, parent pages or the post's category, current page; optional BreadcrumbList structured data from the real links) and Table of contents (built on the server from the headings of the page when it is viewed; headings get anchors automatically; no script).
* Developers: filters hexa_builder_post_types, hexa_used_widgets, hexa_css_stamp, hexa_widget_data and actions hexa_enqueue / hexa_enqueue_post; Frontend::enqueue_for() and Frontend::view_html() for other builder posts.

= 1.5.1 =
* Fix: an element hidden by a script (e.g. the other panel of a switch) stays hidden even when it has a flex or grid layout.
* Developers: new filters hexa_node_html (final HTML of an element when the layout is saved), hexa_view_html (page HTML on each view), hexa_tree_css (extra CSS for the editor preview, REST route hexa/v1/preview-css) and more field types for extension settings in the editor.

= 1.5.0 =
* New widgets: Star rating (e.g. 4.5 / 5, SVG, no script), Icon (with optional link and circle or square background), Map (OpenStreetMap or Google Maps; the map loads only after the visitor clicks "Show map").
* New: copy the style of an element (advanced settings, all devices) and paste it onto another - also on another page.
* New: export the whole page or the selected element as a JSON file and import such a file into any page (re-validated like a paste).
* New: repeater items can hold an image.
* Developers: new filters hexa_node_extra, hexa_node_classes, hexa_page_css and hexa_editor_config.

= 1.4.4 =
* Fix: "Outline" buttons showed no border (a general button rule overrode the border colour).

= 1.4.3 =
* Changed: plugin author is now HexaApp (https://hexaapp.org, support@hexaapp.org).

= 1.4.2 =
* Changed: each page now loads a single stylesheet (base styles, design tokens, the widgets it uses and its layout) instead of one file per widget - fewer render-blocking requests.
* Fix: the Canvas template wraps the page in a <main> landmark (unless the page already has one), for screen readers.

= 1.4.1 =
* Fix: page and design-token stylesheets are now loaded over https on sites whose WordPress address is saved as http:// but which are viewed over https:// (browsers blocked them as mixed content, so the page lost its layout). Background images are written without a fixed scheme for the same reason.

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
