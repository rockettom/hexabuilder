<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Row of big numbers with captions (e.g. "120 | Projects"). */
final class Stats extends Widget_Base {

	public function id(): string {
		return 'hxb/stats';
	}

	public function title(): string {
		return __( 'Numbers', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'stats.css' );
	}

	public function fields(): array {
		return array(
			'items'   => array(
				'type'        => 'repeater',
				'label'       => __( 'Items', 'hexabuilder' ),
				'max_items'   => 12,
				'default'     => array(
					array( 'number' => '100+', 'label' => __( 'Projects', 'hexabuilder' ) ),
					array( 'number' => '24/7', 'label' => __( 'Support', 'hexabuilder' ) ),
					array( 'number' => '10', 'label' => __( 'Years', 'hexabuilder' ) ),
				),
				'item_fields' => array(
					'number' => array( 'type' => 'text', 'label' => __( 'Number', 'hexabuilder' ), 'default' => '' ),
					'label'  => array( 'type' => 'text', 'label' => __( 'Caption', 'hexabuilder' ), 'default' => '' ),
				),
			),
			'columns' => array(
				'type'    => 'select',
				'label'   => __( 'Columns', 'hexabuilder' ),
				'default' => '3',
				'options' => array( '2' => '2', '3' => '3', '4' => '4', '6' => '6' ),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$html = '';
		foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$num   = trim( (string) ( $item['number'] ?? '' ) );
			$label = trim( (string) ( $item['label'] ?? '' ) );
			if ( '' === $num && '' === $label ) {
				continue;
			}
			$html .= '<div class="hxb-stats__item"><span class="hxb-stats__num">' . esc_html( $num ) . '</span><span class="hxb-stats__label">' . esc_html( $label ) . '</span></div>';
		}
		if ( '' === $html ) {
			return '';
		}
		$cols = in_array( (string) ( $data['columns'] ?? '3' ), array( '2', '3', '4', '6' ), true ) ? (int) $data['columns'] : 3;
		return sprintf(
			'<div class="%s" style="--hxb-stats-cols:%d">%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-stats', $class ) ),
			$cols,
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
