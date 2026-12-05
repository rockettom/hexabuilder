<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Registry;

/**
 * Front-end output: styles and runtime rendering of dynamic widgets.
 */
final class Frontend {

	private static bool $autop_removed = false;

	/** >0 while dynamic widgets are being rendered (they may run the_content again, e.g. for excerpts). */
	private static int $depth = 0;

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 20 );
		add_filter( 'the_content', array( self::class, 'content_early' ), 1 );
		add_filter( 'the_content', array( self::class, 'content_late' ), 9999 );
	}

	public static function enqueue(): void {
		if ( ! is_singular() ) {
			return;
		}
		$post_id = (int) get_queried_object_id();
		if ( $post_id <= 0 || ! Storage::is_enabled( $post_id ) ) {
			return;
		}

		wp_enqueue_style( 'hexa-core', HEXA_URL . 'assets/frontend/core.css', array(), HEXA_VERSION );

		// Global design tokens.
		if ( 'inline' === get_option( Css_Writer::OPT_GLOBAL_MODE, 'file' ) ) {
			wp_register_style( 'hexa-inline', false, array( 'hexa-core' ), HEXA_VERSION );
			wp_enqueue_style( 'hexa-inline' );
			wp_add_inline_style( 'hexa-inline', (string) get_option( Css_Writer::OPT_GLOBAL_INLINE, '' ) );
		} else {
			wp_enqueue_style(
				'hxb-global',
				Css_Writer::url() . '/global.css',
				array( 'hexa-core' ),
				(string) get_option( Css_Writer::OPT_GLOBAL_HASH, HEXA_VERSION )
			);
		}

		// Per-widget CSS, only for widgets used on this page.
		$used = get_post_meta( $post_id, Storage::META_USED, true );
		foreach ( is_array( $used ) ? $used : array() as $widget_id ) {
			$widget = Registry::get( (string) $widget_id );
			$assets = $widget ? $widget->assets() : array();
			if ( ! empty( $assets['css'] ) && 1 === preg_match( '/^[A-Za-z0-9_.-]+\.css$/', $assets['css'] ) ) {
				wp_enqueue_style(
					'hxb-w-' . sanitize_key( str_replace( '/', '-', (string) $widget_id ) ),
					HEXA_URL . 'assets/widgets/' . $assets['css'],
					array( 'hexa-core' ),
					HEXA_VERSION
				);
			}
			if ( ! empty( $assets['js'] ) && 1 === preg_match( '/^[A-Za-z0-9_.-]+\.js$/', $assets['js'] ) ) {
				wp_enqueue_script(
					'hxb-w-' . sanitize_key( str_replace( '/', '-', (string) $widget_id ) ),
					HEXA_URL . 'assets/widgets/' . $assets['js'],
					array(),
					HEXA_VERSION,
					array( 'in_footer' => true, 'strategy' => 'defer' )
				);
			}
		}

		// Per-post CSS (recompiled here if outdated or missing, e.g. a duplicated page).
		Css_Writer::ensure_post( $post_id );
		$mode = (string) get_post_meta( $post_id, Css_Writer::META_MODE, true );
		if ( 'file' === $mode ) {
			wp_enqueue_style(
				'hxb-post-' . $post_id,
				Css_Writer::post_url( $post_id ),
				array( 'hexa-core' ),
				(string) get_post_meta( $post_id, Css_Writer::META_HASH, true )
			);
		} elseif ( 'inline' === $mode ) {
			wp_register_style( 'hexa-post-inline', false, array( 'hexa-core' ), HEXA_VERSION );
			wp_enqueue_style( 'hexa-post-inline' );
			wp_add_inline_style( 'hexa-post-inline', (string) get_post_meta( $post_id, Css_Writer::META_INLINE, true ) );
		}
	}

	/**
	 * Runs first: fills dynamic widgets and disables wpautop for builder posts
	 * (the builder produces final HTML).
	 *
	 * @param string $content Post content.
	 */
	public static function content_early( $content ): string {
		$content = (string) $content;
		$post_id = (int) get_the_ID();
		if ( $post_id <= 0 || ! Storage::is_enabled( $post_id ) ) {
			return $content;
		}

		if ( false !== has_filter( 'the_content', 'wpautop' ) ) {
			remove_filter( 'the_content', 'wpautop' );
			self::$autop_removed = true;
		}

		if ( false !== strpos( $content, '<!--hxb:dyn' ) && 0 === self::$depth ) {
			$tree = Storage::load( $post_id );
			if ( $tree ) {
				++self::$depth;
				try {
					$content = Renderer::fill_dynamic( $content, $tree );
				} finally {
					--self::$depth;
				}
			}
		}
		return $content;
	}

	/**
	 * @param string $content Post content.
	 */
	public static function content_late( $content ) {
		if ( self::$autop_removed && 0 === self::$depth ) {
			add_filter( 'the_content', 'wpautop' );
			self::$autop_removed = false;
		}
		return $content;
	}
}
