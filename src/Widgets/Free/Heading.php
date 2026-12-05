<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

final class Heading extends Widget_Base {

	public function id(): string {
		return 'hxb/heading';
	}

	public function title(): string {
		return __( 'Heading', 'hexabuilder' );
	}

	public function preview_mode(): string {
		return 'client';
	}

	public function fields(): array {
		return array(
			'text'  => array(
				'type'         => 'text',
				'label'        => __( 'Text', 'hexabuilder' ),
				'default'      => '',
				'translatable' => true,
			),
			'tag'   => array(
				'type'    => 'select',
				'label'   => __( 'HTML tag', 'hexabuilder' ),
				'default' => 'h2',
				'options' => array(
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'h5' => 'H5',
					'h6' => 'H6',
				),
			),
			'align' => array(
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
		$text = (string) ( $data['text'] ?? '' );
		if ( '' === $text ) {
			return '';
		}
		$tag   = in_array( $data['tag'] ?? 'h2', array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ? $data['tag'] : 'h2';
		$align = in_array( $data['align'] ?? 'left', array( 'center', 'right' ), true ) ? 'hxb-align-' . $data['align'] : '';

		return sprintf(
			'<%1$s class="%2$s">%3$s</%1$s>',
			$tag,
			esc_attr( $this->classes( 'hxb-w', 'hxb-heading', $align, $class ) ),
			esc_html( $text )
		);
	}
}
