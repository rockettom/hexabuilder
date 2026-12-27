<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Icons;
use HexaBuilder\Widgets\Widget_Base;

/** Round stamp: texts along the arcs, a text or an icon in the middle, optionally with a worn ink effect. */
final class Stamp extends Widget_Base {

	public function id(): string {
		return 'hxb/stamp';
	}

	public function title(): string {
		return __( 'Stamp', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'stamp.css' );
	}

	public function fields(): array {
		return array(
			'top'    => array( 'type' => 'text', 'label' => __( 'Text at the top (along the arc)', 'hexabuilder' ), 'default' => __( 'Quality checked', 'hexabuilder' ) ),
			'bottom' => array( 'type' => 'text', 'label' => __( 'Text at the bottom (along the arc)', 'hexabuilder' ), 'default' => __( 'Made by hand', 'hexabuilder' ), 'hint' => __( 'Texts of up to about 20 characters look best.', 'hexabuilder' ) ),
			'icon'   => array( 'type' => 'icon', 'label' => __( 'Icon in the middle', 'hexabuilder' ), 'default' => '', 'empty_label' => __( 'No icon', 'hexabuilder' ) ),
			'center' => array( 'type' => 'text', 'label' => __( 'Text in the middle', 'hexabuilder' ), 'default' => '100%' ),
			'color'  => array(
				'type'    => 'select',
				'label'   => __( 'Colour', 'hexabuilder' ),
				'default' => 'red',
				'options' => array(
					'red'     => __( 'Red ink', 'hexabuilder' ),
					'blue'    => __( 'Blue ink', 'hexabuilder' ),
					'green'   => __( 'Green ink', 'hexabuilder' ),
					'primary' => __( 'Primary colour', 'hexabuilder' ),
					'text'    => __( 'Text colour', 'hexabuilder' ),
				),
			),
			'size'   => array(
				'type'    => 'select',
				'label'   => __( 'Size', 'hexabuilder' ),
				'default' => 'm',
				'options' => array(
					's' => __( 'Small', 'hexabuilder' ),
					'm' => __( 'Medium', 'hexabuilder' ),
					'l' => __( 'Large', 'hexabuilder' ),
				),
			),
			'turn'   => array( 'type' => 'range', 'label' => __( 'Rotation', 'hexabuilder' ), 'default' => '-12', 'min' => -45, 'max' => 45, 'step' => 1, 'unit' => '°' ),
			'worn'   => array( 'type' => 'checkbox', 'label' => __( 'Worn ink', 'hexabuilder' ), 'default' => true ),
			'align'  => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'hexabuilder' ),
				'default' => 'left',
				'options' => array(
					'left'   => __( 'Left', 'hexabuilder' ),
					'center' => __( 'Center', 'hexabuilder' ),
					'right'  => __( 'Right', 'hexabuilder' ),
				),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$pick   = static fn( string $key, array $allowed ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $allowed[0];
		$top    = trim( (string) ( $data['top'] ?? '' ) );
		$bottom = trim( (string) ( $data['bottom'] ?? '' ) );
		$center = trim( (string) ( $data['center'] ?? '' ) );
		$icon   = (string) ( $data['icon'] ?? '' );
		$icon   = '' !== $icon ? Icons::svg( $icon, '', '' !== $center ? 40 : 60 ) : '';
		$name   = implode( ', ', array_filter( array( $top, $center, $bottom ), static fn( string $s ): bool => '' !== $s ) );
		if ( '' === $name && '' === $icon ) {
			return '';
		}
		$uid    = preg_replace( '/[^a-z0-9_-]/i', '', $class );
		$worn   = ! empty( $data['worn'] );
		$defs   = '';
		$inside = '<circle cx="100" cy="100" r="95" stroke-width="5"/><circle cx="100" cy="100" r="87" stroke-width="1.5"/>';
		if ( '' !== $top || '' !== $bottom ) {
			$inside .= '<circle cx="100" cy="100" r="56" stroke-width="1.5"/>';
		}
		$both = '' !== $top && '' !== $bottom;
		if ( '' !== $top ) {
			// Clockwise circle that starts at the bottom, so the middle of the path is at the top.
			$defs   .= '<path id="' . $uid . '-t" d="M100 166A66 66 0 0 1 100 34A66 66 0 0 1 100 166"/>';
			$inside .= self::arc( $top, $uid . '-t', 66, $both );
		}
		if ( '' !== $bottom ) {
			$defs   .= '<path id="' . $uid . '-b" d="M100 22A78 78 0 0 0 100 178A78 78 0 0 0 100 22"/>';
			$inside .= self::arc( $bottom, $uid . '-b', 78, $both );
		}
		if ( $both ) {
			$inside .= '<g class="hxb-stamp__ink"><circle cx="28.5" cy="100" r="3"/><circle cx="171.5" cy="100" r="3"/></g>';
		}
		$middle = '' !== $center ? min( '' !== $icon ? 22 : 34, 96 / ( 0.68 * max( 1, mb_strlen( $center ) ) ) ) : 0;
		if ( '' !== $icon ) {
			$inside .= '<g transform="translate(' . ( $middle > 0 ? '80 58' : '70 70' ) . ')">' . $icon . '</g>';
		}
		if ( $middle > 0 ) {
			$y       = ( '' !== $icon ? 118 : 100 ) + $middle * 0.35;
			$inside .= sprintf( '<text class="hxb-stamp__ink" x="100" y="%s" font-size="%s" text-anchor="middle">%s</text>', round( $y, 1 ), round( $middle, 1 ), esc_html( $center ) );
		}
		if ( $worn ) {
			$defs .= '<filter id="' . $uid . '-w" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".16" numOctaves="4" seed="7" result="n"/><feColorMatrix in="n" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 -8 5.6"/><feComposite in="SourceGraphic" operator="in"/></filter>';
		}
		return sprintf(
			'<div class="%s"><svg class="hxb-stamp__svg" viewBox="0 0 200 200"%s style="transform:rotate(%sdeg)"><defs>%s</defs><g%s>%s</g></svg></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-stamp', 'hxb-stamp--' . $pick( 'size', array( 'm', 's', 'l' ) ), 'hxb-stamp--' . $pick( 'color', array( 'red', 'blue', 'green', 'primary', 'text' ) ), 'left' !== $pick( 'align', array( 'left', 'center', 'right' ) ) ? 'hxb-align-' . $data['align'] : '', $class ) ),
			'' !== $name ? ' role="img" aria-label="' . esc_attr( $name ) . '"' : ' aria-hidden="true"',
			(int) max( -45, min( 45, (int) ( $data['turn'] ?? -12 ) ) ),
			$defs, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed shapes, IDs reduced to safe characters.
			$worn ? ' filter="url(#' . $uid . '-w)"' : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- reduced to safe characters above.
			$inside // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- texts escaped above, bundled icon.
		);
	}

	/** Text on an arc: smaller letters for a long text, so that it always fits in its part of the circle. */
	private static function arc( string $text, string $path, int $radius, bool $both ): string {
		$text = mb_strtoupper( $text );
		$room = deg2rad( $both ? 156 : 320 ) * $radius;
		$size = max( 6.5, min( 17, $room / ( 0.8 * mb_strlen( $text ) ) ) );
		return sprintf(
			'<text class="hxb-stamp__ink" font-size="%s" text-anchor="middle"><textPath href="#%s" startOffset="50%%"%s>%s</textPath></text>',
			round( $size, 1 ),
			esc_attr( $path ),
			mb_strlen( $text ) * 0.8 * $size > $room ? ' textLength="' . (int) $room . '" lengthAdjust="spacingAndGlyphs"' : '',
			esc_html( $text )
		);
	}
}
