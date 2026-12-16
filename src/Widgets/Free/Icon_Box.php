<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Icons;
use HexaBuilder\Widgets\Widget_Base;

/** Feature card: icon, heading and text. */
final class Icon_Box extends Widget_Base {

	public function id(): string {
		return 'hexa/icon-box';
	}

	public function title(): string {
		return __( 'Icon box', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'icon-box.css' );
	}

	public function fields(): array {
		return array(
			'icon'    => array( 'type' => 'icon', 'label' => __( 'Icon', 'hexabuilder' ), 'default' => 'star', 'empty_label' => __( 'No icon', 'hexabuilder' ) ),
			'title'   => array( 'type' => 'text', 'label' => __( 'Heading', 'hexabuilder' ), 'default' => '' ),
			'text'    => array( 'type' => 'richtext', 'label' => __( 'Text', 'hexabuilder' ), 'default' => '' ),
			'url'     => array( 'type' => 'url', 'label' => __( 'Link (optional)', 'hexabuilder' ), 'default' => '' ),
			'align'   => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'hexabuilder' ),
				'default' => 'left',
				'options' => array(
					'left'   => __( 'Left', 'hexabuilder' ),
					'center' => __( 'Center', 'hexabuilder' ),
				),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$title = (string) ( $data['title'] ?? '' );
		$text  = (string) ( $data['text'] ?? '' );
		if ( '' === $title && '' === $text ) {
			return '';
		}
		$icon    = Icons::svg( (string) ( $data['icon'] ?? '' ), 'hxb-ibox__icon', 40, '1.8' );
		$url     = (string) ( $data['url'] ?? '' );
		$heading = '' !== $title ? '<h3 class="hxb-ibox__title">' . ( '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '</h3>' : '';
		$align   = 'center' === ( $data['align'] ?? '' ) ? 'hxb-align-center' : '';

		return sprintf(
			'<div class="%s">%s%s%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-ibox', $align, $class ) ),
			$icon, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup, attribute escaped.
			$heading, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			'' !== $text ? '<div class="hxb-ibox__text">' . wpautop( wp_kses_post( $text ) ) . '</div>' : ''
		);
	}
}
