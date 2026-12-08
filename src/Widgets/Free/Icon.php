<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Icons;
use HexaBuilder\Widgets\Widget_Base;

/** A single icon, optionally in a circle or square and linked. */
final class Icon extends Widget_Base {

	public function id(): string {
		return 'hxb/icon';
	}

	public function title(): string {
		return __( 'Icon', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'icon.css' );
	}

	public function fields(): array {
		return array(
			'icon'  => array( 'type' => 'select', 'label' => __( 'Icon', 'hexabuilder' ), 'default' => 'star', 'options' => Icons::options() ),
			'size'  => array(
				'type'    => 'select',
				'label'   => __( 'Size', 'hexabuilder' ),
				'default' => 'm',
				'options' => array( 's' => __( 'Small', 'hexabuilder' ), 'm' => __( 'Medium', 'hexabuilder' ), 'l' => __( 'Large', 'hexabuilder' ), 'xl' => __( 'Very large', 'hexabuilder' ) ),
			),
			'style' => array(
				'type'    => 'select',
				'label'   => __( 'Style', 'hexabuilder' ),
				'default' => 'plain',
				'options' => array( 'plain' => __( 'Icon only', 'hexabuilder' ), 'circle' => __( 'Circle', 'hexabuilder' ), 'square' => __( 'Rounded square', 'hexabuilder' ) ),
			),
			'color' => array(
				'type'    => 'select',
				'label'   => __( 'Colour', 'hexabuilder' ),
				'default' => 'primary',
				'options' => array( 'primary' => __( 'Primary colour', 'hexabuilder' ), 'secondary' => __( 'Secondary colour', 'hexabuilder' ), 'text' => __( 'Text colour', 'hexabuilder' ) ),
			),
			'url'   => array( 'type' => 'url', 'label' => __( 'Link (optional)', 'hexabuilder' ), 'default' => '' ),
			'label' => array( 'type' => 'text', 'label' => __( 'Description for screen readers (needed with a link)', 'hexabuilder' ), 'default' => '' ),
			'align' => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'hexabuilder' ),
				'default' => 'left',
				'options' => array( 'left' => __( 'Left', 'hexabuilder' ), 'center' => __( 'Center', 'hexabuilder' ), 'right' => __( 'Right', 'hexabuilder' ) ),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$key = (string) ( $data['icon'] ?? 'star' );
		if ( ! Icons::has( $key ) ) {
			return '';
		}
		$size  = in_array( $data['size'] ?? 'm', array( 's', 'm', 'l', 'xl' ), true ) ? $data['size'] : 'm';
		$style = in_array( $data['style'] ?? 'plain', array( 'plain', 'circle', 'square' ), true ) ? $data['style'] : 'plain';
		$color = in_array( $data['color'] ?? 'primary', array( 'primary', 'secondary', 'text' ), true ) ? $data['color'] : 'primary';
		$align = in_array( $data['align'] ?? 'left', array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left';
		$label = trim( (string) ( $data['label'] ?? '' ) );
		$url   = trim( (string) ( $data['url'] ?? '' ) );
		$icon  = Icons::svg( $key, 'hxb-icon__svg', 24 );
		$inner = '' !== $url
			? '<a class="hxb-icon__box" href="' . esc_url( $url ) . '"' . ( '' !== $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>' . $icon . '</a>'
			: '<span class="hxb-icon__box"' . ( '' !== $label ? ' role="img" aria-label="' . esc_attr( $label ) . '"' : '' ) . '>' . $icon . '</span>';
		return sprintf(
			'<div class="%s">%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-icon', 'hxb-icon--' . $size, 'hxb-icon--' . $style, 'hxb-icon--' . $color, 'hxb-icon--a-' . $align, $class ) ),
			$inner // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above; SVG from Icons.
		);
	}
}
