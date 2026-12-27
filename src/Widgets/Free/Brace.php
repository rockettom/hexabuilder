<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Brace with a caption for everything that stands next to it. It has no elements of its own: it grows with
 * the row (or column) it is put in, so it always embraces the neighbouring container. Plain HTML and CSS.
 */
final class Brace extends Widget_Base {

	public function id(): string {
		return 'hxb/brace';
	}

	public function title(): string {
		return __( 'Brace', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'brace.css' );
	}

	public function fields(): array {
		return array(
			'text'  => array( 'type' => 'text', 'label' => __( 'Caption', 'hexabuilder' ), 'default' => __( 'All in one price', 'hexabuilder' ) ),
			'note'  => array( 'type' => 'textarea', 'label' => __( 'Smaller text (optional)', 'hexabuilder' ), 'default' => '' ),
			'side'  => array(
				'type'    => 'select',
				'label'   => __( 'Where the brace stands', 'hexabuilder' ),
				'default' => 'right',
				'options' => array(
					'right'  => __( 'To the right of the elements', 'hexabuilder' ),
					'left'   => __( 'To the left of the elements', 'hexabuilder' ),
					'bottom' => __( 'Under the elements', 'hexabuilder' ),
					'top'    => __( 'Above the elements', 'hexabuilder' ),
				),
				'hint'    => __( 'Put the brace in a row next to a container, or in a column under or above it. It takes the height or width of that container.', 'hexabuilder' ),
			),
			'shape' => array(
				'type'    => 'select',
				'label'   => __( 'Shape', 'hexabuilder' ),
				'default' => 'curly',
				'options' => array(
					'curly'  => __( 'Curly brace', 'hexabuilder' ),
					'square' => __( 'Square bracket', 'hexabuilder' ),
				),
			),
			'width' => array(
				'type'    => 'select',
				'label'   => __( 'Thickness', 'hexabuilder' ),
				'default' => '3',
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
		);
	}

	public function render( array $data, string $class ): string {
		$pick = static fn( string $key, array $allowed ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $allowed[0];
		$text = trim( (string) ( $data['text'] ?? '' ) );
		$note = trim( (string) ( $data['note'] ?? '' ) );
		$side = $pick( 'side', array( 'right', 'left', 'bottom', 'top' ) );
		$body = ( '' !== $text ? '<p class="hxb-brace__text">' . esc_html( $text ) . '</p>' : '' ) . ( '' !== $note ? '<p class="hxb-brace__note">' . nl2br( esc_html( $note ) ) . '</p>' : '' );
		return sprintf(
			'<div class="%s" style="--hxb-bt:%dpx"><span class="hxb-brace__sign" aria-hidden="true"><i></i><i></i></span>%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-brace', 'hxb-brace--' . ( in_array( $side, array( 'right', 'left' ), true ) ? 'v' : 'h' ), 'hxb-brace--' . $side, 'hxb-brace--' . $pick( 'shape', array( 'curly', 'square' ) ), 'hxb-brace--c-' . $pick( 'color', array( 'primary', 'secondary', 'text' ) ), $class ) ),
			(int) $pick( 'width', array( '3', '1', '2', '4', '6' ) ),
			'' !== $body ? '<div class="hxb-brace__body">' . $body . '</div>' : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
