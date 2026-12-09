<?php
namespace HexaBuilder\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Icons shared by widgets: the original built-in set (plain keys such as "star")
 * and the bundled Lucide set (keys "lucide:<name>", assets/icons/lucide.php, ISC licence).
 * Only the icons used on a page are printed, as inline SVG.
 */
final class Icons {

	public const LUCIDE = 'lucide:';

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
		'users'  => 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM3.5 19a5.5 5.5 0 0 1 11 0M16 5.3a3 3 0 0 1 0 5.4M17.5 14a5 5 0 0 1 3 5',
		'gift'   => 'M4 10h16v10H4zM3 7h18v3H3zM12 7v13M12 7c-1-3-5-3.5-5-1.2C7 7 9 7 12 7zm0 0c1-3 5-3.5 5-1.2C17 7 15 7 12 7z',
		'chart'  => 'M4 20V4M4 20h16M8 16v-4M12 16V8M16 16v-6',
	);

	/** Keys of the original set offered by the older select fields (kept for saved layouts). */
	private const BASIC = array( 'check', 'star', 'heart', 'bolt', 'shield', 'clock', 'mail', 'phone', 'pin', 'arrow', 'plus', 'x' );

	/** @var array<string,string>|null Lucide name => inner SVG markup. */
	private static ?array $lucide = null;

	/** @return array<string,string> Lucide name => inner SVG markup (bundled file, loaded once per request). */
	private static function lucide(): array {
		if ( null === self::$lucide ) {
			$file         = dirname( __DIR__, 2 ) . '/assets/icons/lucide.php';
			$data         = is_readable( $file ) ? include $file : array();
			self::$lucide = is_array( $data ) ? $data : array();
		}
		return self::$lucide;
	}

	/** @return array<string,string> key => label of the original set (all keys, for the editor picker). */
	public static function builtin(): array {
		$out = array();
		foreach ( array_keys( self::PATHS ) as $key ) {
			$out[ $key ] = ucfirst( $key );
		}
		return $out;
	}

	/** @return array<string,string> key => inner SVG markup of the original set (for the editor picker). */
	public static function builtin_markup(): array {
		return array_map( static fn( $d ) => '<path d="' . esc_attr( $d ) . '"/>', self::PATHS );
	}

	/** @return array<string,string> key => label, for select fields (original basic set). */
	public static function options(): array {
		return array_intersect_key( self::builtin(), array_flip( self::BASIC ) );
	}

	public static function has( string $key ): bool {
		if ( isset( self::PATHS[ $key ] ) ) {
			return true;
		}
		if ( str_starts_with( $key, self::LUCIDE ) ) {
			return isset( self::lucide()[ substr( $key, strlen( self::LUCIDE ) ) ] );
		}
		return false;
	}

	/** Inline SVG markup (empty for an unknown key). */
	public static function svg( string $key, string $class = '', int $size = 20, string $stroke = '2' ): string {
		if ( isset( self::PATHS[ $key ] ) ) {
			$inner = '<path d="' . esc_attr( self::PATHS[ $key ] ) . '"/>';
		} elseif ( self::has( $key ) ) {
			$inner = self::lucide()[ substr( $key, strlen( self::LUCIDE ) ) ]; // Bundled, generated markup (escaped by tools/build-icons.py).
		} else {
			return '';
		}
		$stroke = preg_match( '/^\d(\.\d+)?$/', $stroke ) ? $stroke : '2';
		return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
	}
}
