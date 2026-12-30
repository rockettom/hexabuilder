<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use HexaBuilder\Core\Settings;
use HexaBuilder\Widgets\Registry;

/**
 * Persists the layout tree (post meta), the baked HTML (post_content) and CSS.
 */
final class Storage {

	public const META_DATA    = '_hexa_data';
	public const META_ENABLED = '_hexa_enabled';
	public const META_USED    = '_hexa_used';
	public const META_CANVAS  = '_hexa_canvas';
	public const META_TEMPLATE = '_hexa_template';

	/** Page templates: theme default, full width inside the theme (header + footer kept), canvas (bare). */
	public const TEMPLATES = array( 'default', 'wide', 'canvas' );
	public const META_BACKUP  = '_hexa_backup_content';

	/**
	 * Widgets a builder post uses (for its stylesheet and scripts); extensions can add more
	 * (e.g. the content of global elements).
	 *
	 * @return string[]
	 */
	public static function used_widgets( int $post_id ): array {
		$used = get_post_meta( $post_id, self::META_USED, true );
		$used = is_array( $used ) ? $used : array();
		$used = (array) apply_filters( 'hexa_used_widgets', $used, $post_id );
		$used = array_filter( array_map( 'strval', $used ) );
		// Widgets whose stylesheet and script another widget shares (e.g. the lightbox of the Gallery).
		foreach ( $used as $id ) {
			$widget = Registry::get( $id );
			$used   = array_merge( $used, $widget ? array_map( 'strval', (array) ( $widget->assets()['uses'] ?? array() ) ) : array() );
		}
		return array_values( array_unique( $used ) );
	}

	public static function is_enabled( int $post_id ): bool {
		return (bool) get_post_meta( $post_id, self::META_ENABLED, true );
	}

	public static function is_canvas( int $post_id ): bool {
		return 'canvas' === self::template( $post_id );
	}

	/** @return string One of self::TEMPLATES. */
	public static function template( int $post_id ): string {
		$value = (string) get_post_meta( $post_id, self::META_TEMPLATE, true );
		if ( in_array( $value, self::TEMPLATES, true ) ) {
			return $value;
		}
		return get_post_meta( $post_id, self::META_CANVAS, true ) ? 'canvas' : 'default';
	}

	/**
	 * @param mixed $value Template name, legacy bool, or null.
	 */
	public static function normalize_template( $value ): ?string {
		if ( null === $value ) {
			return null;
		}
		if ( is_bool( $value ) ) {
			return $value ? 'canvas' : 'default';
		}
		return in_array( $value, self::TEMPLATES, true ) ? (string) $value : null;
	}

	/** @return array<string,mixed>|null */
	public static function load( int $post_id ): ?array {
		$raw = get_post_meta( $post_id, self::META_DATA, true );
		if ( ! is_string( $raw ) || '' === $raw ) {
			return null;
		}
		return Tree::parse( $raw );
	}

	/**
	 * Validate, sanitize and save a tree; bake HTML and CSS.
	 *
	 * @param int                      $post_id Post id.
	 * @param array<string,mixed>|string $raw     Untrusted tree (array or JSON).
	 * @param string|bool|null           $template Page template (default|wide|canvas; legacy bool = canvas flag; null = keep).
	 * @return array{tree:array<string,mixed>,html:string,css:string,css_mode:string,warnings:array<int,string>}|WP_Error
	 */
	public static function save( int $post_id, $raw, $template = null ) {
		if ( ! get_post( $post_id ) ) {
			return new WP_Error( 'hexa_no_post', __( 'The selected post does not exist.', 'hexabuilder' ) );
		}
		if ( is_string( $raw ) ) {
			$decoded = Tree::parse( $raw );
			if ( null === $decoded ) {
				return new WP_Error( 'hexa_bad_json', __( 'Invalid JSON.', 'hexabuilder' ) );
			}
			$raw = $decoded;
		}

		$warnings = array();
		$tree     = self::in_content_locale(
			$post_id,
			static function () use ( $raw, $post_id, &$warnings ): array {
				return Tree::sanitize( $raw, $warnings, self::load( $post_id ) );
			}
		);
		$html     = self::render_content( $post_id, $tree );
		$settings = Settings::all();
		$css      = Css_Compiler::compile( $tree, (array) $settings['breakpoints'] );

		// First time the builder takes over a post that already has content:
		// keep a copy of the original so nothing is lost.
		if ( ! self::is_enabled( $post_id ) ) {
			$existing = (string) get_post_field( 'post_content', $post_id );
			if ( '' !== trim( $existing ) && '' === (string) get_post_meta( $post_id, self::META_BACKUP, true ) ) {
				update_post_meta( $post_id, self::META_BACKUP, wp_slash( $existing ) );
			}
		}

		update_post_meta( $post_id, self::META_DATA, wp_slash( wp_json_encode( $tree ) ) );
		update_post_meta( $post_id, self::META_USED, Tree::used_widgets( $tree ) );
		update_post_meta( $post_id, self::META_ENABLED, 1 );
		$template = self::normalize_template( $template );
		if ( null !== $template ) {
			update_post_meta( $post_id, self::META_TEMPLATE, $template );
			update_post_meta( $post_id, self::META_CANVAS, 'canvas' === $template ? 1 : 0 );
		}

		$css_mode = Css_Writer::write_post( $post_id, $css );
		update_post_meta( $post_id, Css_Writer::META_STAMP, Css_Writer::post_stamp( $post_id ) );
		self::write_content( $post_id, $html );

		return array(
			'tree'     => $tree,
			'html'     => $html,
			'css'      => $css,
			'css_mode' => $css_mode,
			'warnings' => $warnings,
		);
	}

	/**
	 * The HTML kept in post_content, with the texts of the widgets (button labels, messages) in the
	 * language of the site. The person who saves may use the admin in another language.
	 *
	 * @param array<string,mixed> $tree Sanitized tree.
	 */
	private static function render_content( int $post_id, array $tree ): string {
		return self::in_content_locale( $post_id, static fn(): string => Renderer::render( $tree, false ) );
	}

	/**
	 * Run a callback in the language of a page. For everything that ends up in the page (default texts
	 * of widgets, ready-made layouts), because the person who works in the admin may use another language.
	 *
	 * @template T
	 * @param int          $post_id  Post ID, 0 for the language of the site.
	 * @param callable():T $callback What to run.
	 * @return T
	 */
	public static function in_content_locale( int $post_id, callable $callback ) {
		$switched = switch_to_locale( self::content_locale( $post_id ) );
		try {
			return $callback();
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
		}
	}

	/** Language of one post: its Polylang or WPML language, else the language of the site. */
	private static function content_locale( int $post_id ): string {
		$locale = $post_id && function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id, 'locale' ) : '';
		if ( '' === $locale && $post_id && defined( 'ICL_SITEPRESS_VERSION' ) ) {
			$wpml   = apply_filters( 'wpml_post_language_details', null, $post_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own filter.
			$locale = is_array( $wpml ) ? (string) ( $wpml['locale'] ?? '' ) : '';
		}
		/**
		 * Filter the language a page's saved HTML is generated in.
		 *
		 * @param string $locale  Locale, e.g. en_US.
		 * @param int    $post_id Post ID.
		 */
		return (string) apply_filters( 'hexa_content_locale', '' !== $locale ? $locale : get_locale(), $post_id );
	}

	/**
	 * `wp_insert_post_data` filter. For builder posts the content is generated from the layout, so a
	 * save from the classic editor (often a stale copy from another tab), Quick Edit or another plugin
	 * must not replace it: put the freshly rendered layout back. Runs after kses, like write_content().
	 *
	 * @param array<string,mixed> $data    Slashed post data about to be written.
	 * @param array<string,mixed> $postarr Raw post array.
	 * @return array<string,mixed>
	 */
	public static function keep_builder_content( $data, $postarr ) {
		$post_id = (int) ( $postarr['ID'] ?? 0 );
		if ( $post_id <= 0 || ! is_array( $data ) || 'revision' === ( $data['post_type'] ?? '' ) || ! self::is_enabled( $post_id ) ) {
			return $data;
		}
		$tree = self::load( $post_id );
		if ( null === $tree ) {
			return $data;
		}
		$data['post_content'] = wp_slash( self::render_content( $post_id, $tree ) );
		return $data;
	}

	/**
	 * Turn the builder off for a post. The baked HTML stays in post_content.
	 */
	public static function disable( int $post_id ): void {
		delete_post_meta( $post_id, self::META_ENABLED );
	}

	/**
	 * Re-compile CSS for every builder post and rewrite global tokens.
	 *
	 * @param int $budget Seconds the eager pass may take.
	 * @return int Number of posts processed eagerly.
	 */
	public static function rebuild_css( int $budget = 10 ): int {
		$settings = Settings::all();
		Css_Writer::write_global( Css_Compiler::global_css( $settings ) );
		Css_Writer::invalidate_all();

		$ids = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::META_ENABLED, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'no_found_rows'  => true,
			)
		);
		// Eager pass limited by a time budget; whatever is left is recompiled lazily when the page is viewed.
		$deadline = microtime( true ) + max( 1, $budget );
		$count    = 0;
		foreach ( $ids as $id ) {
			if ( microtime( true ) > $deadline ) {
				break;
			}
			Css_Writer::ensure_post( (int) $id );
			++$count;
		}
		return $count;
	}

	/**
	 * Write post_content directly. The HTML is generated and escaped by the
	 * renderer, so it must not be altered by kses (which would also differ by role).
	 */
	private static function write_content( int $post_id, string $html ): void {
		global $wpdb;
		$now = current_time( 'mysql' );
		$gmt = current_time( 'mysql', true );
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- intentional: bypasses kses; cache cleared below.
			$wpdb->posts,
			array(
				'post_content'      => $html,
				'post_modified'     => $now,
				'post_modified_gmt' => $gmt,
			),
			array( 'ID' => $post_id )
		);
		clean_post_cache( $post_id );

		// The direct write above bypasses wp_update_post(), so create the revision ourselves.
		// The layout tree and template are copied into it (see Revisions) so a restore brings the layout back.
		if ( function_exists( 'wp_save_post_revision' ) ) {
			wp_save_post_revision( $post_id );
		}

		self::purge_page_cache( $post_id );
	}

	/**
	 * The direct write above skips the normal save hooks, so page-cache plugins would keep serving the old page.
	 * Ask the common ones to purge this post, and tell everybody else through a dedicated action.
	 */
	private static function purge_page_cache( int $post_id ): void {
		$url = get_permalink( $post_id );

		if ( function_exists( 'rocket_clean_post' ) ) {
			rocket_clean_post( $post_id );
		}
		if ( function_exists( 'w3tc_flush_post' ) ) {
			w3tc_flush_post( $post_id );
		}
		if ( function_exists( 'wp_cache_post_change' ) ) {
			wp_cache_post_change( $post_id );
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) && $url ) {
			sg_cachepress_purge_cache( $url );
		}
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- third-party cache plugin hooks.
		do_action( 'litespeed_purge_post', $post_id );
		do_action( 'wpfc_clear_post_cache_by_id', $post_id );
		do_action( 'breeze_clear_all_cache' );
		do_action( 'cache_enabler_clear_page_cache_by_post_id', $post_id );
		// phpcs:enable

		/**
		 * Fires after the builder wrote a post's HTML directly, for custom cache layers.
		 *
		 * @param int $post_id Post ID.
		 */
		do_action( 'hexa_post_saved', $post_id );
	}
}
