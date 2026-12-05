<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Pull quote with an optional author. */
final class Quote extends Widget_Base {

	public function id(): string {
		return 'hxb/quote';
	}

	public function title(): string {
		return __( 'Quote', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'quote.css' );
	}

	public function fields(): array {
		return array(
			'text'   => array( 'type' => 'richtext', 'label' => __( 'Quote', 'hexabuilder' ), 'default' => '', 'translatable' => true ),
			'author' => array( 'type' => 'text', 'label' => __( 'Author', 'hexabuilder' ), 'default' => '', 'translatable' => true ),
			'align'  => array(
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
		$text = trim( (string) ( $data['text'] ?? '' ) );
		if ( '' === $text ) {
			return '';
		}
		$author = trim( (string) ( $data['author'] ?? '' ) );
		$align  = 'center' === ( $data['align'] ?? '' ) ? 'hxb-align-center' : '';
		return sprintf(
			'<blockquote class="%s"><div class="hxb-quote__text">%s</div>%s</blockquote>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-quote', $align, $class ) ),
			wpautop( wp_kses_post( $text ) ),
			'' !== $author ? '<footer class="hxb-quote__author">' . esc_html( $author ) . '</footer>' : ''
		);
	}
}
