<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Text that flows along the edge of a cut-out picture or of a circle, a slanted cut and so on. Plain HTML and CSS. */
final class Text_Wrap extends Widget_Base {

	public function id(): string {
		return 'hxb/text-wrap';
	}

	public function title(): string {
		return __( 'Text around a shape', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'text-wrap.css' );
	}

	public function fields(): array {
		return array(
			'image'   => array( 'type' => 'image', 'label' => __( 'Image', 'hexabuilder' ), 'default' => '' ),
			'alt'     => array( 'type' => 'text', 'label' => __( 'Alt text (empty = from the media library)', 'hexabuilder' ), 'default' => '' ),
			'shape'   => array(
				'type'    => 'select',
				'label'   => __( 'The text follows', 'hexabuilder' ),
				'default' => 'circle',
				'options' => array(
					'image'   => __( 'The edge of a cut-out picture (PNG or WebP with a transparent background)', 'hexabuilder' ),
					'circle'  => __( 'A circle', 'hexabuilder' ),
					'ellipse' => __( 'An oval', 'hexabuilder' ),
					'slant'   => __( 'A slanted cut', 'hexabuilder' ),
					'diamond' => __( 'A diamond', 'hexabuilder' ),
				),
			),
			'side'    => array(
				'type'    => 'select',
				'label'   => __( 'Place of the picture', 'hexabuilder' ),
				'default' => 'left',
				'options' => array(
					'left'  => __( 'Left', 'hexabuilder' ),
					'right' => __( 'Right', 'hexabuilder' ),
				),
			),
			'width'   => array( 'type' => 'range', 'label' => __( 'Width of the picture', 'hexabuilder' ), 'default' => '40', 'min' => 15, 'max' => 70, 'step' => 1, 'unit' => '%' ),
			'space'   => array( 'type' => 'range', 'label' => __( 'Space between the picture and the text', 'hexabuilder' ), 'default' => '20', 'min' => 0, 'max' => 60, 'step' => 2, 'unit' => 'px' ),
			'content' => array( 'type' => 'richtext', 'label' => __( 'Text', 'hexabuilder' ), 'default' => '<p>' . str_repeat( __( 'Write a longer text here, so that it can flow along the edge of the picture.', 'hexabuilder' ) . ' ', 7 ) . '</p>' ),
			'size'    => array(
				'type'    => 'select',
				'label'   => __( 'Image size', 'hexabuilder' ),
				'default' => 'large',
				'options' => array(
					'medium' => __( 'Medium', 'hexabuilder' ),
					'large'  => __( 'Large', 'hexabuilder' ),
					'full'   => __( 'Full size', 'hexabuilder' ),
				),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$pick  = static fn( string $key, array $allowed ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $allowed[0];
		$id    = absint( $data['image'] ?? 0 );
		$shape = $pick( 'shape', array( 'circle', 'image', 'ellipse', 'slant', 'diamond' ) );
		$text  = trim( (string) ( $data['content'] ?? '' ) );
		$style = '';
		$img   = '';
		if ( $id > 0 && wp_attachment_is_image( $id ) ) {
			$size = $pick( 'size', array( 'large', 'medium', 'full' ) );
			$alt  = trim( (string) ( $data['alt'] ?? '' ) );
			$url = 'image' === $shape ? (string) wp_get_attachment_image_url( $id, $size ) : '';
			if ( '' !== $url ) {
				$style = ';shape-outside:url(\'' . preg_replace( '/^https?:/i', '', esc_url( $url ) ) . '\')';
			}
			$img = wp_get_attachment_image( $id, $size, false, array( 'class' => 'hxb-twrap__img' ) + ( '' !== $alt ? array( 'alt' => $alt ) : array() ) );
		} elseif ( 'hxb-preview' === $class ) {
			$img = '<svg class="hxb-twrap__img" viewBox="0 0 400 400" preserveAspectRatio="xMidYMid slice" style="background:#cbd5e1" role="img" aria-label="' . esc_attr__( 'Sample image - choose an image in the properties', 'hexabuilder' ) . '"><path d="M0 300l110-100 80 70 90-80 120 110v100H0z" fill="#94a3b8"/><circle cx="270" cy="110" r="34" fill="#94a3b8"/></svg>';
		}
		if ( '' === $img . $text ) {
			return '';
		}
		return sprintf(
			'<div class="%s">%s<div class="hxb-twrap__text">%s</div></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-twrap', 'hxb-twrap--' . $shape, 'hxb-twrap--' . $pick( 'side', array( 'left', 'right' ) ), $class ) ),
			'' !== $img ? '<div class="hxb-twrap__pic" style="' . esc_attr( 'width:' . max( 15, min( 70, (int) ( $data['width'] ?? 40 ) ) ) . '%;--hxb-ts:' . max( 0, min( 60, (int) ( $data['space'] ?? 20 ) ) ) . 'px' . $style ) . '">' . $img . '</div>' : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup or fixed sample.
			wp_kses_post( wpautop( $text ) )
		);
	}
}
