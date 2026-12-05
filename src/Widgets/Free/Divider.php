<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Horizontal rule. */
final class Divider extends Widget_Base {

	public function id(): string {
		return 'hxb/divider';
	}

	public function title(): string {
		return __( 'Divider', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'divider.css' );
	}

	public function fields(): array {
		return array(
			'line'   => array(
				'type'    => 'select',
				'label'   => __( 'Line', 'hexabuilder' ),
				'default' => 'solid',
				'options' => array(
					'solid'  => __( 'Solid', 'hexabuilder' ),
					'dashed' => __( 'Dashed', 'hexabuilder' ),
					'dotted' => __( 'Dotted', 'hexabuilder' ),
				),
			),
			'weight' => array(
				'type'    => 'select',
				'label'   => __( 'Thickness', 'hexabuilder' ),
				'default' => '1',
				'options' => array(
					'1' => '1 px',
					'2' => '2 px',
					'4' => '4 px',
				),
			),
			'width'  => array(
				'type'    => 'select',
				'label'   => __( 'Width', 'hexabuilder' ),
				'default' => 'full',
				'options' => array(
					'full'   => __( 'Full', 'hexabuilder' ),
					'medium' => __( 'Medium', 'hexabuilder' ),
					'short'  => __( 'Short', 'hexabuilder' ),
				),
			),
			'color'  => array(
				'type'    => 'select',
				'label'   => __( 'Colour', 'hexabuilder' ),
				'default' => 'muted',
				'options' => array(
					'muted'     => __( 'Muted', 'hexabuilder' ),
					'primary'   => __( 'Primary', 'hexabuilder' ),
					'secondary' => __( 'Secondary', 'hexabuilder' ),
				),
			),
			'align'  => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'hexabuilder' ),
				'default' => 'center',
				'options' => array(
					'left'   => __( 'Left', 'hexabuilder' ),
					'center' => __( 'Center', 'hexabuilder' ),
					'right'  => __( 'Right', 'hexabuilder' ),
				),
			),
		);
	}

	public function render( array $data, string $class ): string {
		return sprintf(
			'<hr class="%s">',
			esc_attr(
				$this->classes(
					'hxb-w',
					'hxb-divider',
					'hxb-divider--' . $data['line'],
					'hxb-divider--w' . $data['weight'],
					'hxb-divider--' . $data['width'],
					'hxb-divider--c-' . $data['color'],
					'hxb-divider--a-' . $data['align'],
					$class
				)
			)
		);
	}
}
