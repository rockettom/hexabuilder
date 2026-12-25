<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Free\Html;
use HexaBuilder\Widgets\Registry;

/**
 * Front-end output: styles and runtime rendering of dynamic widgets.
 */
final class Frontend {

	private static bool $autop_removed = false;

	/** >0 while dynamic widgets are being rendered (they may run the_content again, e.g. for excerpts). */
	private static int $depth = 0;

	/** Whether view_html() works for the_content, which still has filters to run. */
	private static bool $in_content = false;

	/** @var array<string,string> Code of HTML widgets taken out while the_content filters run. */
	private static array $code = array();

	/** Whether the code goes back into the finished page instead of the content (block themes). */
	private static bool $code_at_end = false;

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ), 20 );
		add_filter( 'the_content', array( self::class, 'content_early' ), 1 );
		add_filter( 'the_content', array( self::class, 'content_late' ), 9999 );
		add_filter( 'template_include', array( self::class, 'watch_block_template' ), 9999 );
	}

	public static function enqueue(): void {
		if ( ! is_singular() ) {
			return;
		}
		$post_id = (int) get_queried_object_id();
		if ( $post_id > 0 && Storage::is_enabled( $post_id ) ) {
			self::enqueue_for( $post_id );
		}
		/**
		 * After the builder assets of the viewed page (extensions can enqueue other builder posts,
		 * e.g. a template used for this page).
		 *
		 * @param int $post_id Viewed post ID.
		 */
		do_action( 'hexa_enqueue', $post_id );
	}

	/** Stylesheet and widget scripts of one builder post (the viewed page, a template, ...). */
	public static function enqueue_for( int $post_id ): void {
		static $done = array();
		if ( $post_id <= 0 || isset( $done[ $post_id ] ) || ! Storage::is_enabled( $post_id ) ) {
			return;
		}
		$done[ $post_id ] = true;

		// One stylesheet per page (base, tokens, widgets used, layout), recompiled here if outdated or missing.
		Css_Writer::ensure_post( $post_id );
		$mode = (string) get_post_meta( $post_id, Css_Writer::META_MODE, true );
		if ( 'file' === $mode ) {
			wp_enqueue_style( 'hxb-post-' . $post_id, Css_Writer::post_url( $post_id ), array(), (string) get_post_meta( $post_id, Css_Writer::META_HASH, true ) );
		} elseif ( 'inline' === $mode ) {
			wp_register_style( 'hexa-post-inline', false, array(), HEXA_VERSION );
			wp_enqueue_style( 'hexa-post-inline' );
			wp_add_inline_style( 'hexa-post-inline', (string) get_post_meta( $post_id, Css_Writer::META_INLINE, true ) );
		}

		// Scripts only for the widgets that need them.
		foreach ( Storage::used_widgets( $post_id ) as $widget_id ) {
			$widget = Registry::get( (string) $widget_id );
			$assets = $widget ? $widget->assets() : array();
			$src    = ( $widget && ! empty( $assets['js'] ) && str_ends_with( (string) $assets['js'], '.js' ) ) ? $widget->asset_url( (string) $assets['js'] ) : '';
			if ( '' !== $src ) {
				wp_enqueue_script(
					'hxb-w-' . sanitize_key( str_replace( '/', '-', (string) $widget_id ) ),
					$src,
					array(),
					$widget->asset_version(),
					array( 'in_footer' => true, 'strategy' => 'defer' )
				);
			}
		}
		/**
		 * After a builder post's own assets (extensions add theirs, e.g. animation script).
		 *
		 * @param int $post_id Builder post ID.
		 */
		do_action( 'hexa_enqueue_post', $post_id );
	}

	/**
	 * Saved builder HTML -> HTML for this page view: extension markers (e.g. display conditions),
	 * dynamic widgets and the table of contents. Also used for templates (PRO).
	 *
	 * @param string $html    Saved HTML of a builder post.
	 * @param int    $post_id The builder post the HTML belongs to.
	 */
	public static function view_html( string $html, int $post_id ): string {
		if ( false === strpos( $html, '<!--hxb:' ) ) {
			return $html;
		}
		$tree = Storage::load( $post_id );
		if ( ! $tree ) {
			return self::drop_conditional( $html );
		}
		++self::$depth;
		try {
			$html = Renderer::fill_dynamic( $html, $tree );
			if ( has_filter( 'hexa_view_html' ) ) {
				$out  = apply_filters( 'hexa_view_html', $html, $tree, $post_id );
				$html = is_string( $out ) ? $out : $html;
			}
			// Elements with display conditions, when nothing here can check them (PRO is off): keep them hidden.
			$html = self::drop_conditional( $html );
			if ( false !== strpos( $html, '<!--hxb:toc' ) ) {
				$html = \HexaBuilder\Widgets\Free\Toc::process( $html );
			}
		} finally {
			--self::$depth;
		}
		return self::$in_content ? $html : str_replace( array( Html::START, Html::END ), '', $html );
	}

	/**
	 * A block theme runs wptexturize() once more on the whole page, after the_content. On a page with an
	 * HTML widget its code is put back only when the page is printed.
	 *
	 * @param string $template Template file.
	 * @return string
	 */
	public static function watch_block_template( $template ) {
		if ( ABSPATH . WPINC . '/template-canvas.php' === $template && is_singular() ) {
			$post_id = (int) get_queried_object_id();
			if ( Storage::is_enabled( $post_id ) && in_array( 'hxb/html', Storage::used_widgets( $post_id ), true ) ) {
				self::$code_at_end = true;
				ob_start( static fn( string $page ): string => strtr( $page, self::$code ) );
			}
		}
		return $template;
	}

	/**
	 * Take the code of HTML widgets out of the content: filters such as wptexturize() would change quotes and
	 * "&" in scripts. content_late() puts it back.
	 */
	private static function take_code( string $html ): string {
		if ( ! str_contains( $html, Html::START ) ) {
			return $html;
		}
		$out = preg_replace_callback(
			'#' . preg_quote( Html::START, '#' ) . '(.*?)' . preg_quote( Html::END, '#' ) . '#s',
			static function ( array $m ): string {
				$key                = '<!--hxb:code ' . count( self::$code ) . '-->';
				self::$code[ $key ] = $m[1];
				return $key;
			},
			$html
		);
		return is_string( $out ) ? $out : $html;
	}

	/**
	 * Remove elements that still stand between display condition markers.
	 *
	 * @param string $html Page HTML.
	 */
	public static function drop_conditional( string $html ): string {
		if ( false === strpos( $html, '<!--hxb:if:' ) ) {
			return $html;
		}
		$out = preg_replace( '/<!--hxb:if:([a-z0-9_]{1,24})-->.*?<!--\/hxb:if:\1-->/s', '', $html );
		return is_string( $out ) ? $out : '';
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

		if ( 0 === self::$depth ) {
			self::$in_content = true;
			try {
				$content = self::view_html( $content, $post_id );
			} finally {
				self::$in_content = false;
			}
		}
		return self::take_code( $content );
	}

	/**
	 * @param string $content Post content.
	 */
	public static function content_late( $content ) {
		if ( self::$autop_removed && 0 === self::$depth ) {
			add_filter( 'the_content', 'wpautop' );
			self::$autop_removed = false;
		}
		return self::$code && ! self::$code_at_end ? strtr( (string) $content, self::$code ) : $content;
	}
}
