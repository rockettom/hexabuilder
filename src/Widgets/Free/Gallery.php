<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Grid of images from the media library, with an optional lightbox (small script, no library). */
final class Gallery extends Widget_Base {

	private const MAX = 60;

	public function id(): string {
		return 'hxb/gallery';
	}

	public function title(): string {
		return __( 'Gallery', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'gallery.css', 'js' => 'gallery.js' );
	}

	public function fields(): array {
		$cols = array( '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' );
		return array(
			'images'         => array(
				'type'    => 'gallery',
				'label'   => __( 'Images', 'hexabuilder' ),
				'default' => '',
			),
			'columns'        => array(
				'type'    => 'select',
				'label'   => __( 'Columns', 'hexabuilder' ),
				'default' => '3',
				'options' => $cols,
			),
			'columns_tablet' => array(
				'type'    => 'select',
				'label'   => __( 'Columns on tablet', 'hexabuilder' ),
				'default' => '2',
				'options' => $cols,
			),
			'columns_mobile' => array(
				'type'    => 'select',
				'label'   => __( 'Columns on mobile', 'hexabuilder' ),
				'default' => '2',
				'options' => array_slice( $cols, 0, 3, true ),
			),
			'gap'            => array(
				'type'    => 'select',
				'label'   => __( 'Spacing', 'hexabuilder' ),
				'default' => 's',
				'options' => array(
					'0' => __( 'None', 'hexabuilder' ),
					's' => __( 'Small', 'hexabuilder' ),
					'm' => __( 'Medium', 'hexabuilder' ),
					'l' => __( 'Large', 'hexabuilder' ),
				),
			),
			'ratio'          => array(
				'type'    => 'select',
				'label'   => __( 'Shape', 'hexabuilder' ),
				'default' => '1x1',
				'options' => array(
					'orig' => __( 'Original', 'hexabuilder' ),
					'1x1'  => '1:1',
					'4x3'  => '4:3',
					'3x2'  => '3:2',
					'16x9' => '16:9',
					'3x4'  => __( '3:4 (portrait)', 'hexabuilder' ),
				),
			),
			'size'           => array(
				'type'    => 'select',
				'label'   => __( 'Image size', 'hexabuilder' ),
				'default' => 'medium',
				'options' => array(
					'thumbnail' => __( 'Thumbnail', 'hexabuilder' ),
					'medium'    => __( 'Medium', 'hexabuilder' ),
					'large'     => __( 'Large', 'hexabuilder' ),
				),
			),
			'link'           => array(
				'type'    => 'select',
				'label'   => __( 'On click', 'hexabuilder' ),
				'default' => 'lightbox',
				'options' => array(
					'lightbox' => __( 'Open in a lightbox', 'hexabuilder' ),
					'file'     => __( 'Open the image file', 'hexabuilder' ),
					'none'     => __( 'Nothing', 'hexabuilder' ),
				),
			),
			'captions'       => array(
				'type'    => 'checkbox',
				'label'   => __( 'Show captions (from the media library)', 'hexabuilder' ),
				'default' => false,
			),
		);
	}

	/** @return array<int,int> */
	public static function ids( string $value ): array {
		$ids = array();
		foreach ( explode( ',', $value ) as $part ) {
			$id = absint( trim( $part ) );
			if ( $id > 0 ) {
				$ids[ $id ] = $id;
			}
		}
		return array_slice( array_values( $ids ), 0, self::MAX );
	}

	public function sanitize( array $data ): array {
		$clean           = parent::sanitize( $data );
		$clean['images'] = implode( ',', self::ids( (string) $clean['images'] ) );
		return $clean;
	}

	private function placeholder(): string {
		$cell = '<span class="hxb-gallery__item"><svg viewBox="0 0 4 3" style="display:block;width:100%;height:auto;background:#e2e8f0" aria-hidden="true"></svg></span>';
		return '<div class="hxb-w hxb-gallery hxb-gallery--sample" style="--hxb-gc:3;--hxb-gt:3;--hxb-gm:3" role="img" aria-label="' . esc_attr__( 'Sample gallery - choose images in the properties', 'hexabuilder' ) . '">' . str_repeat( $cell, 3 ) . '</div>';
	}

	public function render( array $data, string $class ): string {
		$ids = array_values(
			array_filter(
				self::ids( (string) ( $data['images'] ?? '' ) ),
				static fn( int $id ): bool => 'attachment' === get_post_type( $id ) && wp_attachment_is_image( $id )
			)
		);
		if ( ! $ids ) {
			return 'hxb-preview' === $class ? $this->placeholder() : '';
		}
		$col   = static fn( $v, int $max, int $def ): int => min( $max, max( 1, (int) ( $v ?: $def ) ) );
		$c     = $col( $data['columns'] ?? 3, 6, 3 );
		$ct    = $col( $data['columns_tablet'] ?? 2, 6, 2 );
		$cm    = $col( $data['columns_mobile'] ?? 2, 3, 2 );
		$gap   = in_array( $data['gap'] ?? 's', array( '0', 's', 'm', 'l' ), true ) ? $data['gap'] : 's';
		$ratio = in_array( $data['ratio'] ?? '1x1', array( 'orig', '1x1', '4x3', '3x2', '16x9', '3x4' ), true ) ? $data['ratio'] : '1x1';
		$size  = in_array( $data['size'] ?? 'medium', array( 'thumbnail', 'medium', 'large' ), true ) ? $data['size'] : 'medium';
		$link  = in_array( $data['link'] ?? 'lightbox', array( 'lightbox', 'file', 'none' ), true ) ? $data['link'] : 'lightbox';
		$caps  = ! empty( $data['captions'] );

		$items = '';
		foreach ( $ids as $id ) {
			$img     = wp_get_attachment_image( $id, $size, false, array( 'class' => 'hxb-gallery__img', 'loading' => 'lazy' ) );
			$caption = $caps ? trim( (string) wp_get_attachment_caption( $id ) ) : '';
			if ( 'none' !== $link ) {
				$full = (string) wp_get_attachment_image_url( $id, 'full' );
				$alt  = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
				$img  = sprintf(
					'<a href="%s"%s>%s</a>',
					esc_url( $full ),
					'lightbox' === $link ? ' data-hxb-lb data-hxb-alt="' . esc_attr( $alt ) . '" data-hxb-caption="' . esc_attr( (string) wp_get_attachment_caption( $id ) ) . '"' : '',
					$img
				);
			}
			$items .= '<figure class="hxb-gallery__item">' . $img . ( '' !== $caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : '' ) . '</figure>';
		}

		return sprintf(
			'<div class="%s" style="--hxb-gc:%d;--hxb-gt:%d;--hxb-gm:%d"%s>%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-gallery', 'hxb-gallery--g' . $gap, 'hxb-gallery--r' . $ratio, $class ) ),
			$c,
			$ct,
			$cm,
			'lightbox' === $link ? ' data-hxb-lightbox data-hxb-label="' . esc_attr__( 'Image viewer', 'hexabuilder' ) . '" data-hxb-close="' . esc_attr__( 'Close', 'hexabuilder' ) . '" data-hxb-prev="' . esc_attr__( 'Previous image', 'hexabuilder' ) . '" data-hxb-next="' . esc_attr__( 'Next image', 'hexabuilder' ) . '"' : '',
			$items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup and escaped parts.
		);
	}
}
