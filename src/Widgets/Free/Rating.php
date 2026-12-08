<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Star rating (e.g. 4.5 / 5) with an optional caption. SVG, no script. */
final class Rating extends Widget_Base {

	private const STAR = 'M12 2.8l2.8 5.7 6.3.9-4.6 4.4 1.1 6.2L12 17.1 6.4 20l1.1-6.2L2.9 9.4l6.3-.9z';

	public function id(): string {
		return 'hxb/rating';
	}

	public function title(): string {
		return __( 'Star rating', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'rating.css' );
	}

	public function fields(): array {
		$values = array();
		// Keys always carry one decimal ("4.5", "5.0") so the editor keeps this order (JS sorts integer-like keys first).
		for ( $v = 50; $v >= 0; $v -= 5 ) {
			$values[ number_format( $v / 10, 1, '.', '' ) ] = rtrim( rtrim( number_format( $v / 10, 1, '.', '' ), '0' ), '.' );
		}
		return array(
			'value'   => array( 'type' => 'select', 'label' => __( 'Rating (out of 5)', 'hexabuilder' ), 'default' => '5.0', 'options' => $values ),
			'caption' => array( 'type' => 'text', 'label' => __( 'Caption (e.g. 4.8 / 5 from 120 reviews)', 'hexabuilder' ), 'default' => '' ),
			'size'    => array(
				'type'    => 'select',
				'label'   => __( 'Size', 'hexabuilder' ),
				'default' => 'm',
				'options' => array( 's' => __( 'Small', 'hexabuilder' ), 'm' => __( 'Medium', 'hexabuilder' ), 'l' => __( 'Large', 'hexabuilder' ) ),
			),
			'color'   => array(
				'type'    => 'select',
				'label'   => __( 'Star colour', 'hexabuilder' ),
				'default' => 'gold',
				'options' => array( 'gold' => __( 'Gold', 'hexabuilder' ), 'primary' => __( 'Primary colour', 'hexabuilder' ), 'text' => __( 'Text colour', 'hexabuilder' ) ),
			),
			'align'   => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'hexabuilder' ),
				'default' => 'left',
				'options' => array( 'left' => __( 'Left', 'hexabuilder' ), 'center' => __( 'Center', 'hexabuilder' ), 'right' => __( 'Right', 'hexabuilder' ) ),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$value = max( 0.0, min( 5.0, round( (float) ( $data['value'] ?? 5 ) * 2 ) / 2 ) );
		$row   = str_repeat( '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="' . self::STAR . '"/></svg>', 5 );
		$label = sprintf(
			/* translators: %s: rating value */
			__( 'Rated %s out of 5', 'hexabuilder' ),
			number_format_i18n( $value, floor( $value ) === $value ? 0 : 1 )
		);
		$caption = trim( (string) ( $data['caption'] ?? '' ) );
		$size    = in_array( $data['size'] ?? 'm', array( 's', 'm', 'l' ), true ) ? $data['size'] : 'm';
		$color   = in_array( $data['color'] ?? 'gold', array( 'gold', 'primary', 'text' ), true ) ? $data['color'] : 'gold';
		$align   = in_array( $data['align'] ?? 'left', array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left';
		return sprintf(
			'<div class="%s"><span class="hxb-rating__stars" role="img" aria-label="%s" style="--hxb-rate:%s%%"><span class="hxb-rating__row">%s</span><span class="hxb-rating__fill" aria-hidden="true">%s</span></span>%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-rating', 'hxb-rating--' . $size, 'hxb-rating--' . $color, 'hxb-rating--a-' . $align, $class ) ),
			esc_attr( $label ),
			esc_attr( (string) ( $value * 20 ) ),
			$row, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- constant markup.
			$row, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- constant markup.
			'' !== $caption ? '<span class="hxb-rating__caption">' . esc_html( $caption ) . '</span>' : ''
		);
	}
}
