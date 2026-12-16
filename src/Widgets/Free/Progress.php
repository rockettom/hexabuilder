<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Progress bars (skills, goals): label + percentage as text, the bar itself is decorative.
 * Optional fill animation when scrolled into view (full bars without JavaScript or with "reduce motion").
 */
final class Progress extends Widget_Base {

	public function id(): string {
		return 'hexa/progress';
	}

	public function title(): string {
		return __( 'Progress bars', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'progress.css', 'js' => 'progress.js' );
	}

	public function fields(): array {
		return array(
			'items'   => array(
				'type'        => 'repeater',
				'label'       => __( 'Bars', 'hexabuilder' ),
				'max_items'   => 12,
				'default'     => array(
					array( 'label' => __( 'Design', 'hexabuilder' ), 'value' => '90' ),
					array( 'label' => __( 'Development', 'hexabuilder' ), 'value' => '75' ),
					array( 'label' => __( 'Marketing', 'hexabuilder' ), 'value' => '60' ),
				),
				'item_fields' => array(
					'label' => array( 'type' => 'text', 'label' => __( 'Label', 'hexabuilder' ), 'default' => '' ),
					'value' => array( 'type' => 'text', 'label' => __( 'Percent (0-100)', 'hexabuilder' ), 'default' => '50' ),
				),
			),
			'show'    => array( 'type' => 'checkbox', 'label' => __( 'Show the percentage', 'hexabuilder' ), 'default' => true ),
			'animate' => array( 'type' => 'checkbox', 'label' => __( 'Fill when scrolled into view', 'hexabuilder' ), 'default' => true ),
			'height'  => array(
				'type'    => 'select',
				'label'   => __( 'Bar height', 'hexabuilder' ),
				'default' => 'm',
				'options' => array( 's' => __( 'Small', 'hexabuilder' ), 'm' => __( 'Medium', 'hexabuilder' ), 'l' => __( 'Large', 'hexabuilder' ) ),
			),
			'color'   => array(
				'type'    => 'select',
				'label'   => __( 'Colour', 'hexabuilder' ),
				'default' => 'primary',
				'options' => array( 'primary' => __( 'Primary colour', 'hexabuilder' ), 'secondary' => __( 'Secondary colour', 'hexabuilder' ), 'text' => __( 'Text colour', 'hexabuilder' ) ),
			),
		);
	}

	public static function percent( string $raw ): int {
		return max( 0, min( 100, (int) round( (float) str_replace( array( ',', '%', ' ' ), array( '.', '', '' ), $raw ) ) ) );
	}

	public function render( array $data, string $class ): string {
		$show = ! empty( $data['show'] );
		$html = '';
		foreach ( (array) ( $data['items'] ?? array() ) as $it ) {
			$label = is_array( $it ) ? trim( (string) ( $it['label'] ?? '' ) ) : '';
			if ( '' === $label ) {
				continue;
			}
			$pct   = self::percent( (string) ( $it['value'] ?? '0' ) );
			$val   = sprintf( /* translators: %d: percentage */ __( '%d%%', 'hexabuilder' ), $pct );
			$html .= '<div class="hxb-progress__item"><p class="hxb-progress__head"><span class="hxb-progress__label">' . esc_html( $label ) . '</span>'
				. ( $show ? ' <span class="hxb-progress__val">' . esc_html( $val ) . '</span>' : '<span class="hxb-sr">: ' . esc_html( $val ) . '</span>' )
				. '</p><div class="hxb-progress__track" aria-hidden="true"><span class="hxb-progress__bar" style="width:' . $pct . '%"></span></div></div>';
		}
		if ( '' === $html ) {
			return '';
		}
		$h = in_array( $data['height'] ?? 'm', array( 's', 'm', 'l' ), true ) ? $data['height'] : 'm';
		$c = in_array( $data['color'] ?? 'primary', array( 'primary', 'secondary', 'text' ), true ) ? $data['color'] : 'primary';
		return '<div class="' . esc_attr( $this->classes( 'hxb-w', 'hxb-progress', 'hxb-progress--' . $h, 'hxb-progress--' . $c, $class ) ) . '"' . ( ! empty( $data['animate'] ) ? ' data-animate="1"' : '' ) . '>' . $html . '</div>';
	}
}
