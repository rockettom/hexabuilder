<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Slider / carousel of image slides with optional caption and button.
 * Works without JavaScript (horizontal swipe with scroll-snap); the script adds arrows, dots,
 * keyboard control and autoplay with a pause button. Autoplay is off for "reduce motion".
 */
final class Slider extends Widget_Base {

	private const MAX = 12;

	public function id(): string {
		return 'hexa/slider';
	}

	public function title(): string {
		return __( 'Slider', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'slider.css', 'js' => 'slider.js' );
	}

	public function fields(): array {
		return array(
			'slides'   => array(
				'type'        => 'repeater',
				'label'       => __( 'Slides', 'hexabuilder' ),
				'max_items'   => self::MAX,
				'default'     => array(
					array( 'image' => '', 'title' => '', 'text' => '', 'btn_text' => '', 'btn_url' => '' ),
				),
				'item_fields' => array(
					'image'    => array( 'type' => 'image', 'label' => __( 'Image', 'hexabuilder' ), 'default' => '' ),
					'title'    => array( 'type' => 'text', 'label' => __( 'Heading', 'hexabuilder' ), 'default' => '' ),
					'text'     => array( 'type' => 'textarea', 'label' => __( 'Text', 'hexabuilder' ), 'default' => '' ),
					'btn_text' => array( 'type' => 'text', 'label' => __( 'Button label', 'hexabuilder' ), 'default' => '' ),
					'btn_url'  => array( 'type' => 'url', 'label' => __( 'Button link', 'hexabuilder' ), 'default' => '' ),
				),
			),
			'label'    => array( 'type' => 'text', 'label' => __( 'Name for screen readers', 'hexabuilder' ), 'default' => '' ),
			'ratio'    => array(
				'type'    => 'select',
				'label'   => __( 'Shape', 'hexabuilder' ),
				'default' => '16x9',
				'options' => array( '21x9' => '21:9', '16x9' => '16:9', '4x3' => '4:3', '1x1' => '1:1' ),
			),
			'autoplay' => array(
				'type'    => 'select',
				'label'   => __( 'Autoplay', 'hexabuilder' ),
				'default' => '0',
				'options' => array(
					'0'  => __( 'Off', 'hexabuilder' ),
					'4'  => __( 'Every 4 s', 'hexabuilder' ),
					'6'  => __( 'Every 6 s', 'hexabuilder' ),
					'9'  => __( 'Every 9 s', 'hexabuilder' ),
				),
			),
			'h1'       => array( 'type' => 'checkbox', 'label' => __( 'First heading is the main heading of the page (H1)', 'hexabuilder' ), 'default' => false ),
			'overlay'  => array( 'type' => 'checkbox', 'label' => __( 'Darken images under the text', 'hexabuilder' ), 'default' => true ),
			'align'    => array(
				'type'    => 'select',
				'label'   => __( 'Text position', 'hexabuilder' ),
				'default' => 'left',
				'options' => array( 'left' => __( 'Left', 'hexabuilder' ), 'center' => __( 'Center', 'hexabuilder' ) ),
			),
		);
	}

	private function sample(): string {
		return '<div class="hxb-w hxb-slider hxb-slider--r16x9 hxb-slider--sample"><div class="hxb-slider__track"><div class="hxb-slider__slide"><div class="hxb-slider__caption"><p class="hxb-slider__title">' . esc_html__( 'Add slides with images in the properties', 'hexabuilder' ) . '</p></div></div></div></div>';
	}

	public function render( array $data, string $class ): string {
		$slides = array();
		foreach ( (array) ( $data['slides'] ?? array() ) as $s ) {
			if ( ! is_array( $s ) ) {
				continue;
			}
			$img = absint( $s['image'] ?? 0 );
			$img = ( $img > 0 && wp_attachment_is_image( $img ) ) ? $img : 0;
			if ( ! $img && '' === trim( (string) ( $s['title'] ?? '' ) ) && '' === trim( (string) ( $s['text'] ?? '' ) ) ) {
				continue;
			}
			$slides[] = array( $img, $s );
		}
		if ( ! $slides ) {
			return 'hxb-preview' === $class ? $this->sample() : '';
		}
		$slides = array_slice( $slides, 0, self::MAX );
		$count  = count( $slides );
		$ratio  = in_array( $data['ratio'] ?? '16x9', array( '21x9', '16x9', '4x3', '1x1' ), true ) ? $data['ratio'] : '16x9';
		$auto   = in_array( (string) ( $data['autoplay'] ?? '0' ), array( '4', '6', '9' ), true ) ? (int) $data['autoplay'] : 0;
		$align  = 'center' === ( $data['align'] ?? 'left' ) ? 'center' : 'left';
		$label  = trim( (string) ( $data['label'] ?? '' ) );

		$html = '';
		foreach ( $slides as $i => $pair ) {
			list( $img, $s ) = $pair;
			$title   = trim( (string) ( $s['title'] ?? '' ) );
			$text    = trim( (string) ( $s['text'] ?? '' ) );
			$btn     = trim( (string) ( $s['btn_text'] ?? '' ) );
			$caption = '';
			$tag     = 0 === $i && ! empty( $data['h1'] ) ? 'h1' : 'p';
			if ( '' !== $title || '' !== $text || '' !== $btn ) {
				$caption = '<div class="hxb-slider__caption">'
					. ( '' !== $title ? '<' . $tag . ' class="hxb-slider__title">' . esc_html( $title ) . '</' . $tag . '>' : '' )
					. ( '' !== $text ? '<p class="hxb-slider__text">' . esc_html( $text ) . '</p>' : '' )
					. ( '' !== $btn ? '<a class="hxb-slider__btn" href="' . esc_url( '' !== (string) ( $s['btn_url'] ?? '' ) ? (string) $s['btn_url'] : '#' ) . '"' . ( $i > 0 ? ' tabindex="-1"' : '' ) . '>' . esc_html( $btn ) . '</a>' : '' )
					. '</div>';
			}
			$image = $img ? wp_get_attachment_image( $img, 'full', false, array( 'class' => 'hxb-slider__img', 'loading' => 0 === $i ? 'eager' : 'lazy', 'sizes' => '100vw' ) ) : '';
			$html .= sprintf(
				'<div class="hxb-slider__slide%s" role="group" aria-roledescription="%s" aria-label="%s">%s%s</div>',
				'' !== $caption ? ' has-caption' : '',
				esc_attr__( 'slide', 'hexabuilder' ),
				/* translators: 1: slide number, 2: number of slides */
				esc_attr( sprintf( __( '%1$d of %2$d', 'hexabuilder' ), $i + 1, $count ) ),
				$image, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
				$caption // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			);
		}

		return sprintf(
			'<div class="%1$s" role="region" aria-roledescription="%2$s"%3$s data-autoplay="%4$d" data-l-prev="%5$s" data-l-next="%6$s" data-l-goto="%7$s" data-l-pause="%8$s" data-l-play="%9$s"><div class="hxb-slider__track" tabindex="0">%10$s</div></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-slider', 'hxb-slider--r' . $ratio, 'hxb-slider--' . $align, ! empty( $data['overlay'] ) ? 'hxb-slider--overlay' : '', $class ) ),
			esc_attr__( 'carousel', 'hexabuilder' ),
			'' !== $label ? ' aria-label="' . esc_attr( $label ) . '"' : '',
			$count > 1 ? $auto * 1000 : 0,
			esc_attr__( 'Previous slide', 'hexabuilder' ),
			esc_attr__( 'Next slide', 'hexabuilder' ),
			/* translators: %d: slide number */
			esc_attr__( 'Go to slide %d', 'hexabuilder' ),
			esc_attr__( 'Pause slides', 'hexabuilder' ),
			esc_attr__( 'Play slides', 'hexabuilder' ),
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
