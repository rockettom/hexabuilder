<?php
namespace HexaBuilder\Widgets;

defined( 'ABSPATH' ) || exit;

/** Built-in 24x24 stroke icons (original simple paths) shared by widgets. */
final class Icons {

	private const PATHS = array(
		'check'  => 'M5 12.5l4.5 4.5L19 7.5',
		'star'   => 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.9L12 16.9 6.8 19.7l1-5.9L3.5 9.7l5.9-.8z',
		'heart'  => 'M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.4 4.3 4.3 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10z',
		'bolt'   => 'M13 3L5 13.5h6L10 21l8-10.5h-6z',
		'shield' => 'M12 3l7 3v5.5c0 4.4-3 7.6-7 9.5-4-1.9-7-5.1-7-9.5V6z',
		'clock'  => 'M12 7v5l3.5 2M12 3.5a8.5 8.5 0 1 0 0 17 8.5 8.5 0 0 0 0-17z',
		'mail'   => 'M4 6.5h16v11H4zM4 7l8 6 8-6',
		'phone'  => 'M6 4h3l1.5 4-2 1.3a10 10 0 0 0 5.2 5.2L15 12.5l4 1.5v3a2 2 0 0 1-2 2A13 13 0 0 1 4 6a2 2 0 0 1 2-2z',
		'pin'    => 'M12 21s6.5-5.7 6.5-11A6.5 6.5 0 0 0 5.5 10C5.5 15.3 12 21 12 21zM12 12.2a2.2 2.2 0 1 0 0-4.4 2.2 2.2 0 0 0 0 4.4z',
		'arrow'  => 'M5 12h14M13 6l6 6-6 6',
		'plus'   => 'M12 5v14M5 12h14',
		'x'      => 'M6 6l12 12M18 6L6 18',
	);

	/** @return array<string,string> key => label, for select fields. */
	public static function options(): array {
		$out = array();
		foreach ( array_keys( self::PATHS ) as $key ) {
			$out[ $key ] = ucfirst( $key );
		}
		return $out;
	}

	public static function has( string $key ): bool {
		return isset( self::PATHS[ $key ] );
	}

	/** Inline SVG markup (empty for an unknown key). */
	public static function svg( string $key, string $class = '', int $size = 20 ): string {
		if ( ! isset( self::PATHS[ $key ] ) ) {
			return '';
		}
		return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( self::PATHS[ $key ] ) . '"/></svg>';
	}
}
