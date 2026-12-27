<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Validates container props and compiles them into CSS.
 *
 * Only whitelisted properties and value types are accepted - raw CSS never
 * reaches the output.
 */
final class Css_Compiler {

	/**
	 * Property schema: key => type spec.
	 * Types: enum, bool, length, int, color, maxw, box, mbox (box or auto), mlen (one length or auto).
	 */
	private const SCHEMA = array(
		'tag'           => array( 'enum', array( 'div', 'section', 'header', 'footer', 'nav', 'aside', 'main', 'article' ) ),
		'display'       => array( 'enum', array( 'flex', 'grid', 'honeycomb', 'cards', 'board', 'stairs', 'newspaper', 'corkboard' ) ),
		'direction'     => array( 'enum', array( 'row', 'column', 'row-reverse', 'column-reverse' ) ),
		'wrap'          => array( 'bool' ),
		'justify'       => array( 'enum', array( 'start', 'center', 'end', 'between', 'around', 'evenly' ) ),
		'align'         => array( 'enum', array( 'start', 'center', 'end', 'stretch', 'baseline' ) ),
		'gap'           => array( 'length' ),
		'columns'       => array( 'int', 1, 12 ),
		'max_width'     => array( 'maxw' ),
		// Free board: its shape and the width at which its elements have their own size.
		'board_ratio'   => array( 'enum', array( '21/9', '2/1', '16/9', '3/2', '4/3', '1/1', '3/4', '9/16' ) ),
		'board_width'   => array( 'int', 320, 1920 ),
		// Place of an element on a free board, in percent of the board.
		'pos_x'         => array( 'num', -50, 150 ),
		'pos_y'         => array( 'num', -50, 150 ),
		'pos_w'         => array( 'num', 2, 200 ),
		'pos_turn'      => array( 'num', -180, 180 ),
		'padding'       => array( 'box' ),
		// One side only; wins over the common value of the same device.
		'padding_top'    => array( 'length' ),
		'padding_right'  => array( 'length' ),
		'padding_bottom' => array( 'length' ),
		'padding_left'   => array( 'length' ),
		'margin_top'    => array( 'length' ),
		'margin_bottom' => array( 'length' ),
		'margin_left'   => array( 'mlen' ),
		'margin_right'  => array( 'mlen' ),
		'min_height'    => array( 'length' ),
		'bg_color'      => array( 'color' ),
		'text_color'    => array( 'color' ),
		// Background layers (containers): image from the media library, two-colour gradient, colour overlay.
		'bg_image'      => array( 'imgurl' ),
		'bg_size'       => array( 'enum', array( 'cover', 'contain', 'auto' ) ),
		'bg_position'   => array( 'enum', array( 'center', 'top', 'bottom', 'left', 'right' ) ),
		'bg_repeat'     => array( 'bool' ),
		'bg_fixed'      => array( 'bool' ),
		'bg_grad_from'  => array( 'color' ),
		'bg_grad_to'    => array( 'color' ),
		'bg_grad_angle' => array( 'int', 0, 360 ),
		'overlay_color' => array( 'color' ),
		'overlay_opacity' => array( 'int', 0, 100 ),
		'grow'          => array( 'int', 0, 12 ),
		'basis'         => array( 'length' ),
		// Advanced (all widgets and containers).
		'margin'        => array( 'mbox' ),
		'width'         => array( 'length' ),
		'self_align'    => array( 'enum', array( 'start', 'center', 'end', 'stretch' ) ),
		'text_align'    => array( 'enum', array( 'left', 'center', 'right', 'justify' ) ),
		'font_size'     => array( 'length' ),
		'font_weight'   => array( 'enum', array( 'normal', 'medium', 'semibold', 'bold' ) ),
		'border_width'  => array( 'length' ),
		'border_style'  => array( 'enum', array( 'solid', 'dashed', 'dotted' ) ),
		'border_color'  => array( 'color' ),
		'radius'        => array( 'box' ),
		'shadow'        => array( 'enum', array( 'none', 'sm', 'md', 'lg' ) ),
		'opacity'       => array( 'int', 0, 100 ),
		'torn'          => array( 'enum', array( 'none', 'top', 'bottom', 'both', 'all' ) ),
		'hide_desktop'  => array( 'bool' ),
		'hide_tablet'   => array( 'bool' ),
		'hide_mobile'   => array( 'bool' ),
		'css_class'     => array( 'cssclass' ),
		'html_id'       => array( 'htmlid' ),
	);

	/** Props a widget node may carry (layout props such as display/columns are for containers only). */
	public const WIDGET_KEYS = array(
		'margin', 'margin_top', 'margin_right', 'margin_bottom', 'margin_left',
		'padding', 'padding_top', 'padding_right', 'padding_bottom', 'padding_left', 'width', 'max_width', 'min_height', 'self_align',
		'text_align', 'font_size', 'font_weight', 'text_color', 'bg_color',
		'border_width', 'border_style', 'border_color', 'radius', 'shadow', 'opacity', 'pos_x', 'pos_y', 'pos_w', 'pos_turn',
		'hide_desktop', 'hide_tablet', 'hide_mobile', 'css_class', 'html_id',
	);

	/** Props that only make sense once per node (never per breakpoint). */
	public const DESKTOP_ONLY = array( 'tag', 'hide_desktop', 'hide_tablet', 'hide_mobile', 'css_class', 'html_id' );

	/** Props that are written as one CSS shorthand: a per-device override of one of them must keep the others. */
	private const GROUPS = array(
		array( 'border_width', 'border_style', 'border_color' ),
		array( 'grow', 'basis' ),
		array( 'bg_image', 'bg_size', 'bg_position', 'bg_repeat', 'bg_grad_from', 'bg_grad_to', 'bg_grad_angle', 'overlay_color', 'overlay_opacity' ),
	);

	/** Layouts of a container that also place its children (see layout()). */
	private const LAYOUTS = array( 'honeycomb', 'cards', 'board', 'stairs', 'newspaper', 'corkboard' );

	/** Rotation of the notes on a cork board in degrees and their colours. */
	private const PIN_TURNS   = array( -2.5, 1.8, -1.2, 2.4, -1.7, 1.1 );
	private const NOTE_COLORS = array( '#fef08a', '#fbcfe8', '#bae6fd', '#d9f99d' );

	private const BG_POSITION = array(
		'center' => 'center',
		'top'    => 'center top',
		'bottom' => 'center bottom',
		'left'   => 'left center',
		'right'  => 'right center',
	);

	/**
	 * A background image must be a plain URL of an image in this site's uploads folder.
	 * Quotes, brackets, backslashes and spaces are refused, so the value cannot leave url("...").
	 */
	public static function is_image_url( string $v ): bool {
		if ( 1 !== preg_match( '#^https?://[^\s"\'()\\\\<>;{}]{1,500}\.(jpe?g|png|gif|webp|avif)$#i', $v ) ) {
			return false;
		}
		if ( function_exists( 'wp_get_upload_dir' ) ) {
			$base = (string) ( wp_get_upload_dir()['baseurl'] ?? '' );
			$strip = static fn( string $u ): string => (string) preg_replace( '#^https?:#i', '', $u );
			return '' !== $base && 0 === strpos( $strip( $v ), trailingslashit( $strip( $base ) ) );
		}
		return true;
	}

	/**
	 * Fill the missing members of a partially overridden group from the inherited values.
	 *
	 * @param array<string,mixed> $bp  Breakpoint props.
	 * @param array<string,mixed> $inh Inherited props.
	 * @return array<string,mixed>
	 */
	private static function complete( array $bp, array $inh ): array {
		foreach ( self::GROUPS as $group ) {
			if ( ! array_intersect_key( $bp, array_flip( $group ) ) ) {
				continue;
			}
			foreach ( $group as $key ) {
				if ( ! isset( $bp[ $key ] ) && isset( $inh[ $key ] ) ) {
					$bp[ $key ] = $inh[ $key ];
				}
			}
		}
		// A max width also centres the element (left and right margin: auto); keep the inherited side margins.
		if ( isset( $bp['max_width'] ) && ! isset( $bp['margin'] ) ) {
			foreach ( array( 'margin_left', 'margin_right' ) as $key ) {
				if ( ! isset( $bp[ $key ] ) && isset( $inh[ $key ] ) ) {
					$bp[ $key ] = $inh[ $key ];
				}
			}
		}
		return $bp;
	}

	private const FONT_WEIGHT = array(
		'normal'   => '400',
		'medium'   => '500',
		'semibold' => '600',
		'bold'     => '700',
	);

	private const SHADOW = array(
		'none' => 'none',
		'sm'   => '0 1px 3px rgba(0,0,0,.15)',
		'md'   => '0 4px 12px rgba(0,0,0,.15)',
		'lg'   => '0 12px 32px rgba(0,0,0,.2)',
	);

	/** Depth of a torn paper edge in px, at every 2% of its length. */
	private const TEAR = array( 5, 8, 3, 6, 11, 7, 9, 4, 2, 6, 3, 8, 12, 9, 10, 5, 7, 2, 0, 4, 3, 7, 11, 8, 9, 6, 2, 5, 1, 4, 8, 6, 10, 12, 8, 9, 5, 7, 3, 1, 4, 2, 6, 9, 7, 11, 8, 4, 6, 3, 5 );

	private const TEXT_ALIGN = array(
		'left'    => 'left',
		'center'  => 'center',
		'right'   => 'right',
		'justify' => 'justify',
	);

	private const JUSTIFY = array(
		'start'   => 'flex-start',
		'center'  => 'center',
		'end'     => 'flex-end',
		'between' => 'space-between',
		'around'  => 'space-around',
		'evenly'  => 'space-evenly',
	);

	private const ALIGN = array(
		'start'    => 'flex-start',
		'center'   => 'center',
		'end'      => 'flex-end',
		'stretch'  => 'stretch',
		'baseline' => 'baseline',
	);

	/**
	 * The property schema (used by the editor to build its controls).
	 *
	 * @return array<string,array<int,mixed>>
	 */
	public static function schema(): array {
		return self::SCHEMA;
	}

	public static function is_length( string $v ): bool {
		return 1 === preg_match( '/^(0|\d{1,5}(\.\d{1,3})?(px|rem|em|%|vh|vw))$/', $v );
	}

	public static function is_token( string $v ): bool {
		return 1 === preg_match( '/^token:[a-z0-9-]{1,32}$/', $v );
	}

	public static function is_color( string $v ): bool {
		return 1 === preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $v ) || 'transparent' === $v || self::is_token( $v );
	}

	/**
	 * Sanitize a props array against the schema.
	 *
	 * @param array<string,mixed> $props    Raw props.
	 * @param array<int,string>   $warnings Collected warnings (by reference).
	 * @param string              $path     Location for messages.
	 * @param array<int,string>|null $allowed Allowed keys (null = every key of the schema).
	 * @return array<string,mixed>
	 */
	public static function sanitize_props( array $props, array &$warnings, string $path, ?array $allowed = null ): array {
		$clean = array();
		foreach ( $props as $key => $value ) {
			if ( ! is_string( $key ) || ! isset( self::SCHEMA[ $key ] ) || ( null !== $allowed && ! in_array( $key, $allowed, true ) ) ) {
				$warnings[] = sprintf( '%s: unknown property "%s" removed.', $path, is_string( $key ) ? $key : '?' );
				continue;
			}
			$result = self::sanitize_value( self::SCHEMA[ $key ], $value );
			if ( null === $result ) {
				$warnings[] = sprintf( '%s: invalid value for "%s" removed.', $path, $key );
				continue;
			}
			$clean[ $key ] = $result;
		}
		return $clean;
	}

	/**
	 * @param array<int,mixed> $spec  Schema spec.
	 * @param mixed            $value Raw value.
	 * @return mixed|null Null when invalid.
	 */
	private static function sanitize_value( array $spec, $value ) {
		if ( ! is_scalar( $value ) ) {
			return null;
		}
		$type = $spec[0];

		if ( 'bool' === $type ) {
			$bool = filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
			return null === $bool ? null : $bool;
		}
		if ( 'int' === $type ) {
			if ( is_int( $value ) ) {
				$int = $value;
			} elseif ( is_string( $value ) && 1 === preg_match( '/^\d{1,4}$/', $value ) ) {
				$int = (int) $value;
			} else {
				return null;
			}
			return ( $int >= $spec[1] && $int <= $spec[2] ) ? $int : null;
		}
		if ( 'num' === $type ) {
			if ( ! is_numeric( $value ) || (float) $value < $spec[1] || (float) $value > $spec[2] ) {
				return null;
			}
			$num = round( (float) $value, 1 );
			return $num === floor( $num ) ? (int) $num : $num;
		}

		$str = trim( (string) $value );
		switch ( $type ) {
			case 'cssclass':
				$tokens = array();
				foreach ( preg_split( '/\s+/', $str ) ?: array() as $token ) {
					if ( 1 === preg_match( '/^[A-Za-z_][A-Za-z0-9_-]{0,40}$/', $token ) && 0 !== stripos( $token, 'hxb-' ) ) {
						$tokens[ $token ] = $token;
					}
				}
				return $tokens ? implode( ' ', array_slice( array_values( $tokens ), 0, 6 ) ) : null;
			case 'htmlid':
				return 1 === preg_match( '/^[A-Za-z][A-Za-z0-9_-]{0,48}$/', $str ) ? $str : null;
			case 'enum':
				return in_array( $str, $spec[1], true ) ? $str : null;
			case 'length':
				return ( self::is_length( $str ) || self::is_token( $str ) ) ? $str : null;
			case 'mlen':
				return ( 'auto' === $str || self::is_length( $str ) || self::is_token( $str ) ) ? $str : null;
			case 'color':
				return self::is_color( $str ) ? $str : null;
			case 'imgurl':
				return self::is_image_url( $str ) ? $str : null;
			case 'maxw':
				return ( 'full' === $str || 'contained' === $str || self::is_length( $str ) || self::is_token( $str ) ) ? $str : null;
			case 'mbox':
			case 'box':
				$parts = preg_split( '/\s+/', $str );
				if ( ! is_array( $parts ) || count( $parts ) < 1 || count( $parts ) > 4 ) {
					return null;
				}
				foreach ( $parts as $part ) {
					if ( ! self::is_length( $part ) && ! self::is_token( $part ) && ! ( 'mbox' === $type && 'auto' === $part ) ) {
						return null;
					}
				}
				return implode( ' ', $parts );
		}
		return null;
	}

	/** Convert a validated value into CSS (tokens become var()). */
	private static function val( string $v ): string {
		return self::is_token( $v ) ? 'var(--hxb-' . substr( $v, 6 ) . ')' : $v;
	}

	/** Convert a (possibly multi-part) box value. */
	private static function box( string $v ): string {
		$parts = preg_split( '/\s+/', $v );
		return implode( ' ', array_map( array( self::class, 'val' ), is_array( $parts ) ? $parts : array() ) );
	}

	/**
	 * CSS declarations for a validated props array.
	 *
	 * @param array<string,mixed> $p Props.
	 */
	public static function declarations( array $p ): string {
		$d = array();

		if ( isset( $p['display'] ) ) {
			$d[] = 'display:' . ( in_array( $p['display'], self::LAYOUTS, true ) ? 'grid' : $p['display'] );
		}
		if ( isset( $p['direction'] ) ) {
			$d[] = 'flex-direction:' . $p['direction'];
		}
		if ( isset( $p['wrap'] ) ) {
			$d[] = 'flex-wrap:' . ( $p['wrap'] ? 'wrap' : 'nowrap' );
		}
		if ( isset( $p['justify'] ) ) {
			$d[] = 'justify-content:' . self::JUSTIFY[ $p['justify'] ];
		}
		if ( isset( $p['align'] ) ) {
			$d[] = 'align-items:' . self::ALIGN[ $p['align'] ];
		}
		if ( isset( $p['gap'] ) ) {
			$d[] = 'gap:' . self::val( $p['gap'] );
		}
		if ( isset( $p['columns'] ) ) {
			$d[] = 'grid-template-columns:repeat(' . (int) $p['columns'] . ',minmax(0,1fr))';
		}
		if ( isset( $p['max_width'] ) ) {
			$mw = $p['max_width'];
			if ( 'full' === $mw ) {
				$d[] = 'max-width:none';
				$d[] = 'width:100%';
			} else {
				$d[] = 'max-width:' . ( 'contained' === $mw ? 'var(--hxb-container-width)' : self::val( $mw ) );
				$d[] = 'width:100%';
				$d[] = 'margin-left:auto';
				$d[] = 'margin-right:auto';
			}
		}
		if ( isset( $p['padding'] ) ) {
			$d[] = 'padding:' . self::box( $p['padding'] );
		}
		foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
			if ( isset( $p[ 'padding_' . $side ] ) ) {
				$d[] = 'padding-' . $side . ':' . self::val( $p[ 'padding_' . $side ] );
			}
		}
		if ( isset( $p['margin'] ) ) {
			$d[] = 'margin:' . self::box( $p['margin'] );
		}
		foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
			if ( isset( $p[ 'margin_' . $side ] ) ) {
				$d[] = 'margin-' . $side . ':' . self::val( $p[ 'margin_' . $side ] );
			}
		}
		if ( isset( $p['min_height'] ) ) {
			$d[] = 'min-height:' . self::val( $p['min_height'] );
		}
		if ( isset( $p['bg_color'] ) ) {
			$d[] = 'background-color:' . self::val( $p['bg_color'] );
		}
		if ( isset( $p['text_color'] ) ) {
			$d[] = 'color:' . self::val( $p['text_color'] );
		}
		$layers = array();
		if ( isset( $p['overlay_color'] ) ) {
			$o        = 'color-mix(in srgb,' . self::val( $p['overlay_color'] ) . ' ' . ( isset( $p['overlay_opacity'] ) ? (int) $p['overlay_opacity'] : 50 ) . '%,transparent)';
			$layers[] = 'linear-gradient(' . $o . ',' . $o . ')';
		}
		if ( isset( $p['bg_grad_from'] ) || isset( $p['bg_grad_to'] ) ) {
			$layers[] = 'linear-gradient(' . ( isset( $p['bg_grad_angle'] ) ? (int) $p['bg_grad_angle'] : 180 ) . 'deg,' . ( isset( $p['bg_grad_from'] ) ? self::val( $p['bg_grad_from'] ) : 'transparent' ) . ',' . ( isset( $p['bg_grad_to'] ) ? self::val( $p['bg_grad_to'] ) : 'transparent' ) . ')';
		}
		if ( isset( $p['bg_image'] ) ) {
			$layers[] = 'url("' . preg_replace( '#^https?:#i', '', $p['bg_image'] ) . '")';
		}
		if ( $layers ) {
			$d[] = 'background-image:' . implode( ',', $layers );
		}
		if ( isset( $p['bg_size'] ) || isset( $p['bg_image'] ) ) {
			$d[] = 'background-size:' . ( $p['bg_size'] ?? 'cover' );
		}
		if ( isset( $p['bg_position'] ) || isset( $p['bg_image'] ) ) {
			$d[] = 'background-position:' . self::BG_POSITION[ $p['bg_position'] ?? 'center' ];
		}
		if ( isset( $p['bg_repeat'] ) || isset( $p['bg_image'] ) ) {
			$d[] = 'background-repeat:' . ( ! empty( $p['bg_repeat'] ) ? 'repeat' : 'no-repeat' );
		}
		if ( isset( $p['bg_fixed'] ) ) {
			$d[] = 'background-attachment:' . ( $p['bg_fixed'] ? 'fixed' : 'scroll' );
		}
		if ( isset( $p['width'] ) ) {
			$d[] = 'width:' . self::val( $p['width'] );
		}
		if ( isset( $p['self_align'] ) ) {
			$d[] = 'align-self:' . self::ALIGN[ $p['self_align'] ];
		}
		if ( isset( $p['text_align'] ) ) {
			$d[] = 'text-align:' . self::TEXT_ALIGN[ $p['text_align'] ];
		}
		if ( isset( $p['font_size'] ) ) {
			$d[] = 'font-size:' . self::val( $p['font_size'] );
		}
		if ( isset( $p['font_weight'] ) ) {
			$d[] = 'font-weight:' . self::FONT_WEIGHT[ $p['font_weight'] ];
		}
		if ( isset( $p['border_width'] ) || isset( $p['border_style'] ) || isset( $p['border_color'] ) ) {
			$d[] = 'border-width:' . ( isset( $p['border_width'] ) ? self::val( $p['border_width'] ) : '1px' );
			$d[] = 'border-style:' . ( $p['border_style'] ?? 'solid' );
			$d[] = 'border-color:' . ( isset( $p['border_color'] ) ? self::val( $p['border_color'] ) : 'currentColor' );
		}
		if ( isset( $p['radius'] ) ) {
			$d[] = 'border-radius:' . self::box( $p['radius'] );
		}
		if ( isset( $p['shadow'] ) ) {
			$d[] = 'box-shadow:' . self::SHADOW[ $p['shadow'] ];
		}
		if ( isset( $p['opacity'] ) ) {
			$d[] = 'opacity:' . ( (int) $p['opacity'] / 100 );
		}
		if ( isset( $p['torn'] ) ) {
			$d[] = 'clip-path:' . self::torn( $p['torn'] );
		}
		if ( isset( $p['grow'] ) || isset( $p['basis'] ) ) {
			$grow  = isset( $p['grow'] ) ? (int) $p['grow'] : 0;
			$basis = isset( $p['basis'] ) ? self::val( $p['basis'] ) : '0%';
			$d[]   = 'flex:' . $grow . ' 1 ' . $basis;
		}

		return implode( ';', $d );
	}

	/** Outline of a container with torn paper edges: at the top, at the bottom, both or on all sides. */
	private static function torn( string $edges ): string {
		if ( 'none' === $edges ) {
			return 'none';
		}
		$all    = 'all' === $edges;
		$top    = $all || 'bottom' !== $edges;
		$bottom = $all || 'top' !== $edges;
		$points = array( array(), array(), array(), array() );
		foreach ( self::TEAR as $i => $px ) {
			$points[0][] = 2 * $i . '% ' . $px . 'px';
			$points[1][] = 'calc(100% - ' . $px . 'px) ' . 2 * $i . '%';
			$points[2][] = 100 - 2 * $i . '% calc(100% - ' . $px . 'px)';
			$points[3][] = $px . 'px ' . ( 100 - 2 * $i ) . '%';
		}
		return 'polygon(' . implode(
			',',
			array_merge(
				$top ? $points[0] : array( '0 0', '100% 0' ),
				$all ? $points[1] : array(),
				$bottom ? $points[2] : array( '100% 100%', '0 100%' ),
				$all ? $points[3] : array()
			)
		) . ')';
	}

	/**
	 * Props of a node as they apply on a device (tablet and mobile inherit from the wider ones).
	 *
	 * @param array<string,mixed> $node   Node.
	 * @param string              $device desktop, tablet or mobile.
	 * @return array<string,mixed>
	 */
	private static function effective( array $node, string $device ): array {
		$p = (array) ( $node['props'] ?? array() );
		if ( 'desktop' !== $device ) {
			$p = array_merge( $p, (array) ( $node['responsive']['tablet'] ?? array() ) );
		}
		return 'mobile' === $device ? array_merge( $p, (array) ( $node['responsive']['mobile'] ?? array() ) ) : $p;
	}

	/**
	 * Children of a container that take a place in it on a device (a connector only draws a line).
	 *
	 * @param array<string,mixed> $node   Node.
	 * @param string              $device Device.
	 * @return array<int,array<string,mixed>>
	 */
	private static function shown( array $node, string $device ): array {
		return array_values(
			array_filter(
				(array) ( $node['children'] ?? array() ),
				static fn( $n ): bool => is_array( $n ) && 1 === preg_match( '/^[a-z0-9_]{1,24}$/', (string) ( $n['id'] ?? '' ) ) && 'hxb/connector' !== ( $n['widget'] ?? '' ) && empty( $n['props'][ 'hide_' . $device ] )
			)
		);
	}

	/** Selector of the listed elements inside a container. */
	private static function pick( string $sel, array $ids ): string {
		return $sel . ' :is(.hxb-' . implode( ',.hxb-', $ids ) . ')';
	}

	/**
	 * Rules of the layouts that place the children one by one.
	 * The children are named by their IDs, so layers added inside the container by extensions do not count.
	 *
	 * @param array<string,mixed> $node   Container.
	 * @param string              $device Device.
	 */
	private static function layout( array $node, string $device ): string {
		$p    = self::effective( $node, $device );
		$mode = $p['display'] ?? '';
		$kids = in_array( $mode, self::LAYOUTS, true ) ? self::shown( $node, $device ) : array();
		if ( ! $kids ) {
			return '';
		}
		$sel  = '.hxb-c.hxb-' . $node['id'];
		$cols = (int) ( $p['columns'] ?? 3 );
		$gap  = self::val( (string) ( $p['gap'] ?? ( 'honeycomb' === $mode ? '0px' : '24px' ) ) );
		$gap  = '0' === $gap ? '0px' : $gap; // calc() needs a unit.
		return match ( $mode ) {
			'honeycomb' => self::honeycomb( $sel, $kids, $cols, $gap ),
			'cards'     => self::cards( $sel, $kids, $cols, $device ),
			'board'     => self::board( $sel, $kids, (string) ( $p['board_ratio'] ?? '16/9' ), (int) ( $p['board_width'] ?? 1200 ), $device ),
			'stairs'    => self::stairs( $sel, $kids, $cols, $gap ),
			'newspaper' => self::newspaper( $sel, $kids, $cols, $gap ),
			default     => self::corkboard( $sel, $kids, $cols, $gap ),
		};
	}

	/**
	 * Free board: every child stands at its own place, given in percent of the board. The children are laid out
	 * for a board of the given width and scaled with it, texts included, so the whole board behaves like a picture.
	 * The scale is the width of the board divided by that width: tan(atan2()) turns two lengths into a number and
	 * the registered property --hxb-cw (core.css) makes both of them pixels, which Firefox needs.
	 *
	 * @param array<int,array<string,mixed>> $kids Shown children.
	 */
	private static function board( string $sel, array $kids, string $ratio, int $width, string $device ): string {
		$css  = $sel . '{display:block;position:relative;container-type:inline-size;width:100%;height:auto;min-height:0;aspect-ratio:' . $ratio . ';padding:0;overflow:hidden}';
		$css .= self::pick( $sel, array_column( $kids, 'id' ) ) . '{--hxb-cw:100cqw;--hxb-k:calc(tan(atan2(var(--hxb-cw),' . $width . 'px)));position:absolute;box-sizing:border-box;max-width:none;margin:0;scale:var(--hxb-k);translate:calc(50%*(var(--hxb-k) - 1)) calc(50%*(var(--hxb-k) - 1))}';
		foreach ( $kids as $i => $kid ) {
			$p    = self::effective( $kid, $device );
			$turn = $p['pos_turn'] ?? 0;
			// Elements without a place yet stand one under another, each a little to the right.
			$css .= $sel . ' .hxb-' . $kid['id'] . '{left:' . ( $p['pos_x'] ?? 4 + $i % 4 * 8 ) . '%;top:' . ( $p['pos_y'] ?? 4 + $i % 8 * 11 ) . '%;width:' . round( (float) ( $p['pos_w'] ?? 30 ) * $width / 100 ) . 'px' . ( $turn ? ';rotate:' . $turn . 'deg' : '' ) . '}';
		}
		return $css;
	}

	/**
	 * Stairs: every child starts lower and further to the right than the one before. With enough columns for all
	 * of them the steps stand side by side and each one starts at half the height of the previous one.
	 *
	 * @param array<int,array<string,mixed>> $kids Shown children.
	 */
	private static function stairs( string $sel, array $kids, int $cols, string $gap ): string {
		$count = count( $kids );
		$width = 1 === $cols ? '85%' : '(100% - ' . ( $cols - 1 ) . '*' . $gap . ')/' . $cols;
		$last  = max( $count, $cols, 2 ) - 1;
		$rows  = $cols > 1 && $count <= $cols ? 2 : 1;
		$css   = $sel . '{grid-template-columns:minmax(0,1fr);justify-items:start;align-items:start}' . self::pick( $sel, array_column( $kids, 'id' ) ) . '{grid-column:1;box-sizing:border-box;width:calc(' . $width . ');max-width:none;margin-right:0}';
		foreach ( $kids as $i => $kid ) {
			$css .= $sel . ' .hxb-' . $kid['id'] . '{grid-row:' . ( $i + 1 ) . '/span ' . $rows . ';margin-left:calc((100% - ' . ( 1 === $cols ? $width : '(' . $width . ')' ) . ')*' . $i . '/' . $last . ')}';
		}
		return $css;
	}

	/**
	 * Newspaper: headings and pictures at the beginning span the whole width, everything after them flows
	 * through the columns.
	 *
	 * @param array<int,array<string,mixed>> $kids Shown children.
	 */
	private static function newspaper( string $sel, array $kids, int $cols, string $gap ): string {
		$lead  = array();
		$text  = array();
		$whole = array();
		foreach ( $kids as $kid ) {
			$widget = (string) ( $kid['widget'] ?? '' );
			if ( ! $text && ! $whole && in_array( $widget, array( 'hxb/heading', 'hxb/image' ), true ) ) {
				$lead[] = $kid['id'];
			} elseif ( 'hxb/text' === $widget ) {
				$text[] = $kid['id'];
			} else {
				$whole[] = $kid['id'];
			}
		}
		$css = $sel . '{display:block;column-count:' . $cols . ';column-gap:' . $gap . ';column-rule:1px solid color-mix(in srgb,currentColor 25%,transparent)}' . self::pick( $sel, array_column( $kids, 'id' ) ) . '{margin-bottom:' . $gap . '}';
		if ( $lead ) {
			$css .= self::pick( $sel, $lead ) . '{column-span:all}' . self::pick( $sel, $lead ) . ':is(.hxb-image) :is(img,svg){width:100%;max-width:none}';
		}
		if ( $text ) {
			$css .= ':where(.hxb-' . implode( ',.hxb-', $text ) . '){text-align:justify;hyphens:auto}';
		}
		return $css . ( $whole ? self::pick( $sel, $whole ) . '{break-inside:avoid}' : '' );
	}

	/**
	 * Cork board: every child is a note, or a photo with a white frame, pinned a little askew.
	 *
	 * @param array<int,array<string,mixed>> $kids Shown children.
	 */
	private static function corkboard( string $sel, array $kids, int $cols, string $gap ): string {
		$ids    = array_column( $kids, 'id' );
		$photos = array();
		$notes  = array();
		$css    = ':where(' . $sel . '){padding:40px 28px;background:#c89a67 radial-gradient(rgba(110,65,20,.28) 1px,transparent 1.6px) 0 0/9px 9px}';
		$css   .= $sel . '{grid-template-columns:repeat(' . $cols . ',minmax(0,1fr));align-items:start;row-gap:calc(' . $gap . ' + 10px)}';
		$css   .= self::pick( $sel, $ids ) . '{position:relative;box-sizing:border-box;width:auto;max-width:none;margin:0;justify-self:stretch}';
		$css   .= self::pick( $sel, $ids ) . '::before{content:"";position:absolute;z-index:1;top:-9px;left:50%;width:20px;height:20px;margin-left:-10px;border-radius:50%;background:radial-gradient(circle at 35% 30%,rgba(255,255,255,.85),transparent 45%),#dc2626;box-shadow:2px 6px 4px rgba(0,0,0,.35)}';
		foreach ( $kids as $i => $kid ) {
			$one  = $sel . ' .hxb-' . $kid['id'];
			$css .= $one . '{rotate:' . self::PIN_TURNS[ $i % 6 ] . 'deg}';
			if ( $i % 3 ) {
				$css .= $one . '::before{background-color:' . ( 1 === $i % 3 ? '#2563eb' : '#15803d' ) . '}';
			}
			$widget = (string) ( $kid['widget'] ?? '' );
			if ( 'hxb/image' === $widget ) {
				$photos[] = $kid['id'];
			} elseif ( in_array( $widget, array( '', 'hxb/heading', 'hxb/text' ), true ) ) {
				$css    .= ':where(.hxb-' . $kid['id'] . '){background-color:' . self::NOTE_COLORS[ count( $notes ) % 4 ] . '}';
				$notes[] = $kid['id'];
			}
		}
		if ( $notes ) {
			$css .= ':where(.hxb-' . implode( ',.hxb-', $notes ) . '){padding:30px 20px 22px;color:#1f2937;box-shadow:0 6px 14px rgba(0,0,0,.28)}';
		}
		if ( $photos ) {
			$css .= ':where(.hxb-' . implode( ',.hxb-', $photos ) . '){padding:10px 10px 32px;background-color:#fff;box-shadow:0 6px 14px rgba(0,0,0,.28)}' . self::pick( $sel, $photos ) . ' :is(img,svg){width:100%}';
		}
		return $css;
	}

	/**
	 * Honeycomb: every child is a hexagon with a point at the top. A hexagon takes two grid columns and every
	 * second row has one hexagon less and starts one column later, so the rows fit into each other.
	 * 1.1547 = height to width (2 / sqrt 3), 28.87% of the width = a quarter of the height, .866 = sqrt 3 / 2.
	 *
	 * @param array<int,array<string,mixed>> $kids Shown children.
	 */
	private static function honeycomb( string $sel, array $kids, int $cols, string $gap ): string {
		$ids    = array_column( $kids, 'id' );
		$images = array_column( array_filter( $kids, static fn( array $n ): bool => 'hxb/image' === ( $n['widget'] ?? '' ) ), 'id' );
		$starts = array();
		$count  = count( $ids );
		$long   = true;
		for ( $i = 0; $i < $count; ) {
			$size  = $long ? $cols : max( 1, $cols - 1 );
			$start = $long || 1 === $cols ? 1 : 2;
			// An incomplete last row moves towards the middle, by whole hexagons so that it still fits the row above.
			$free                                  = max( 0, $size - ( $count - $i ) );
			$starts[ $start + $free - $free % 2 ][] = $ids[ $i ];
			$i   += $size;
			$long = ! $long;
		}
		$css  = ':where(.hxb-' . implode( ',.hxb-', $ids ) . '){display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:12%}';
		$css .= $sel . '{grid-template-columns:repeat(' . 2 * $cols . ',minmax(0,1fr));gap:calc(' . $gap . '*.866) ' . $gap . '}';
		$css .= $sel . '::after{content:"";grid-column:1/span 2;padding-top:28.87%;margin-top:calc(' . $gap . '*-.866)}';
		$css .= self::pick( $sel, $ids ) . '{grid-column:auto/span 2;align-self:start;justify-self:stretch;width:auto;max-width:none;min-height:0;aspect-ratio:1/1.1547;margin:0 0 -28.87%;overflow:hidden;clip-path:polygon(50% 0,100% 25%,100% 75%,50% 100%,0 75%,0 25%)}';
		foreach ( $starts as $start => $list ) {
			$css .= self::pick( $sel, $list ) . '{grid-column:' . $start . '/span 2}';
		}
		if ( $images ) {
			$css .= self::pick( $sel, $images ) . '{padding:0}' . self::pick( $sel, $images ) . ' :is(a,img,svg){display:block;width:100%;height:100%;max-width:none;object-fit:cover}';
		}
		return $css;
	}

	/**
	 * Cards with even rows: the first elements of neighbouring cards share one row of the grid, the second
	 * elements the next one and so on, whatever the length of their texts.
	 *
	 * @param array<int,array<string,mixed>> $kids Shown children.
	 */
	private static function cards( string $sel, array $kids, int $cols, string $device ): string {
		if ( 1 === $cols ) {
			return ''; // One card under another: there is nothing to line up.
		}
		$cards = array();
		$last  = array();
		$extra = '';
		$rows  = 1;
		foreach ( $kids as $kid ) {
			$p = self::effective( $kid, $device );
			// Only containers whose elements stand one under another have rows to line up.
			if ( 'container' !== ( $kid['type'] ?? '' ) || ! ( isset( $p['display'] ) ? 'flex' === $p['display'] && 'column' === ( $p['direction'] ?? '' ) : true ) ) {
				continue;
			}
			$inside  = self::shown( $kid, $device );
			$cards[] = $kid['id'];
			$rows    = max( $rows, count( $inside ) );
			$end     = end( $inside );
			if ( count( $inside ) > 1 && 'hxb/button' === ( $end['widget'] ?? '' ) ) {
				$last[] = $end['id'];
			}
			if ( isset( $p['align'] ) ) {
				$extra .= $sel . ' .hxb-' . $kid['id'] . '{justify-items:' . $p['align'] . '}';
			}
		}
		$css = $sel . '{grid-template-columns:repeat(' . $cols . ',minmax(0,1fr));align-items:stretch}' . self::pick( $sel, array_column( $kids, 'id' ) ) . '{grid-row:span ' . $rows . '}';
		if ( $cards ) {
			$css .= self::pick( $sel, $cards ) . '{display:grid;grid-template-columns:minmax(0,1fr);grid-template-rows:subgrid;align-items:start;align-content:start}' . $extra;
		}
		// A button that closes a card stands in the last row also when the card has fewer elements.
		return $css . ( $last ? self::pick( $sel, $last ) . '{grid-row:-2/span 1}' : '' );
	}

	/**
	 * Compile a sanitized tree into CSS.
	 *
	 * @param array<string,mixed> $tree        Sanitized tree.
	 * @param array<string,int>   $breakpoints tablet/mobile max-width values.
	 */
	public static function compile( array $tree, array $breakpoints ): string {
		$base   = array();
		$tablet = array();
		$mobile = array();

		$layouts = array();
		$tab     = (int) ( $breakpoints['tablet'] ?? 1024 );
		$mob     = (int) ( $breakpoints['mobile'] ?? 768 );

		$hide = array(
			'desktop' => array(),
			'tablet'  => array(),
			'mobile'  => array(),
		);

		self::walk(
			$tree['root'] ?? array(),
			static function ( array $node ) use ( &$base, &$tablet, &$mobile, &$hide, &$layouts, $tab, $mob ): void {
				$type = (string) ( $node['type'] ?? '' );
				if ( ! in_array( $type, array( 'container', 'widget' ), true ) || 1 !== preg_match( '/^[a-z0-9_]{1,24}$/', (string) ( $node['id'] ?? '' ) ) ) {
					return;
				}
				// Widget selectors repeat a class so they win over the widget's own stylesheet, also when the
				// stylesheet of a header or footer that uses the same widget is loaded after the page's.
				$sel = ( 'widget' === $type ? '.hxb-w.hxb-w.hxb-' : '.hxb-' ) . $node['id'];
				$dec = self::declarations( (array) ( $node['props'] ?? array() ) );
				if ( '' !== $dec ) {
					$base[] = $sel . '{' . $dec . '}';
				}
				$p_base = (array) ( $node['props'] ?? array() );
				$p_tab  = (array) ( $node['responsive']['tablet'] ?? array() );
				$p_mob  = (array) ( $node['responsive']['mobile'] ?? array() );
				$rdec   = self::declarations( self::complete( $p_tab, $p_base ) );
				if ( '' !== $rdec ) {
					$tablet[] = $sel . '{' . $rdec . '}';
				}
				$rdec = self::declarations( self::complete( $p_mob, array_merge( $p_base, $p_tab ) ) );
				if ( '' !== $rdec ) {
					$mobile[] = $sel . '{' . $rdec . '}';
				}
				if ( 'container' === $type ) {
					$d = self::layout( $node, 'desktop' );
					$t = self::layout( $node, 'tablet' );
					$m = self::layout( $node, 'mobile' );
					if ( $d === $t && $t === $m ) {
						$layouts[] = $d;
					} else {
						// Each device has its own range, so nothing of a wider layout has to be undone.
						$layouts[] = $d === $t ? self::media( 'min-width:' . ( $mob + 1 ) . 'px', $d ) : self::media( 'min-width:' . ( $tab + 1 ) . 'px', $d );
						$layouts[] = $d === $t || $t === $m ? '' : self::media( 'min-width:' . ( $mob + 1 ) . 'px) and (max-width:' . $tab . 'px', $t );
						$layouts[] = self::media( 'max-width:' . ( $t === $m ? $tab : $mob ) . 'px', $m );
					}
				}
				foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) {
					if ( ! empty( $node['props'][ 'hide_' . $device ] ) ) {
						$hide[ $device ][] = $sel;
					}
				}
			}
		);

		$css = implode( "\n", $base );
		if ( $tablet ) {
			$css .= "\n@media (max-width:" . (int) ( $breakpoints['tablet'] ?? 1024 ) . 'px){' . implode( '', $tablet ) . '}';
		}
		if ( $mobile ) {
			$css .= "\n@media (max-width:" . (int) ( $breakpoints['mobile'] ?? 768 ) . 'px){' . implode( '', $mobile ) . '}';
		}
		$layouts = array_filter( $layouts );
		if ( $layouts ) {
			$css .= "\n" . implode( "\n", $layouts );
		}
		$off = '{display:none!important}';
		if ( $hide['desktop'] ) {
			$css .= "\n@media (min-width:" . ( $tab + 1 ) . 'px){' . implode( $off, $hide['desktop'] ) . $off . '}';
		}
		if ( $hide['tablet'] ) {
			$css .= "\n@media (min-width:" . ( $mob + 1 ) . 'px) and (max-width:' . $tab . 'px){' . implode( $off, $hide['tablet'] ) . $off . '}';
		}
		if ( $hide['mobile'] ) {
			$css .= "\n@media (max-width:" . $mob . 'px){' . implode( $off, $hide['mobile'] ) . $off . '}';
		}
		return trim( $css );
	}

	private static function media( string $query, string $css ): string {
		return '' === $css ? '' : '@media (' . $query . '){' . $css . '}';
	}

	/**
	 * Global CSS: design tokens and container width as custom properties.
	 *
	 * @param array<string,mixed> $settings Plugin settings.
	 */
	public static function global_css( array $settings ): string {
		$vars = array();
		$cw   = (string) ( $settings['container_width'] ?? '1140px' );
		if ( self::is_length( $cw ) ) {
			$vars[] = '--hxb-container-width:' . $cw;
		}
		foreach ( (array) ( $settings['tokens'] ?? array() ) as $name => $value ) {
			$name  = (string) $name;
			$value = (string) $value;
			if ( 1 !== preg_match( '/^[a-z0-9-]{1,32}$/', $name ) ) {
				continue;
			}
			$ok = ( str_starts_with( $name, 'color-' ) || str_starts_with( $name, 'theme-' ) ) ? self::is_color( $value ) : self::is_length( $value );
			if ( $ok && ! self::is_token( $value ) ) {
				$vars[] = '--hxb-' . $name . ':' . $value;
			}
		}
		return ':root{' . implode( ';', $vars ) . '}';
	}

	/**
	 * Depth-first walk over container/widget nodes.
	 *
	 * @param array<int,array<string,mixed>> $nodes    Nodes.
	 * @param callable                       $callback Receives each node.
	 */
	public static function walk( array $nodes, callable $callback ): void {
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			$callback( $node );
			if ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
				self::walk( $node['children'], $callback );
			}
		}
	}
}
