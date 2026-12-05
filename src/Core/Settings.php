<?php
namespace HexaBuilder\Core;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Builder\Css_Compiler;

/**
 * Plugin settings (single option, validated on save).
 */
final class Settings {

	public const OPTION = 'hexa_settings';

	/** @var array<string,mixed>|null */
	private static ?array $cache = null;

	/** @return array<string,mixed> */
	public static function defaults(): array {
		return array(
			'post_types'      => array( 'page' ),
			'breakpoints'     => array(
				'tablet' => 1024,
				'mobile' => 768,
			),
			'container_width' => 'theme',
			'tokens'          => array(
				'color-primary'   => '#2563eb',
				'color-secondary' => '#0f172a',
				'color-text'      => '#1f2937',
				'color-bg'        => '#ffffff',
				'gap-s'           => '8px',
				'gap-m'           => '16px',
				'gap-l'           => '32px',
			),
			'theme_integration' => true,
			'disabled_widgets' => array(),
			'delete_data'     => false,
		);
	}

	/**
	 * Settings as stored (no theme values merged in) - used by the settings screen.
	 *
	 * @return array<string,mixed>
	 */
	public static function stored(): array {
		$stored   = get_option( self::OPTION, array() );
		$stored   = is_array( $stored ) ? $stored : array();
		$defaults = self::defaults();
		$merged   = array_replace_recursive( $defaults, $stored );
		$merged['post_types'] = isset( $stored['post_types'] ) && is_array( $stored['post_types'] ) ? array_values( $stored['post_types'] ) : $defaults['post_types'];
		return $merged;
	}

	/**
	 * Effective settings: with theme integration on, the theme palette is added as "theme-*"
	 * tokens and container_width "theme" resolves to the theme's content width.
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$merged = self::stored();
			if ( ! empty( $merged['theme_integration'] ) && class_exists( Theme_Bridge::class ) && function_exists( 'wp_get_theme' ) ) {
				$merged['tokens'] = array_merge( (array) $merged['tokens'], Theme_Bridge::tokens() );
			}
			if ( 'theme' === $merged['container_width'] ) {
				$width = ( ! empty( $merged['theme_integration'] ) && function_exists( 'wp_get_theme' ) ) ? Theme_Bridge::content_width() : '';
				$merged['container_width'] = '' !== $width ? $width : '1140px';
			}
			self::$cache = $merged;
		}
		return self::$cache;
	}

	/** @return mixed */
	public static function get( string $key ) {
		$all = self::all();
		return $all[ $key ] ?? null;
	}

	public static function reset_cache(): void {
		self::$cache = null;
	}

	/**
	 * Sanitize callback for register_setting().
	 *
	 * @param mixed $input Raw input.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ): array {
		$defaults = self::defaults();
		$input    = is_array( $input ) ? $input : array();
		$out      = $defaults;

		$types = array();
		foreach ( (array) ( $input['post_types'] ?? array() ) as $type ) {
			$type = sanitize_key( (string) $type );
			if ( '' !== $type && post_type_exists( $type ) ) {
				$types[] = $type;
			}
		}
		$out['post_types'] = $types ? array_values( array_unique( $types ) ) : $defaults['post_types'];

		foreach ( array( 'tablet', 'mobile' ) as $bp ) {
			$val                      = isset( $input['breakpoints'][ $bp ] ) ? (int) $input['breakpoints'][ $bp ] : $defaults['breakpoints'][ $bp ];
			$out['breakpoints'][ $bp ] = max( 320, min( 2560, $val ) );
		}
		if ( $out['breakpoints']['mobile'] >= $out['breakpoints']['tablet'] ) {
			$out['breakpoints'] = $defaults['breakpoints'];
		}

		$width = isset( $input['container_width'] ) ? trim( (string) $input['container_width'] ) : '';
		$out['container_width'] = ( 'theme' === $width || Css_Compiler::is_length( $width ) ) ? $width : $defaults['container_width'];

		foreach ( $defaults['tokens'] as $name => $default ) {
			$value = isset( $input['tokens'][ $name ] ) ? trim( (string) $input['tokens'][ $name ] ) : $default;
			$ok    = str_starts_with( $name, 'color-' ) ? Css_Compiler::is_color( $value ) : Css_Compiler::is_length( $value );
			$out['tokens'][ $name ] = $ok ? $value : $default;
		}

		$out['theme_integration'] = ! empty( $input['theme_integration'] );
		// The Widgets screen owns this key; other forms do not post it, so keep what is stored.
		$disabled = array_key_exists( 'disabled_widgets', $input ) ? $input['disabled_widgets'] : ( self::stored()['disabled_widgets'] ?? array() );
		$out['disabled_widgets'] = self::sanitize_disabled( $disabled );
		$out['delete_data'] = ! empty( $input['delete_data'] );

		return $out;
	}

	/**
	 * Keep only IDs of currently registered widgets. Widgets from an inactive
	 * add-on are preserved as they were stored so re-activation restores them.
	 *
	 * @param mixed $value Raw list.
	 * @return string[]
	 */
	private static function sanitize_disabled( $value ): array {
		$ids = array();
		foreach ( (array) $value as $id ) {
			$id = self::clean_widget_id( $id );
			if ( '' !== $id ) {
				$ids[ $id ] = $id;
			}
		}
		return array_values( $ids );
	}

	/** Widget IDs look like "hxb/image": lowercase letters, digits, "_", "-" and "/" only. */
	public static function clean_widget_id( $id ): string {
		return preg_replace( '#[^a-z0-9_/-]#', '', strtolower( (string) $id ) );
	}
}
