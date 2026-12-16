<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Animated numbers: count up from 0 when they scroll into view. The final value is in the HTML
 * (search engines, no JavaScript, "reduce motion").
 */
final class Counter extends Widget_Base {

	public function id(): string {
		return 'hexa/counter';
	}

	public function title(): string {
		return __( 'Animated numbers', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'counter.css', 'js' => 'counter.js' );
	}

	public function fields(): array {
		return array(
			'items'    => array(
				'type'        => 'repeater',
				'label'       => __( 'Numbers', 'hexabuilder' ),
				'max_items'   => 8,
				'default'     => array(
					array( 'number' => '250', 'prefix' => '', 'suffix' => '+', 'label' => __( 'Projects', 'hexabuilder' ) ),
					array( 'number' => '98', 'prefix' => '', 'suffix' => '%', 'label' => __( 'Happy clients', 'hexabuilder' ) ),
					array( 'number' => '12', 'prefix' => '', 'suffix' => '', 'label' => __( 'Years', 'hexabuilder' ) ),
				),
				'item_fields' => array(
					'number' => array( 'type' => 'text', 'label' => __( 'Number (e.g. 1250 or 4.8)', 'hexabuilder' ), 'default' => '' ),
					'prefix' => array( 'type' => 'text', 'label' => __( 'Before the number (e.g. $)', 'hexabuilder' ), 'default' => '' ),
					'suffix' => array( 'type' => 'text', 'label' => __( 'After the number (e.g. + or %)', 'hexabuilder' ), 'default' => '' ),
					'label'  => array( 'type' => 'text', 'label' => __( 'Caption', 'hexabuilder' ), 'default' => '' ),
				),
			),
			'columns'  => array(
				'type'    => 'select',
				'label'   => __( 'Columns', 'hexabuilder' ),
				'default' => '3',
				'options' => array( '2' => '2', '3' => '3', '4' => '4' ),
			),
			'duration' => array(
				'type'    => 'select',
				'label'   => __( 'Counting time', 'hexabuilder' ),
				'default' => '2',
				'options' => array( '1' => '1 s', '2' => '2 s', '3' => '3 s' ),
			),
		);
	}

	/** @return array{0:float,1:int}|null value and decimals, or null when the text is not a number */
	public static function parse( string $raw ): ?array {
		$raw = str_replace( array( ' ', "\u{00A0}" ), '', trim( $raw ) );
		if ( 1 !== preg_match( '/^(\d{1,12})(?:[.,](\d{1,2}))?$/', $raw, $m ) ) {
			return null;
		}
		$dec = isset( $m[2] ) ? strlen( $m[2] ) : 0;
		return array( (float) ( $m[1] . ( $dec ? '.' . $m[2] : '' ) ), $dec );
	}

	public function render( array $data, string $class ): string {
		$html = '';
		foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$raw   = (string) ( $item['number'] ?? '' );
			$label = trim( (string) ( $item['label'] ?? '' ) );
			$num   = self::parse( $raw );
			if ( null === $num && '' === trim( $raw ) && '' === $label ) {
				continue;
			}
			$value = null === $num
				? '<span class="hxb-counter__val">' . esc_html( trim( $raw ) ) . '</span>'
				: sprintf( '<span class="hxb-counter__val" data-to="%s" data-dec="%d">%s</span>', esc_attr( (string) $num[0] ), $num[1], esc_html( number_format_i18n( $num[0], $num[1] ) ) );
			$html .= '<div class="hxb-counter__item"><span class="hxb-counter__num">'
				. ( '' !== trim( (string) ( $item['prefix'] ?? '' ) ) ? '<span class="hxb-counter__fix">' . esc_html( trim( (string) $item['prefix'] ) ) . '</span>' : '' )
				. $value
				. ( '' !== trim( (string) ( $item['suffix'] ?? '' ) ) ? '<span class="hxb-counter__fix">' . esc_html( trim( (string) $item['suffix'] ) ) . '</span>' : '' )
				. '</span>' . ( '' !== $label ? '<span class="hxb-counter__label">' . esc_html( $label ) . '</span>' : '' ) . '</div>';
		}
		if ( '' === $html ) {
			return '';
		}
		$cols = in_array( (string) ( $data['columns'] ?? '3' ), array( '2', '3', '4' ), true ) ? (int) $data['columns'] : 3;
		$dur  = in_array( (string) ( $data['duration'] ?? '2' ), array( '1', '2', '3' ), true ) ? (int) $data['duration'] : 2;
		return sprintf(
			'<div class="%s" style="--hxb-counter-cols:%d" data-duration="%d">%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-counter', $class ) ),
			$cols,
			$dur * 1000,
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
