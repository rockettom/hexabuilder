<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Carousel of pictures, several side by side. Works without JavaScript (horizontal swipe with scroll-snap);
 * the script adds arrows, dots, keyboard control and autoplay with a pause button, which is off for "reduce motion".
 * The lightbox is the one of the Gallery.
 */
final class Carousel extends Widget_Base {

	public function id(): string {
		return 'hxb/carousel';
	}

	public function title(): string {
		return __( 'Image carousel', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'carousel.css', 'js' => 'carousel.js', 'uses' => array( 'hxb/gallery' ) );
	}

	public function fields(): array {
		$count = array( '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' );
		return array(
			'images'          => array( 'type' => 'gallery', 'label' => __( 'Images', 'hexabuilder' ), 'default' => '' ),
			'visible'         => array( 'type' => 'select', 'label' => __( 'Images side by side', 'hexabuilder' ), 'default' => '3', 'options' => $count ),
			'visible_tablet'  => array( 'type' => 'select', 'label' => __( 'Side by side on tablet', 'hexabuilder' ), 'default' => '2', 'options' => $count ),
			'visible_mobile'  => array( 'type' => 'select', 'label' => __( 'Side by side on mobile', 'hexabuilder' ), 'default' => '1', 'options' => array_slice( $count, 0, 3, true ) ),
			'gap'             => array(
				'type'    => 'select',
				'label'   => __( 'Spacing', 'hexabuilder' ),
				'default' => 'm',
				'options' => array(
					'0' => __( 'None', 'hexabuilder' ),
					's' => __( 'Small', 'hexabuilder' ),
					'm' => __( 'Medium', 'hexabuilder' ),
					'l' => __( 'Large', 'hexabuilder' ),
				),
			),
			'ratio'           => array(
				'type'    => 'select',
				'label'   => __( 'Shape', 'hexabuilder' ),
				'default' => '4x3',
				'options' => array(
					'orig' => __( 'Original', 'hexabuilder' ),
					'1x1'  => '1:1',
					'4x3'  => '4:3',
					'3x2'  => '3:2',
					'16x9' => '16:9',
					'3x4'  => __( '3:4 (portrait)', 'hexabuilder' ),
				),
			),
			'size'            => array(
				'type'    => 'select',
				'label'   => __( 'Image size', 'hexabuilder' ),
				'default' => 'large',
				'options' => array(
					'medium' => __( 'Medium', 'hexabuilder' ),
					'large'  => __( 'Large', 'hexabuilder' ),
					'full'   => __( 'Full size', 'hexabuilder' ),
				),
			),
			'link'            => array(
				'type'    => 'select',
				'label'   => __( 'On click', 'hexabuilder' ),
				'default' => 'lightbox',
				'options' => array(
					'lightbox' => __( 'Open in a lightbox', 'hexabuilder' ),
					'file'     => __( 'Open the image file', 'hexabuilder' ),
					'none'     => __( 'Nothing', 'hexabuilder' ),
				),
			),
			'captions'        => array( 'type' => 'checkbox', 'label' => __( 'Show captions (from the media library)', 'hexabuilder' ), 'default' => false ),
			'autoplay'        => array(
				'type'    => 'select',
				'label'   => __( 'Autoplay', 'hexabuilder' ),
				'default' => '0',
				'options' => array(
					'0' => __( 'Off', 'hexabuilder' ),
					'4' => __( 'Every 4 s', 'hexabuilder' ),
					'6' => __( 'Every 6 s', 'hexabuilder' ),
					'9' => __( 'Every 9 s', 'hexabuilder' ),
				),
			),
			'label'           => array( 'type' => 'text', 'label' => __( 'Name for screen readers', 'hexabuilder' ), 'default' => '' ),
		);
	}

	public function sanitize( array $data ): array {
		$clean           = parent::sanitize( $data );
		$clean['images'] = implode( ',', Gallery::ids( (string) $clean['images'] ) );
		return $clean;
	}

	public function render( array $data, string $class ): string {
		$pick  = static fn( string $key, array $allowed, string $default ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $default;
		$ids   = array_values( array_filter( Gallery::ids( (string) ( $data['images'] ?? '' ) ), static fn( int $id ): bool => wp_attachment_is_image( $id ) ) );
		$count = count( $ids );
		$size  = $pick( 'size', array( 'medium', 'large', 'full' ), 'large' );
		$link  = $pick( 'link', array( 'lightbox', 'file', 'none' ), 'lightbox' );
		$slots = array( '1', '2', '3', '4', '5', '6' );
		$wide  = (int) $pick( 'visible', $slots, '3' );
		$mid   = (int) $pick( 'visible_tablet', $slots, '2' );
		$small = (int) $pick( 'visible_mobile', array( '1', '2', '3' ), '1' );
		$html  = '';

		foreach ( $ids as $n => $id ) {
			$caption = trim( (string) wp_get_attachment_caption( $id ) );
			$img     = wp_get_attachment_image(
				$id,
				$size,
				false,
				array(
					'class'   => 'hxb-car__img',
					'loading' => 'lazy',
					'sizes'   => sprintf( '(max-width:768px) %dvw, (max-width:1024px) %dvw, %dvw', ceil( 100 / $small ), ceil( 100 / $mid ), ceil( 100 / $wide ) ),
				)
			);
			if ( 'none' !== $link ) {
				$alt = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
				$img = sprintf(
					'<a href="%s"%s%s>%s</a>',
					esc_url( (string) wp_get_attachment_image_url( $id, 'full' ) ),
					/* translators: 1: slide number, 2: number of slides */
					'' === trim( $alt ) ? ' aria-label="' . esc_attr( sprintf( __( '%1$d of %2$d', 'hexabuilder' ), $n + 1, $count ) ) . '"' : '',
					'lightbox' === $link ? ' data-hxb-lb data-hxb-alt="' . esc_attr( $alt ) . '" data-hxb-caption="' . esc_attr( $caption ) . '"' : '',
					$img
				);
			}
			$html .= sprintf(
				'<figure class="hxb-car__slide" role="group" aria-roledescription="%s" aria-label="%s">%s%s</figure>',
				esc_attr__( 'slide', 'hexabuilder' ),
				/* translators: 1: slide number, 2: number of slides */
				esc_attr( sprintf( __( '%1$d of %2$d', 'hexabuilder' ), $n + 1, $count ) ),
				$img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup, link escaped above.
				! empty( $data['captions'] ) && '' !== $caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : ''
			);
		}
		if ( '' === $html ) {
			if ( 'hxb-preview' !== $class ) {
				return '';
			}
			$html = str_repeat( '<div class="hxb-car__slide"><svg viewBox="0 0 4 3" style="display:block;width:100%;height:auto;background:#e2e8f0" role="img" aria-label="' . esc_attr__( 'Sample gallery - choose images in the properties', 'hexabuilder' ) . '"></svg></div>', $wide );
		}

		$label = trim( (string) ( $data['label'] ?? '' ) );
		$attrs = array(
			'data-autoplay' => (string) ( 1000 * (int) $pick( 'autoplay', array( '4', '6', '9' ), '0' ) ),
			'data-l-prev'   => __( 'Previous images', 'hexabuilder' ),
			'data-l-next'   => __( 'Next images', 'hexabuilder' ),
			/* translators: %d: number of a group of images */
			'data-l-goto'   => __( 'Go to group %d', 'hexabuilder' ),
			'data-l-pause'  => __( 'Pause slides', 'hexabuilder' ),
			'data-l-play'   => __( 'Play slides', 'hexabuilder' ),
		);
		if ( 'lightbox' === $link ) {
			$attrs += array(
				'data-hxb-lightbox' => '1',
				'data-hxb-label'    => __( 'Image viewer', 'hexabuilder' ),
				'data-hxb-close'    => __( 'Close', 'hexabuilder' ),
				'data-hxb-prev'     => __( 'Previous image', 'hexabuilder' ),
				'data-hxb-next'     => __( 'Next image', 'hexabuilder' ),
			);
		}
		$extra = '';
		foreach ( $attrs as $name => $value ) {
			$extra .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		return sprintf(
			'<div class="%s" style="--hxb-cn:%d;--hxb-ct:%d;--hxb-cm:%d" role="region" aria-roledescription="%s" aria-label="%s"%s><div class="hxb-car__track" tabindex="0">%s</div></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-car', 'hxb-car--g' . $pick( 'gap', array( '0', 's', 'm', 'l' ), 'm' ), 'hxb-car--r' . $pick( 'ratio', array( 'orig', '1x1', '4x3', '3x2', '16x9', '3x4' ), '4x3' ), $class ) ),
			$wide,
			$mid,
			$small,
			esc_attr__( 'carousel', 'hexabuilder' ),
			esc_attr( '' !== $label ? $label : __( 'Images', 'hexabuilder' ) ),
			$extra, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
