<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

final class Button extends Widget_Base {

	public function id(): string {
		return 'hxb/button';
	}

	public function title(): string {
		return __( 'Button', 'hexabuilder' );
	}

	public function preview_mode(): string {
		return 'client';
	}

	public function assets(): array {
		return array( 'css' => 'button.css' );
	}

	public function fields(): array {
		return array(
			'text'    => array(
				'type'         => 'text',
				'label'        => __( 'Label', 'hexabuilder' ),
				'default'      => '',
				'translatable' => true,
			),
			'url'     => array(
				'type'    => 'url',
				'label'   => __( 'Link', 'hexabuilder' ),
				'default' => '',
			),
			'style'   => array(
				'type'    => 'select',
				'label'   => __( 'Style', 'hexabuilder' ),
				'default' => 'primary',
				'options' => array(
					'primary'   => __( 'Primary', 'hexabuilder' ),
					'secondary' => __( 'Secondary', 'hexabuilder' ),
					'outline'   => __( 'Outline', 'hexabuilder' ),
					'theme'     => __( 'Theme button', 'hexabuilder' ),
				),
			),
			'size'    => array(
				'type'    => 'select',
				'label'   => __( 'Size', 'hexabuilder' ),
				'default' => 'm',
				'options' => array(
					's' => __( 'Small', 'hexabuilder' ),
					'm' => __( 'Medium', 'hexabuilder' ),
					'l' => __( 'Large', 'hexabuilder' ),
				),
			),
			'new_tab' => array(
				'type'    => 'checkbox',
				'label'   => __( 'Open in a new tab', 'hexabuilder' ),
				'default' => false,
			),
		);
	}

	public function render( array $data, string $class ): string {
		$text = (string) ( $data['text'] ?? '' );
		if ( '' === $text ) {
			return '';
		}
		$style = in_array( $data['style'] ?? 'primary', array( 'primary', 'secondary', 'outline', 'theme' ), true ) ? $data['style'] : 'primary';
		$size  = in_array( $data['size'] ?? 'm', array( 's', 'm', 'l' ), true ) ? $data['size'] : 'm';
		$url   = (string) ( $data['url'] ?? '' );
		$tab   = ! empty( $data['new_tab'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';

		return sprintf(
			'<a class="%s" href="%s"%s>%s</a>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-btn', 'hxb-btn--' . $style, 'hxb-btn--' . $size, 'theme' === $style ? 'wp-element-button button' : '', $class ) ),
			esc_url( '' !== $url ? $url : '#' ),
			$tab,
			esc_html( $text )
		);
	}
}
