<?php
namespace HexaBuilder\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Reads what the active theme offers (palette, content width, stylesheets) so the builder
 * can reuse it instead of imposing its own look. Works with block and classic themes.
 */
final class Theme_Bridge {

	private const CSS_TRANSIENT = 'hexa_theme_css_2';
	private const MAX_COLORS    = 12;

	public static function init(): void {
		add_action( 'after_switch_theme', array( self::class, 'on_theme_change' ) );
		add_action( 'customize_save_after', array( self::class, 'on_theme_change' ) );
	}

	/** Theme or customizer changed: tokens and the discovered stylesheets are stale. */
	public static function on_theme_change(): void {
		delete_transient( self::CSS_TRANSIENT );
		Settings::reset_cache();
		// Theme colours are CSS variables in global.css: no need to touch post CSS.
		\HexaBuilder\Builder\Css_Writer::write_global( \HexaBuilder\Builder\Css_Compiler::global_css( Settings::all() ) );
	}

	public static function is_block_theme(): bool {
		return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
	}

	/** @return array{name:string,type:string,child:bool} */
	public static function info(): array {
		$theme = wp_get_theme();
		return array(
			'name'  => (string) $theme->get( 'Name' ),
			'type'  => self::is_block_theme() ? 'block' : 'classic',
			'child' => (bool) $theme->parent(),
		);
	}

	/**
	 * Theme colour palette as slug => array( name, color ). Only hex colours are usable as tokens.
	 *
	 * @return array<string,array{name:string,color:string}>
	 */
	public static function palette(): array {
		$raw = array();
		if ( function_exists( 'wp_get_global_settings' ) ) {
			$global = wp_get_global_settings( array( 'color', 'palette' ) );
			if ( is_array( $global ) ) {
				$raw = isset( $global['theme'] ) && is_array( $global['theme'] ) ? $global['theme'] : array();
			}
		}
		if ( ! $raw ) {
			$support = get_theme_support( 'editor-color-palette' );
			$raw     = ( is_array( $support ) && isset( $support[0] ) && is_array( $support[0] ) ) ? $support[0] : array();
		}
		return self::normalize_palette( $raw );
	}

	/**
	 * @param array<int,mixed> $raw Palette entries (slug, name, color).
	 * @return array<string,array{name:string,color:string}>
	 */
	public static function normalize_palette( array $raw ): array {
		$out = array();
		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) || empty( $item['color'] ) ) {
				continue;
			}
			$color = trim( (string) $item['color'] );
			if ( 1 !== preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color ) ) {
				continue;
			}
			$slug = self::token_slug( (string) ( $item['slug'] ?? $item['name'] ?? '' ) );
			if ( '' === $slug || isset( $out[ $slug ] ) ) {
				continue;
			}
			$out[ $slug ] = array(
				'name'  => (string) ( $item['name'] ?? $slug ),
				'color' => $color,
			);
			if ( count( $out ) >= self::MAX_COLORS ) {
				break;
			}
		}
		return $out;
	}

	/** Slug usable inside a token name (a-z, 0-9, hyphen; max 26 chars so "theme-" fits in 32). */
	public static function token_slug( string $slug ): string {
		$slug = strtolower( $slug );
		$slug = (string) preg_replace( '/[^a-z0-9]+/', '-', $slug );
		return substr( trim( $slug, '-' ), 0, 26 );
	}

	/**
	 * Palette as design tokens (theme-<slug> => hex).
	 *
	 * @return array<string,string>
	 */
	public static function tokens(): array {
		$out = array();
		foreach ( self::palette() as $slug => $item ) {
			$out[ 'theme-' . trim( $slug, '-' ) ] = $item['color'];
		}
		return $out;
	}

	/**
	 * Width for builder sections as a CSS length, or '' if unknown. Block themes: the "wide" size
	 * (falls back to the content size). Classic themes expose no reliable value ($content_width is
	 * the narrow embed width), so the plugin default applies there.
	 */
	public static function content_width(): string {
		if ( ! function_exists( 'wp_get_global_settings' ) || ! self::is_block_theme() ) {
			return '';
		}
		foreach ( array( 'wideSize', 'contentSize' ) as $key ) {
			$size = wp_get_global_settings( array( 'layout', $key ) );
			if ( is_string( $size ) && '' !== self::clean_width( $size ) ) {
				return self::clean_width( $size );
			}
		}
		return '';
	}

	/** Accepts only simple px/rem/em/% lengths (calc/clamp from themes are ignored). */
	public static function clean_width( string $width ): string {
		$width = trim( $width );
		return 1 === preg_match( '/^\d{2,4}(\.\d+)?(px|rem|em|%)$/', $width ) ? $width : '';
	}

	/**
	 * Stylesheets that make the editor preview look like the theme: <link> URLs and inline CSS.
	 * Discovered by reading the home page once (cached for a day), with a style.css fallback.
	 *
	 * @return array{links:array<int,string>,inline:string}
	 */
	public static function preview_css(): array {
		$cached = get_transient( self::CSS_TRANSIENT );
		if ( is_array( $cached ) && isset( $cached['links'], $cached['inline'] ) ) {
			return $cached;
		}
		$result = self::discover_css();
		if ( ! $result['links'] ) {
			$result['links'][] = get_stylesheet_uri();
		}
		set_transient( self::CSS_TRANSIENT, $result, DAY_IN_SECONDS );
		return $result;
	}

	/** @return array{links:array<int,string>,inline:string} */
	private static function discover_css(): array {
		$links  = array();
		$inline = '';

		$response = wp_remote_get( home_url( '/' ), array( 'timeout' => 4, 'redirection' => 2, 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core WordPress hook.
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return array( 'links' => $links, 'inline' => $inline );
		}
		$html      = (string) wp_remote_retrieve_body( $response );
		$theme_dir = trailingslashit( get_theme_root_uri() );
		$fonts     = array( 'fonts.googleapis.com', 'fonts.bunny.net', 'use.typekit.net' );

		if ( preg_match_all( '/<link\b[^>]*rel=["\']stylesheet["\'][^>]*>/i', $html, $tags ) ) {
			foreach ( $tags[0] as $tag ) {
				if ( ! preg_match( '/href=["\']([^"\']+)["\']/i', $tag, $m ) ) {
					continue;
				}
				$href = html_entity_decode( $m[1] );
				$host = (string) wp_parse_url( $href, PHP_URL_HOST );
				if ( str_starts_with( $href, $theme_dir ) || in_array( $host, $fonts, true ) ) {
					$links[] = esc_url_raw( $href );
				}
			}
		}
		// Block-theme global styles and the theme's own inline variables.
		if ( preg_match_all( '/<style id=["\'](global-styles-inline-css|classic-theme-styles-inline-css)["\'][^>]*>(.*?)<\/style>/is', $html, $styles ) ) {
			foreach ( $styles[2] as $css ) {
				// Not wp_strip_all_tags(): it takes "width <= 480px" for the start of a tag and cuts everything up to the next ">".
				$inline .= str_ireplace( '</style', '', $css ) . "\n";
			}
		}
		return array(
			'links'  => array_values( array_unique( $links ) ),
			'inline' => $inline,
		);
	}
}
