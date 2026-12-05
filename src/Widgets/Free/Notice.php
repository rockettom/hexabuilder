<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Highlighted note: information, success, warning or error. */
final class Notice extends Widget_Base {

	private const TYPES = array( 'info', 'success', 'warning', 'error' );

	public function id(): string {
		return 'hxb/notice';
	}

	public function title(): string {
		return __( 'Notice', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'notice.css' );
	}

	public function fields(): array {
		return array(
			'type'  => array(
				'type'    => 'select',
				'label'   => __( 'Type', 'hexabuilder' ),
				'default' => 'info',
				'options' => array(
					'info'    => __( 'Information', 'hexabuilder' ),
					'success' => __( 'Success', 'hexabuilder' ),
					'warning' => __( 'Warning', 'hexabuilder' ),
					'error'   => __( 'Error', 'hexabuilder' ),
				),
			),
			'title' => array( 'type' => 'text', 'label' => __( 'Heading', 'hexabuilder' ), 'default' => '', 'translatable' => true ),
			'text'  => array( 'type' => 'richtext', 'label' => __( 'Text', 'hexabuilder' ), 'default' => '', 'translatable' => true ),
		);
	}

	public function render( array $data, string $class ): string {
		$title = trim( (string) ( $data['title'] ?? '' ) );
		$text  = trim( (string) ( $data['text'] ?? '' ) );
		if ( '' === $title && '' === trim( wp_strip_all_tags( $text ) ) ) {
			return '';
		}
		$type = in_array( $data['type'] ?? 'info', self::TYPES, true ) ? (string) $data['type'] : 'info';
		return sprintf(
			'<div class="%s" role="note">%s%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-notice', 'hxb-notice--' . $type, $class ) ),
			'' !== $title ? '<p class="hxb-notice__title">' . esc_html( $title ) . '</p>' : '',
			'' !== $text ? '<div class="hxb-notice__text">' . wpautop( wp_kses_post( $text ) ) . '</div>' : ''
		);
	}
}
