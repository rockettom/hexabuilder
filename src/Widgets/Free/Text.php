<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

final class Text extends Widget_Base {

	public function id(): string {
		return 'hxb/text';
	}

	public function title(): string {
		return __( 'Text', 'hexabuilder' );
	}

	public function preview_mode(): string {
		return 'client';
	}

	public function fields(): array {
		return array(
			'content' => array(
				'type'         => 'richtext',
				'label'        => __( 'Content', 'hexabuilder' ),
				'default'      => '',
				'translatable' => true,
			),
			'align'   => array(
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
		$content = (string) ( $data['content'] ?? '' );
		if ( '' === trim( $content ) ) {
			return '';
		}
		$align = in_array( $data['align'] ?? 'left', array( 'center', 'right' ), true ) ? 'hxb-align-' . $data['align'] : '';

		// Content was sanitized with wp_kses_post() in sanitize(); filter again as defence in depth.
		return sprintf(
			'<div class="%s">%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-text', $align, $class ) ),
			wpautop( wp_kses_post( $content ) )
		);
	}
}
