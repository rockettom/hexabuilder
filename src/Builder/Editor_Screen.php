<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Admin\Menu;
use HexaBuilder\Core\Settings;
use HexaBuilder\Licensing\Feature_Gate;
use HexaBuilder\Core\Theme_Bridge;
use HexaBuilder\Widgets\Registry;
use HexaBuilder\Widgets\Widget_Groups;
use HexaBuilder\Widgets\Widget_Icons;

/**
 * Full-screen visual editor WITHOUT the WordPress admin menu.
 *
 * The page is not registered in the menu. We intercept the request on
 * admin_menu (it fires in wp-admin/includes/menu.php BEFORE WordPress checks
 * access to the requested page and before any admin chrome is printed),
 * output our own HTML document and exit.
 */
final class Editor_Screen {

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'maybe_render' ), 0 );
	}

	public static function maybe_render(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || 'hexa-editor' !== $_GET['page'] ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$post    = $post_id ? get_post( $post_id ) : null;

		if ( ! $post || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You are not allowed to edit this item.', 'hexabuilder' ), '', array( 'response' => 403 ) );
		}
		if ( ! in_array( $post->post_type, Settings::builder_post_types(), true ) ) {
			wp_die( esc_html__( 'The builder is not enabled for this content type.', 'hexabuilder' ), '', array( 'response' => 400 ) );
		}

		$locker = wp_check_post_lock( $post_id );
		if ( $locker ) {
			$user = get_userdata( (int) $locker );
			wp_die(
				esc_html(
					sprintf(
						/* translators: %s: user display name */
						__( '%s is currently editing this item.', 'hexabuilder' ),
						$user ? $user->display_name : '?'
					)
				),
				'',
				array( 'response' => 409 )
			);
		}
		wp_set_post_lock( $post_id );

		nocache_headers();
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- standard constant read by page-cache plugins.
		}
		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );

		$config = self::config( $post );
		$json   = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE );

		wp_register_style( 'hexa-editor', HEXA_URL . 'assets/editor/editor.css', array(), HEXA_VERSION );
		// React comes from WordPress (script handles "react", "react-dom", "react-jsx-runtime").
		wp_register_script( 'hexa-editor', HEXA_URL . 'assets/editor/editor.js', array( 'react', 'react-dom', 'react-jsx-runtime' ), HEXA_VERSION, true );

		// Media library (image picker) for users who may upload files.
		$media = current_user_can( 'upload_files' );
		if ( $media ) {
			wp_enqueue_media( array( 'post' => $post_id ) );
		}
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex,nofollow">
	<title><?php echo esc_html( sprintf( /* translators: %s: post title */ __( 'HexaBuilder - %s', 'hexabuilder' ), get_the_title( $post ) ) ); ?></title>
	<?php
	wp_print_styles( 'hexa-editor' );
	if ( $media ) {
		wp_print_styles( 'media-views' );
	}
	?>
</head>
<body class="hxb-editor-body">
	<div id="hxb-root"></div>
	<?php
	if ( $media ) {
		?>
		<?php
		wp_add_inline_script( 'media-editor', 'var ajaxurl = ' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';', 'before' );
		wp_print_scripts( 'media-editor' );
		wp_print_media_templates();
	}
	?>
	<?php
	// Editor settings as a JSON data block (encoded with the HEX flags, so it cannot close the tag).
	wp_print_inline_script_tag( $json, array( 'type' => 'application/json', 'id' => 'hxb-config' ) );
	?>
	<?php wp_print_scripts( 'hexa-editor' ); ?>
</body>
</html>
		<?php
		exit;
	}

	/** Link to the newest WordPress revision screen, or '' when the post has no revisions. */
	private static function history_url( \WP_Post $post ): string {
		if ( ! wp_revisions_enabled( $post ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return '';
		}
		$revisions = wp_get_post_revisions( $post->ID, array( 'posts_per_page' => 1, 'check_enabled' => false ) );
		$latest    = reset( $revisions );
		return $latest ? admin_url( 'revision.php?revision=' . (int) $latest->ID ) : '';
	}

	/**
	 * Fields of a widget with the default values of another copy of them (the same fields in another language).
	 *
	 * @param array<string,mixed> $fields Fields to keep, with their labels.
	 * @param array<string,mixed> $source The same fields with the default values to take.
	 * @return array<string,mixed>
	 */
	private static function with_defaults( array $fields, array $source ): array {
		foreach ( $fields as $key => $field ) {
			$other = $source[ $key ] ?? null;
			if ( ! is_array( $field ) || ! is_array( $other ) ) {
				continue;
			}
			if ( array_key_exists( 'default', $other ) ) {
				$fields[ $key ]['default'] = $other['default'];
			}
			if ( is_array( $field['item_fields'] ?? null ) && is_array( $other['item_fields'] ?? null ) ) {
				$fields[ $key ]['item_fields'] = self::with_defaults( $field['item_fields'], $other['item_fields'] );
			}
		}
		return $fields;
	}

	/** Texts of new widgets and ready-made sections. They stay in the page. @return array<string,string> */
	private static function sample_strings(): array {
		return array(
			'heading'    => __( 'Your heading', 'hexabuilder' ),
			'text'       => __( 'Edit this text in the Properties panel.', 'hexabuilder' ),
			'button'     => __( 'Button', 'hexabuilder' ),
			/* translators: %d: item number */
			'item_n'     => __( 'Item %d', 'hexabuilder' ),
			'hero_title' => __( 'A clear headline for your page', 'hexabuilder' ),
			'hero_text'  => __( 'One or two sentences that explain what you offer and why it matters.', 'hexabuilder' ),
			'cta_title'  => __( 'Ready to start?', 'hexabuilder' ),
			'cta_text'   => __( 'Tell visitors what to do next.', 'hexabuilder' ),
			'get_in_touch' => __( 'Get in touch', 'hexabuilder' ),
		);
	}

	/**
	 * Configuration handed to the React editor.
	 *
	 * @param \WP_Post $post Post.
	 * @return array<string,mixed>
	 */
	private static function config( \WP_Post $post ): array {
		$settings = Settings::all();
		$tree     = Storage::load( $post->ID );
		$enabled  = Storage::is_enabled( $post->ID );

		$widgets = array();
		$css     = array();
		$scripts = array();
		// Texts that go into the page are in the language of the page, labels of the editor in the language of the user.
		list( $page_fields, $page_strings ) = Storage::in_content_locale(
			$post->ID,
			static fn(): array => array(
				array_map( static fn( $widget ): array => $widget->fields(), Registry::all() ),
				self::sample_strings(),
			)
		);
		foreach ( Registry::all() as $key => $widget ) {
			$widgets[] = array(
				'locked'  => ! Feature_Gate::can_edit_pack( $widget->pack() ),
				'id'      => $widget->id(),
				'title'   => $widget->title(),
				'pack'    => $widget->pack(),
				'group'   => Widget_Groups::of( $widget ),
				'icon'    => Widget_Icons::of( $widget ),
				'dynamic' => $widget->is_dynamic(),
				'preview' => $widget->preview_mode(),
				'fields'  => self::with_defaults( $widget->fields(), $page_fields[ $key ] ?? array() ),
			);
			$assets = $widget->assets();
			$url    = ! empty( $assets['css'] ) && str_ends_with( (string) $assets['css'], '.css' ) ? $widget->asset_url( (string) $assets['css'] ) : '';
			if ( '' !== $url ) {
				$css[] = $url;
			}
			if ( ! empty( $assets['editor_js'] ) && ! empty( $assets['js'] ) ) {
				$scripts[] = add_query_arg( 'ver', $widget->asset_version(), $widget->asset_url( (string) $assets['js'] ) );
			}
		}

		$global_inline = 'inline' === get_option( Css_Writer::OPT_GLOBAL_MODE, 'file' ) ? (string) get_option( Css_Writer::OPT_GLOBAL_INLINE, '' ) : '';

		$config = array(
			'postId'         => $post->ID,
			'title'          => 'auto-draft' === $post->post_status ? '' : (string) $post->post_title,
			'status'         => 'auto-draft' === $post->post_status ? 'draft' : (string) $post->post_status,
			'canPublish'     => current_user_can( (string) get_post_type_object( $post->post_type )->cap->publish_posts ),
			'restUrl'        => esc_url_raw( rest_url( 'hexa/v1/' ) ),
			'uploadsUrl'     => esc_url_raw( (string) ( wp_get_upload_dir()['baseurl'] ?? '' ) ),
			'nonce'          => wp_create_nonce( 'wp_rest' ),
			'tree'           => $tree ?? array( 'version' => Tree::VERSION, 'root' => array() ),
			'enabled'        => $enabled,
			'hasContent'     => ! $enabled && '' !== trim( (string) $post->post_content ),
			'template'       => Storage::template( $post->ID ),
			'widgets'        => $widgets,
			'groups'         => Widget_Groups::labels(),
			'menu'           => array(), // Extensions: items of the "More" menu, array( 'label' => ..., 'event' => name of the DOM event sent to document ).
			'license'        => array_merge( Feature_Gate::status(), array( 'account_url' => Feature_Gate::account_url() ) ),
			'disabledWidgets' => array_values( (array) ( $settings['disabled_widgets'] ?? array() ) ),
			'schema'         => Css_Compiler::schema(),
			'icons'          => \HexaBuilder\Widgets\Icons::builtin_markup(),
			'iconsUrl'       => HEXA_URL . 'assets/icons/lucide.js?ver=' . HEXA_VERSION, // Full icon set, loaded by the editor when it is needed.
			'widgetKeys'     => Css_Compiler::WIDGET_KEYS,
			'desktopOnly'    => Css_Compiler::DESKTOP_ONLY,
			'limits'         => array( 'depth' => \HexaBuilder\Builder\Tree::MAX_DEPTH, 'nodes' => \HexaBuilder\Builder\Tree::MAX_NODES ),
			'tokens'         => (array) $settings['tokens'],
			'tokenLabels'    => Settings::token_labels(),
			'themeTokens'    => ! empty( $settings['theme_integration'] ) ? array_keys( Theme_Bridge::tokens() ) : array(),
			'canManage'      => current_user_can( Menu::CAP ),
			'breakpoints'    => (array) $settings['breakpoints'],
			'containerWidth' => (string) $settings['container_width'],
			'themeCss'       => $settings['theme_integration'] ? Theme_Bridge::preview_css() : array( 'links' => array(), 'inline' => '' ),
			'css'            => array(
				'core'   => HEXA_URL . 'assets/frontend/core.css',
				'global' => Css_Writer::url() . '/global.css?ver=' . rawurlencode( (string) get_option( Css_Writer::OPT_GLOBAL_HASH, HEXA_VERSION ) ),
				'inline' => $global_inline,
				'widgets' => $css,
			),
			'canvasJs'       => array_filter( $scripts ), // Scripts of widgets that also draw in the canvas.
			'exitUrl'        => (string) get_edit_post_link( $post->ID, 'raw' ),
			'hasBackup'      => '' !== trim( (string) get_post_meta( $post->ID, Storage::META_BACKUP, true ) ) && $enabled,
			'historyUrl'     => self::history_url( $post ),
			'viewUrl'        => (string) ( 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post ) ),
			'i18n'           => self::strings(),
			'samples'        => $page_strings,
		);
		/**
		 * Filter the editor configuration (extensions add their own keys).
		 *
		 * @param array<string,mixed> $config Configuration.
		 * @param \WP_Post            $post   Edited post.
		 */
		return (array) apply_filters( 'hexa_editor_config', $config, $post );
	}

	/** @return array<string,string> */
	private static function strings(): array {
		return array(
			'layers'          => __( 'Layers', 'hexabuilder' ),
			'add'             => __( 'Add', 'hexabuilder' ),
			'properties'      => __( 'Properties', 'hexabuilder' ),
			'save'            => __( 'Save', 'hexabuilder' ),
			'saving'          => __( 'Saving...', 'hexabuilder' ),
			'saved'           => __( 'Saved', 'hexabuilder' ),
			'unsaved'         => __( 'Unsaved changes', 'hexabuilder' ),
			'save_failed'     => __( 'Saving failed:', 'hexabuilder' ),
			'exit'            => __( 'Exit', 'hexabuilder' ),
			'view'            => __( 'View page', 'hexabuilder' ),
			'import_title'    => __( 'This page already has content.', 'hexabuilder' ),
			'import_note'     => __( 'Import it to convert the existing content into containers and widgets. You can review and undo before saving; a backup of the original is kept.', 'hexabuilder' ),
			'import_btn'      => __( 'Import existing content', 'hexabuilder' ),
			'importing'       => __( 'Importing...', 'hexabuilder' ),
			'start_empty'     => __( 'Start from scratch', 'hexabuilder' ),
			'choose_image'    => __( 'Choose image', 'hexabuilder' ),
			'change_image'    => __( 'Change image', 'hexabuilder' ),
			'remove_image'    => __( 'Remove', 'hexabuilder' ),
			'use_image'       => __( 'Use this image', 'hexabuilder' ),
			'image_id'        => __( 'Image ID', 'hexabuilder' ),
			'paste_too_deep'  => __( 'Cannot paste here: the nesting would be too deep.', 'hexabuilder' ),
			'copy'            => __( 'Copy', 'hexabuilder' ),
			'paste'           => __( 'Paste', 'hexabuilder' ),
			'cut'             => __( 'Cut', 'hexabuilder' ),
			'tab_style'       => __( 'Style', 'hexabuilder' ),
			'style_note'      => __( 'Global design tokens: changes apply to every page built with HexaBuilder.', 'hexabuilder' ),
			'style_colors'    => __( 'Colours', 'hexabuilder' ),
			'style_spacing'   => __( 'Spacing', 'hexabuilder' ),
			'style_theme'     => __( 'Theme colours (read-only)', 'hexabuilder' ),
			'style_save'      => __( 'Save styles', 'hexabuilder' ),
			'style_saved'     => __( 'Styles saved.', 'hexabuilder' ),
			'style_rejected'  => __( 'Some values were rejected and kept unchanged:', 'hexabuilder' ),
			'style_readonly'  => __( 'Only administrators can change global styles.', 'hexabuilder' ),
			'more'            => __( 'More', 'hexabuilder' ),
			'history'         => __( 'Revision history', 'hexabuilder' ),
			'restore_orig'    => __( 'Restore original content', 'hexabuilder' ),
			'restore_confirm' => __( 'Restore the original content and switch the builder off for this page? Unsaved changes will be lost. Your builder layout is kept and returns when you save in the builder again.', 'hexabuilder' ),
			'undo'            => __( 'Undo', 'hexabuilder' ),
			'history_changes' => __( 'Change history', 'hexabuilder' ),
			'history_hint'    => __( 'Click a step to return to it. Later steps stay available until you make a new change.', 'hexabuilder' ),
			'h_initial'       => __( 'Opened', 'hexabuilder' ),
			'h_added'         => __( 'Added', 'hexabuilder' ),
			'h_deleted'       => __( 'Deleted', 'hexabuilder' ),
			'h_duplicated'    => __( 'Duplicated', 'hexabuilder' ),
			'h_moved'         => __( 'Moved', 'hexabuilder' ),
			'h_props'         => __( 'Changed settings', 'hexabuilder' ),
			'h_content'       => __( 'Changed content', 'hexabuilder' ),
			'h_style'         => __( 'Changed style', 'hexabuilder' ),
			'h_imported'      => __( 'Imported', 'hexabuilder' ),
			'copy_style'      => __( 'Copy style', 'hexabuilder' ),
			'paste_style'     => __( 'Paste style', 'hexabuilder' ),
			'export_page'     => __( 'Export page (JSON)', 'hexabuilder' ),
			'export_selection' => __( 'Export selected element (JSON)', 'hexabuilder' ),
			'import_json'     => __( 'Import layout (JSON)...', 'hexabuilder' ),
			'import_invalid'  => __( 'This file is not a HexaBuilder layout.', 'hexabuilder' ),
			'h_import'        => __( 'Imported content', 'hexabuilder' ),
			'h_renamed'       => __( 'Renamed', 'hexabuilder' ),
			'rename'          => __( 'Rename', 'hexabuilder' ),
			'transparent'     => __( 'No color (transparent)', 'hexabuilder' ),
			'rename_hint'     => __( 'Double-click to rename', 'hexabuilder' ),
			'move_container_up'   => __( 'Move container up', 'hexabuilder' ),
			'move_container_down' => __( 'Move container down', 'hexabuilder' ),
			'redo'            => __( 'Redo', 'hexabuilder' ),
			'expand'          => __( 'Expand', 'hexabuilder' ),
			'collapse'        => __( 'Collapse', 'hexabuilder' ),
			'kind_row'        => __( 'Row', 'hexabuilder' ),
			'pick_color'      => __( 'Pick a colour', 'hexabuilder' ),
			'devices'         => __( 'Screen size', 'hexabuilder' ),
			'narrow_title'    => __( 'The editor needs a wider screen', 'hexabuilder' ),
			'narrow_text'     => __( 'On a phone the panels cover the page. Open the editor on a computer or a tablet held sideways.', 'hexabuilder' ),
			'narrow_go'       => __( 'Open anyway', 'hexabuilder' ),
			'desktop'         => __( 'Desktop', 'hexabuilder' ),
			'tablet'          => __( 'Tablet', 'hexabuilder' ),
			'mobile'          => __( 'Mobile', 'hexabuilder' ),
			'template'        => __( 'Page layout', 'hexabuilder' ),
			'tpl_default'     => __( 'Theme default', 'hexabuilder' ),
			'tpl_wide'        => __( 'Full width (theme header and footer)', 'hexabuilder' ),
			'tpl_canvas'      => __( 'Canvas (no header or footer)', 'hexabuilder' ),
			'containers'      => __( 'Containers', 'hexabuilder' ),
			'add_item'        => __( 'Add item', 'hexabuilder' ),
			'slot_add'        => __( 'Put elements here', 'hexabuilder' ),
			'slot_hint'       => __( 'Images, buttons, columns or any other widgets, shown under the text.', 'hexabuilder' ),
			/* translators: %d: number of elements */
			'slot_count'      => __( 'Elements inside: %d', 'hexabuilder' ),
			'slot_edit'       => __( 'Edit elements', 'hexabuilder' ),
			'slot_remove'     => __( 'Remove elements', 'hexabuilder' ),
			'slot_note'       => __( 'Everything you add now goes inside this item. Its title and order are set in the widget.', 'hexabuilder' ),
			'slot_too_deep'   => __( 'Elements cannot be added here: the nesting would be too deep.', 'hexabuilder' ),
			'icon_choose'     => __( 'Choose icon', 'hexabuilder' ),
			'icon_search'     => __( 'Search icons (English names, e.g. cart, phone, arrow)', 'hexabuilder' ),
			'icon_builtin'    => __( 'Basic', 'hexabuilder' ),
			'icon_all'        => __( 'All icons (Lucide)', 'hexabuilder' ),
			/* translators: %d: number of icons found */
			'icon_found'      => __( 'Found: %d', 'hexabuilder' ),
			'icon_loading'    => __( 'Loading icons...', 'hexabuilder' ),
			'icon_more'       => __( 'Type more letters to narrow down the list.', 'hexabuilder' ),
			'icon_none_found' => __( 'No icons found.', 'hexabuilder' ),
			'close'           => __( 'Close', 'hexabuilder' ),
			/* translators: %d: item number */
			'item_n'          => __( 'Item %d', 'hexabuilder' ),
			'locked_widget'   => __( 'Premium widget: requires an active licence', 'hexabuilder' ),
			'lic_grace'       => __( 'Your licence has expired. Premium widgets stay editable for a few more days - please renew.', 'hexabuilder' ),
			'lic_expired'     => __( 'Your licence has expired. Premium widgets are read-only: you can keep or remove them, but not add or change them. Published pages are not affected.', 'hexabuilder' ),
			'lic_manage'      => __( 'Renew or manage licence', 'hexabuilder' ),
			'lic_locked_note' => __( 'This premium widget is read-only. You can move or delete it.', 'hexabuilder' ),
			'widgets'         => __( 'Widgets', 'hexabuilder' ),
			'widget_search'   => __( 'Search widgets', 'hexabuilder' ),
			'widget_none'     => __( 'No widgets found.', 'hexabuilder' ),
			'widget_off'      => __( 'Unavailable widget', 'hexabuilder' ),
			'widget_off_note' => __( 'The plugin or module of this widget is switched off. The widget stays in the layout and works again after you switch it back on. You can move, rename or delete it.', 'hexabuilder' ),
			'container'       => __( 'Container', 'hexabuilder' ),
			'preset_1'        => __( '1 column', 'hexabuilder' ),
			'preset_2'        => __( '2 columns', 'hexabuilder' ),
			'preset_3'        => __( '3 columns', 'hexabuilder' ),
			'preset_sidebar'  => __( 'Sidebar 70/30', 'hexabuilder' ),
			'preset_grid'     => __( 'Grid 3x2', 'hexabuilder' ),
			'preset_brace'    => __( 'Elements with a brace', 'hexabuilder' ),
			'preset_torn'     => __( 'Torn paper', 'hexabuilder' ),
			'preset_honeycomb' => __( 'Honeycomb', 'hexabuilder' ),
			'preset_board'    => __( 'Free board', 'hexabuilder' ),
			'preset_stairs'   => __( 'Stairs', 'hexabuilder' ),
			'preset_newspaper' => __( 'Newspaper', 'hexabuilder' ),
			'preset_corkboard' => __( 'Cork board', 'hexabuilder' ),
			'preset_cards'    => __( 'Even cards', 'hexabuilder' ),
			'preset_hero'     => __( 'Hero section', 'hexabuilder' ),
			'preset_cta'      => __( 'Call to action', 'hexabuilder' ),
			'delete'          => __( 'Delete', 'hexabuilder' ),
			'duplicate'       => __( 'Duplicate', 'hexabuilder' ),
			'move_up'         => __( 'Move up', 'hexabuilder' ),
			'move_down'       => __( 'Move down', 'hexabuilder' ),
			'empty_tree'      => __( 'The page is empty. Add a container to start.', 'hexabuilder' ),
			'select_hint'     => __( 'Select an element to edit its properties.', 'hexabuilder' ),
			'reset'           => __( 'Reset', 'hexabuilder' ),
			'inherited'       => __( 'Inherited', 'hexabuilder' ),
			'editing_for'     => __( 'Editing for:', 'hexabuilder' ),
			'section_layout'  => __( 'Layout', 'hexabuilder' ),
			'section_size'    => __( 'Size and spacing', 'hexabuilder' ),
			'section_look'    => __( 'Appearance', 'hexabuilder' ),
			'section_content' => __( 'Content', 'hexabuilder' ),
			'advanced'        => __( 'Advanced', 'hexabuilder' ),
			'section_typo'    => __( 'Typography', 'hexabuilder' ),
			'section_border'  => __( 'Border and effects', 'hexabuilder' ),
			'section_visibility' => __( 'Visibility', 'hexabuilder' ),
			'section_used'    => __( 'Something is set in this group', 'hexabuilder' ),
			'yes'             => __( 'Yes', 'hexabuilder' ),
			'no'              => __( 'No', 'hexabuilder' ),
			'section_attrs'   => __( 'Attributes', 'hexabuilder' ),
			'p_margin'        => __( 'Margin', 'hexabuilder' ),
			'p_width'         => __( 'Width', 'hexabuilder' ),
			'p_self_align'    => __( 'Align self', 'hexabuilder' ),
			'p_text_align'    => __( 'Text align', 'hexabuilder' ),
			'p_font_size'     => __( 'Font size', 'hexabuilder' ),
			'p_font_weight'   => __( 'Font weight', 'hexabuilder' ),
			'p_border_width'  => __( 'Border width', 'hexabuilder' ),
			'p_border_style'  => __( 'Border style', 'hexabuilder' ),
			'p_border_color'  => __( 'Border color', 'hexabuilder' ),
			'p_radius'        => __( 'Corner radius', 'hexabuilder' ),
			'p_torn'          => __( 'Torn paper edge', 'hexabuilder' ),
			'p_shadow'        => __( 'Shadow', 'hexabuilder' ),
			'p_opacity'       => __( 'Opacity (%)', 'hexabuilder' ),
			'p_hide_desktop'  => __( 'Hide on desktop', 'hexabuilder' ),
			'p_hide_tablet'   => __( 'Hide on tablet', 'hexabuilder' ),
			'p_hide_mobile'   => __( 'Hide on mobile', 'hexabuilder' ),
			'p_css_class'     => __( 'CSS class', 'hexabuilder' ),
			'p_html_id'       => __( 'Anchor ID', 'hexabuilder' ),
			'p_tag'           => __( 'HTML tag', 'hexabuilder' ),
			'p_display'       => __( 'Display', 'hexabuilder' ),
			'p_direction'     => __( 'Direction', 'hexabuilder' ),
			'p_wrap'          => __( 'Wrap', 'hexabuilder' ),
			'p_justify'       => __( 'Justify', 'hexabuilder' ),
			'p_align'         => __( 'Align items', 'hexabuilder' ),
			'p_gap'           => __( 'Gap', 'hexabuilder' ),
			'p_columns'       => __( 'Columns', 'hexabuilder' ),
			'p_board_ratio'   => __( 'Shape of the board', 'hexabuilder' ),
			'p_board_width'   => __( 'Full width of the board (px)', 'hexabuilder' ),
			'board_width_hint' => __( 'At this width the elements have their own size. On a narrower or wider screen the whole board, with its texts, gets smaller or larger like a picture. For a phone you can set a smaller number and arrange the elements again. If the theme changes text sizes on phones, give the texts their own font size.', 'hexabuilder' ),
			'section_board'   => __( 'Place on the board', 'hexabuilder' ),
			'p_pos_x'         => __( 'From the left (%)', 'hexabuilder' ),
			'p_pos_y'         => __( 'From the top (%)', 'hexabuilder' ),
			'p_pos_w'         => __( 'Width (% of the board)', 'hexabuilder' ),
			'p_pos_turn'      => __( 'Rotation (degrees)', 'hexabuilder' ),
			'board_resize'    => __( 'Drag to change the width', 'hexabuilder' ),
			'p_max_width'     => __( 'Max width', 'hexabuilder' ),
			'p_padding'       => __( 'Padding', 'hexabuilder' ),
			'sides'           => __( 'Each side separately', 'hexabuilder' ),
			'sides_used'      => __( 'At least one side has its own value', 'hexabuilder' ),
			'side_top'        => _x( 'Top', 'side of an element', 'hexabuilder' ),
			'side_bottom'     => _x( 'Bottom', 'side of an element', 'hexabuilder' ),
			'side_left'       => _x( 'Left', 'side of an element', 'hexabuilder' ),
			'side_right'      => _x( 'Right', 'side of an element', 'hexabuilder' ),
			'p_min_height'    => __( 'Min height', 'hexabuilder' ),
			'p_bg_color'      => __( 'Background color', 'hexabuilder' ),
			'section_bg'      => __( 'Background', 'hexabuilder' ),
			'choose_video'    => __( 'Choose video', 'hexabuilder' ),
			'use_video'       => __( 'Use this video', 'hexabuilder' ),
			'choose_images'   => __( 'Choose images', 'hexabuilder' ),
			'use_images'      => __( 'Use these images', 'hexabuilder' ),
			'edit_gallery'    => __( 'Add or change images', 'hexabuilder' ),
			'p_bg_image'      => __( 'Background image', 'hexabuilder' ),
			'p_bg_size'       => __( 'Image size', 'hexabuilder' ),
			'p_bg_position'   => __( 'Image position', 'hexabuilder' ),
			'p_bg_repeat'     => __( 'Repeat image', 'hexabuilder' ),
			'p_bg_fixed'      => __( 'Fixed image (parallax)', 'hexabuilder' ),
			'p_bg_grad_from'  => __( 'Gradient: first colour', 'hexabuilder' ),
			'p_bg_grad_to'    => __( 'Gradient: second colour', 'hexabuilder' ),
			'p_bg_grad_angle' => __( 'Gradient angle (0-360)', 'hexabuilder' ),
			'p_overlay_color' => __( 'Overlay colour', 'hexabuilder' ),
			'p_overlay_opacity' => __( 'Overlay strength (%)', 'hexabuilder' ),
			'o_cover'         => __( 'Cover', 'hexabuilder' ),
			'o_contain'       => __( 'Fit inside', 'hexabuilder' ),
			'o_auto'          => __( 'Original size', 'hexabuilder' ),
			'o_center'        => __( 'Center', 'hexabuilder' ),
			'o_top'           => __( 'Top', 'hexabuilder' ),
			'o_bottom'        => __( 'Bottom', 'hexabuilder' ),
			'o_left'          => __( 'Left', 'hexabuilder' ),
			'o_right'         => __( 'Right', 'hexabuilder' ),
			'o_div'           => __( 'Plain block', 'hexabuilder' ),
			'o_section'       => __( 'Section', 'hexabuilder' ),
			'o_header'        => __( 'Header', 'hexabuilder' ),
			'o_footer'        => __( 'Footer', 'hexabuilder' ),
			'o_nav'           => __( 'Navigation', 'hexabuilder' ),
			'o_aside'         => __( 'Side panel', 'hexabuilder' ),
			'o_main'          => __( 'Main content', 'hexabuilder' ),
			'o_article'       => __( 'Article', 'hexabuilder' ),
			'o_flex'          => __( 'Flexible (row or column)', 'hexabuilder' ),
			'o_grid'          => __( 'Grid', 'hexabuilder' ),
			'o_honeycomb'     => __( 'Honeycomb (hexagons)', 'hexabuilder' ),
			'o_cards'         => __( 'Even cards (titles and buttons line up)', 'hexabuilder' ),
			'o_board'         => __( 'Free board (drag elements anywhere)', 'hexabuilder' ),
			'o_stairs'        => __( 'Stairs (each element lower and further)', 'hexabuilder' ),
			'o_newspaper'     => __( 'Newspaper (text in columns)', 'hexabuilder' ),
			'o_corkboard'     => __( 'Cork board (pinned notes)', 'hexabuilder' ),
			'layout_board'    => __( 'Drag the elements on the page to any place, also over each other. The one further down the list lies on top. Elements can have different places on a tablet and a phone.', 'hexabuilder' ),
			'layout_stairs'   => __( 'Every element starts lower and further to the right than the one before. The number of columns decides how wide the steps are.', 'hexabuilder' ),
			'layout_newspaper' => __( 'Headings and pictures at the beginning take the whole width. The texts after them flow from column to column.', 'hexabuilder' ),
			'layout_corkboard' => __( 'Every element is a coloured note with a pin and a picture gets a white frame. The colours can be changed in the elements.', 'hexabuilder' ),
			'layout_honeycomb' => __( 'Every element inside becomes a hexagon. What does not fit in it is cut off, so keep the texts short or choose fewer columns.', 'hexabuilder' ),
			'layout_cards'    => __( 'Every container inside is a card. The first elements of all cards share one row, the second ones the next row and so on.', 'hexabuilder' ),
			'node_none'       => __( 'Choose an element', 'hexabuilder' ),
			'node_gone'       => __( 'The chosen element is no longer on the page.', 'hexabuilder' ),
			'node_pick'       => __( 'Point to it on the page', 'hexabuilder' ),
			'node_picking'    => __( 'Click an element on the page (Esc cancels)', 'hexabuilder' ),
			'o_row'           => __( 'Side by side', 'hexabuilder' ),
			'o_column'        => __( 'One under another', 'hexabuilder' ),
			'o_row-reverse'   => __( 'Side by side, reversed', 'hexabuilder' ),
			'o_column-reverse' => __( 'One under another, reversed', 'hexabuilder' ),
			'o_start'         => __( 'At the start', 'hexabuilder' ),
			'o_end'           => __( 'At the end', 'hexabuilder' ),
			'o_between'       => __( 'Spread to the edges', 'hexabuilder' ),
			'o_around'        => __( 'Even space around', 'hexabuilder' ),
			'o_evenly'        => __( 'Equal gaps everywhere', 'hexabuilder' ),
			'o_stretch'       => __( 'Stretch', 'hexabuilder' ),
			'o_baseline'      => __( 'Along the text line', 'hexabuilder' ),
			'o_justify'       => __( 'Justified', 'hexabuilder' ),
			'o_normal'        => __( 'Regular', 'hexabuilder' ),
			'o_medium'        => __( 'Medium weight', 'hexabuilder' ),
			'o_semibold'      => __( 'Semi-bold', 'hexabuilder' ),
			'o_bold'          => __( 'Bold', 'hexabuilder' ),
			'o_solid'         => __( 'Solid line', 'hexabuilder' ),
			'o_dashed'        => __( 'Dashed', 'hexabuilder' ),
			'o_dotted'        => __( 'Dotted', 'hexabuilder' ),
			'o_none'          => __( 'None', 'hexabuilder' ),
			'o_both'          => __( 'At the top and bottom', 'hexabuilder' ),
			'o_all'           => __( 'On all sides', 'hexabuilder' ),
			'o_sm'            => __( 'Small shadow', 'hexabuilder' ),
			'o_md'            => __( 'Medium shadow', 'hexabuilder' ),
			'o_lg'            => __( 'Large shadow', 'hexabuilder' ),
			'bg_bad_image'    => __( 'Choose an image from the media library of this site.', 'hexabuilder' ),
			'p_text_color'    => __( 'Text color', 'hexabuilder' ),
			'p_grow'          => __( 'Grow', 'hexabuilder' ),
			'p_basis'         => __( 'Basis', 'hexabuilder' ),
			'invalid_value'   => __( 'Invalid value. Use e.g. 16px, 2rem, 50% or token:gap-m.', 'hexabuilder' ),
			'replace_warning' => __( 'This page already has content. Saving will replace it (a backup copy is kept).', 'hexabuilder' ),
			'confirm_leave'   => __( 'You have unsaved changes. Leave anyway?', 'hexabuilder' ),
			'server_preview'  => __( 'Server preview...', 'hexabuilder' ),
			'warnings'        => __( 'Some values were adjusted while saving:', 'hexabuilder' ),
			'edit_html_hint'  => __( 'Basic HTML is allowed.', 'hexabuilder' ),
			'lock_lost'       => __( 'Another user may have taken over editing.', 'hexabuilder' ),
			'dismiss'         => __( 'Dismiss', 'hexabuilder' ),
			'publish'         => __( 'Publish', 'hexabuilder' ),
			'save_draft'      => __( 'Save draft', 'hexabuilder' ),
			'preview'         => __( 'Preview', 'hexabuilder' ),
			'draft'           => __( 'Draft', 'hexabuilder' ),
			'add_title'       => __( 'Add title', 'hexabuilder' ),
			'page_title'      => __( 'Title', 'hexabuilder' ),
			'element_props'   => __( 'Element properties', 'hexabuilder' ),
			'container_props' => __( 'Container properties', 'hexabuilder' ),
			'rt_toolbar'      => __( 'Text formatting', 'hexabuilder' ),
			'rt_block'        => __( 'Paragraph style', 'hexabuilder' ),
			'rt_format'       => __( 'Format', 'hexabuilder' ),
			'rt_paragraph'    => __( 'Paragraph', 'hexabuilder' ),
			'rt_bold'         => __( 'Bold', 'hexabuilder' ),
			'rt_italic'       => __( 'Italic', 'hexabuilder' ),
			'rt_underline'    => __( 'Underline', 'hexabuilder' ),
			'rt_strike'       => __( 'Strikethrough', 'hexabuilder' ),
			'rt_ul'           => __( 'Bulleted list', 'hexabuilder' ),
			'rt_ol'           => __( 'Numbered list', 'hexabuilder' ),
			'rt_quote'        => __( 'Quote', 'hexabuilder' ),
			'rt_left'         => __( 'Align left', 'hexabuilder' ),
			'rt_center'       => __( 'Align center', 'hexabuilder' ),
			'rt_right'        => __( 'Align right', 'hexabuilder' ),
			'rt_clear'        => __( 'Clear formatting', 'hexabuilder' ),
			'rt_link'         => __( 'Link', 'hexabuilder' ),
			'rt_apply'        => __( 'Apply', 'hexabuilder' ),
			'rt_html'         => __( 'HTML view', 'hexabuilder' ),
		);
	}
}
