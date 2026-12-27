<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Line or arrow between two elements of the page. A small script draws it from the places the elements have
 * on the screen, so it follows them when the layout changes (e.g. columns under one another on a phone).
 */
final class Connector extends Widget_Base {

	public function id(): string {
		return 'hxb/connector';
	}

	public function title(): string {
		return __( 'Connector', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'connector.css', 'js' => 'connector.js', 'editor_js' => true );
	}

	public function fields(): array {
		return array(
			'from'  => array( 'type' => 'node', 'label' => __( 'From element', 'hexabuilder' ), 'default' => '' ),
			'to'    => array( 'type' => 'node', 'label' => __( 'To element', 'hexabuilder' ), 'default' => '' ),
			'shape' => array(
				'type'    => 'select',
				'label'   => __( 'Shape', 'hexabuilder' ),
				'default' => 'curve',
				'options' => array(
					'curve'    => __( 'Curve', 'hexabuilder' ),
					'straight' => __( 'Straight line', 'hexabuilder' ),
					'elbow'    => __( 'Right angles', 'hexabuilder' ),
				),
			),
			'ends'  => array(
				'type'    => 'select',
				'label'   => __( 'Arrowheads', 'hexabuilder' ),
				'default' => 'end',
				'options' => array(
					'end'  => __( 'At the end', 'hexabuilder' ),
					'both' => __( 'At both ends', 'hexabuilder' ),
					'none' => __( 'None', 'hexabuilder' ),
				),
			),
			'line'  => array(
				'type'    => 'select',
				'label'   => __( 'Line', 'hexabuilder' ),
				'default' => 'solid',
				'options' => array(
					'solid'  => __( 'Solid line', 'hexabuilder' ),
					'dashed' => __( 'Dashed', 'hexabuilder' ),
					'dotted' => __( 'Dotted', 'hexabuilder' ),
				),
			),
			'width' => array(
				'type'    => 'select',
				'label'   => __( 'Thickness', 'hexabuilder' ),
				'default' => '2',
				'options' => array( '1' => '1 px', '2' => '2 px', '3' => '3 px', '4' => '4 px', '6' => '6 px' ),
			),
			'color' => array(
				'type'    => 'select',
				'label'   => __( 'Colour', 'hexabuilder' ),
				'default' => 'primary',
				'options' => array(
					'primary'   => __( 'Primary colour', 'hexabuilder' ),
					'secondary' => __( 'Secondary colour', 'hexabuilder' ),
					'text'      => __( 'Text colour', 'hexabuilder' ),
				),
			),
			'label' => array( 'type' => 'text', 'label' => __( 'Caption on the line (optional)', 'hexabuilder' ), 'default' => '' ),
		);
	}

	public function render( array $data, string $class ): string {
		$pick    = static fn( string $key, array $allowed ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $allowed[0];
		$node    = static fn( string $key ): string => 1 === preg_match( '/^[a-z0-9_]{1,24}$/', (string) ( $data[ $key ] ?? '' ) ) ? (string) $data[ $key ] : '';
		$from    = $node( 'from' );
		$to      = $node( 'to' );
		$preview = 'hxb-preview' === $class;
		if ( '' === $from || '' === $to || $from === $to ) {
			return $preview ? '<div class="hxb-w hxb-conn-empty">' . esc_html__( 'Connector: choose the two elements it joins in the properties.', 'hexabuilder' ) . '</div>' : '';
		}
		$label = trim( (string) ( $data['label'] ?? '' ) );
		return sprintf(
			'<div class="%s" data-from="%s" data-to="%s" data-shape="%s" data-ends="%s" style="--hxb-cw:%dpx"><svg class="hxb-conn__svg" width="1" height="1" aria-hidden="true" focusable="false"><path class="hxb-conn__line"/><path class="hxb-conn__head"/></svg>%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-conn', 'hxb-conn--' . $pick( 'line', array( 'solid', 'dashed', 'dotted' ) ), 'hxb-conn--c-' . $pick( 'color', array( 'primary', 'secondary', 'text' ) ), $class ) ),
			esc_attr( $from ),
			esc_attr( $to ),
			esc_attr( $pick( 'shape', array( 'curve', 'straight', 'elbow' ) ) ),
			esc_attr( $pick( 'ends', array( 'end', 'both', 'none' ) ) ),
			(int) $pick( 'width', array( '2', '1', '3', '4', '6' ) ),
			'' !== $label ? '<span class="hxb-conn__label">' . esc_html( $label ) . '</span>' : ''
		);
	}
}
