<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Card with a picture, a heading and text, optionally linked. */
final class Image_Box extends Widget_Base {

	private const RATIOS = array( 'orig', '1x1', '4x3', '3x2', '16x9', '3x4' );

	public function id(): string {
		return 'hxb/image-box';
	}

	public function title(): string {
		return __( 'Image box', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'image-box.css' );
	}

	public function fields(): array {
		return array(
			'image'    => array( 'type' => 'image', 'label' => __( 'Image', 'hexabuilder' ), 'default' => '' ),
			'alt'      => array( 'type' => 'text', 'label' => __( 'Alt text (empty = from the media library)', 'hexabuilder' ), 'default' => '' ),
			'title'    => array( 'type' => 'text', 'label' => __( 'Heading', 'hexabuilder' ), 'default' => '' ),
			'tag'      => array(
				'type'    => 'select',
				'label'   => __( 'Heading level', 'hexabuilder' ),
				'default' => 'h3',
				'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'p' => __( 'Paragraph', 'hexabuilder' ) ),
			),
			'text'     => array( 'type' => 'richtext', 'label' => __( 'Text', 'hexabuilder' ), 'default' => '' ),
			'url'      => array( 'type' => 'url', 'label' => __( 'Link (optional)', 'hexabuilder' ), 'default' => '' ),
			'new_tab'  => array( 'type' => 'checkbox', 'label' => __( 'Open in a new tab', 'hexabuilder' ), 'default' => false ),
			'position' => array(
				'type'    => 'select',
				'label'   => __( 'Image position', 'hexabuilder' ),
				'default' => 'top',
				'options' => array(
					'top'   => __( 'Above the text', 'hexabuilder' ),
					'left'  => __( 'Left', 'hexabuilder' ),
					'right' => __( 'Right', 'hexabuilder' ),
				),
			),
			'width'    => array(
				'type'    => 'select',
				'label'   => __( 'Image width', 'hexabuilder' ),
				'default' => '100',
				'options' => array( '25' => '25%', '33' => '33%', '50' => '50%', '66' => '66%', '100' => '100%' ),
			),
			'ratio'    => array(
				'type'    => 'select',
				'label'   => __( 'Shape', 'hexabuilder' ),
				'default' => 'orig',
				'options' => array(
					'orig' => __( 'Original', 'hexabuilder' ),
					'1x1'  => '1:1',
					'4x3'  => '4:3',
					'3x2'  => '3:2',
					'16x9' => '16:9',
					'3x4'  => __( '3:4 (portrait)', 'hexabuilder' ),
				),
			),
			'size'     => array(
				'type'    => 'select',
				'label'   => __( 'Image size', 'hexabuilder' ),
				'default' => 'large',
				'options' => array(
					'thumbnail' => __( 'Thumbnail', 'hexabuilder' ),
					'medium'    => __( 'Medium', 'hexabuilder' ),
					'large'     => __( 'Large', 'hexabuilder' ),
					'full'      => __( 'Full size', 'hexabuilder' ),
				),
			),
			'align'    => array(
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
		$pick  = static fn( string $key, array $allowed, string $default ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $default;
		$title = trim( (string) ( $data['title'] ?? '' ) );
		$text  = trim( (string) ( $data['text'] ?? '' ) );
		$url   = (string) ( $data['url'] ?? '' );
		$tab   = ! empty( $data['new_tab'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';
		$id    = absint( $data['image'] ?? 0 );
		$img   = '';
		if ( $id > 0 && wp_attachment_is_image( $id ) ) {
			$attr = array( 'class' => 'hxb-imgbox__img' );
			$alt  = trim( (string) ( $data['alt'] ?? '' ) );
			if ( '' !== $alt ) {
				$attr['alt'] = $alt;
			}
			$img = wp_get_attachment_image( $id, $pick( 'size', array( 'thumbnail', 'medium', 'large', 'full' ), 'large' ), false, $attr );
		} elseif ( 'hxb-preview' === $class ) {
			$img = '<svg class="hxb-imgbox__img" viewBox="0 0 640 360" preserveAspectRatio="xMidYMid slice" style="background:#e2e8f0" role="img" aria-label="' . esc_attr__( 'Sample image - choose an image in the properties', 'hexabuilder' ) . '"><path d="M0 300l170-130 120 90 110-80 240 150v30H0z" fill="#cbd5e1"/><circle cx="470" cy="100" r="34" fill="#cbd5e1"/></svg>';
		}
		if ( '' === $img && '' === $title && '' === $text ) {
			return '';
		}
		if ( '' !== $img ) {
			if ( '' !== $url ) {
				// With a heading the picture repeats its link, so keyboard and screen reader users meet the link once.
				$img = '<a href="' . esc_url( $url ) . '"' . $tab . ( '' !== $title ? ' tabindex="-1" aria-hidden="true"' : '' ) . '>' . $img . '</a>';
			}
			$img = '<div class="hxb-imgbox__media">' . $img . '</div>';
		}
		$tag  = $pick( 'tag', array( 'h2', 'h3', 'h4', 'h5', 'p' ), 'h3' );
		$body = '';
		if ( '' !== $title ) {
			$body .= '<' . $tag . ' class="hxb-imgbox__title">' . ( '' !== $url ? '<a href="' . esc_url( $url ) . '"' . $tab . '>' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '</' . $tag . '>';
		}
		if ( '' !== $text ) {
			$body .= '<div class="hxb-imgbox__text">' . wpautop( wp_kses_post( $text ) ) . '</div>';
		}
		$width = $pick( 'width', array( '25', '33', '50', '66', '100' ), '100' );
		$side  = $pick( 'position', array( 'top', 'left', 'right' ), 'top' );
		if ( 'top' !== $side && '100' === $width ) {
			$width = '33'; // Beside the text the picture needs to leave room for it.
		}
		return sprintf(
			'<div class="%s" style="--hxb-ibw:%d%%">%s%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-imgbox', 'hxb-imgbox--' . $side, 'hxb-imgbox--r' . $pick( 'ratio', self::RATIOS, 'orig' ), 'center' === ( $data['align'] ?? '' ) ? 'hxb-align-center' : '', $class ) ),
			(int) $width,
			$img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup, link escaped above.
			'' !== $body ? '<div class="hxb-imgbox__body">' . $body . '</div>' : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
