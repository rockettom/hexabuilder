<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** One photo divided into panels with gaps between them, like a picture made of several canvases. Plain HTML and CSS. */
final class Split_Image extends Widget_Base {

	/** Panels of the layouts: left, top, width and height as parts of the whole. */
	private const LAYOUTS = array(
		'c3' => array( array( 0, 0, 1 / 3, 1 ), array( 1 / 3, 0, 1 / 3, 1 ), array( 2 / 3, 0, 1 / 3, 1 ) ),
		'c4' => array( array( 0, 0, .25, 1 ), array( .25, 0, .25, 1 ), array( .5, 0, .25, 1 ), array( .75, 0, .25, 1 ) ),
		'c5' => array( array( 0, 0, .2, 1 ), array( .2, 0, .2, 1 ), array( .4, 0, .2, 1 ), array( .6, 0, .2, 1 ), array( .8, 0, .2, 1 ) ),
		'g4' => array( array( 0, 0, .5, .5 ), array( .5, 0, .5, .5 ), array( 0, .5, .5, .5 ), array( .5, .5, .5, .5 ) ),
		'g6' => array( array( 0, 0, 1 / 3, .5 ), array( 1 / 3, 0, 1 / 3, .5 ), array( 2 / 3, 0, 1 / 3, .5 ), array( 0, .5, 1 / 3, .5 ), array( 1 / 3, .5, 1 / 3, .5 ), array( 2 / 3, .5, 1 / 3, .5 ) ),
		'mo' => array( array( 0, 0, .25, .6 ), array( 0, .6, .25, .4 ), array( .25, 0, .5, 1 ), array( .75, 0, .25, .4 ), array( .75, .4, .25, .6 ) ),
	);

	public function id(): string {
		return 'hxb/split-image';
	}

	public function title(): string {
		return __( 'Photo in parts', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'split-image.css' );
	}

	public function fields(): array {
		return array(
			'image'  => array( 'type' => 'image', 'label' => __( 'Image', 'hexabuilder' ), 'default' => '' ),
			'alt'    => array( 'type' => 'text', 'label' => __( 'Alt text (empty = from the media library)', 'hexabuilder' ), 'default' => '' ),
			'layout' => array(
				'type'    => 'select',
				'label'   => __( 'Parts', 'hexabuilder' ),
				'default' => 'c3',
				'options' => array(
					'c3' => __( '3 strips', 'hexabuilder' ),
					'c4' => __( '4 strips', 'hexabuilder' ),
					'c5' => __( '5 strips', 'hexabuilder' ),
					'g4' => __( '4 rectangles (2 × 2)', 'hexabuilder' ),
					'g6' => __( '6 rectangles (3 × 2)', 'hexabuilder' ),
					'mo' => __( 'Different sizes', 'hexabuilder' ),
				),
			),
			'edge'   => array(
				'type'    => 'select',
				'label'   => __( 'Height of the strips', 'hexabuilder' ),
				'default' => 'even',
				'options' => array(
					'even'   => __( 'All the same', 'hexabuilder' ),
					'middle' => __( 'The middle one is the tallest', 'hexabuilder' ),
					'zigzag' => __( 'Alternately higher and lower', 'hexabuilder' ),
				),
				'hint'    => __( 'Applies to strips only.', 'hexabuilder' ),
			),
			'ratio'  => array(
				'type'    => 'select',
				'label'   => __( 'Shape', 'hexabuilder' ),
				'default' => 'orig',
				'options' => array(
					'orig' => __( 'Original', 'hexabuilder' ),
					'1x1'  => '1:1',
					'4x3'  => '4:3',
					'3x2'  => '3:2',
					'16x9' => '16:9',
					'21x9' => '21:9',
				),
			),
			'gap'    => array( 'type' => 'range', 'label' => __( 'Gap between the parts', 'hexabuilder' ), 'default' => '14', 'min' => 2, 'max' => 40, 'step' => 1, 'unit' => 'px' ),
			'radius' => array( 'type' => 'range', 'label' => __( 'Rounded corners', 'hexabuilder' ), 'default' => '6', 'min' => 0, 'max' => 60, 'step' => 1, 'unit' => 'px' ),
			'shadow' => array( 'type' => 'checkbox', 'label' => __( 'Shadow', 'hexabuilder' ), 'default' => false ),
			'size'   => array(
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
		$pick = static fn( string $key, array $allowed ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $allowed[0];
		$id   = absint( $data['image'] ?? 0 );
		$w    = 3;
		$h    = 2;
		if ( $id > 0 && wp_attachment_is_image( $id ) ) {
			$size = $pick( 'size', array( 'large', 'medium', 'full' ) );
			$src  = wp_get_attachment_image_src( $id, $size );
			if ( is_array( $src ) && $src[1] > 0 && $src[2] > 0 ) {
				$w = (int) $src[1];
				$h = (int) $src[2];
			}
			$alt   = trim( (string) ( $data['alt'] ?? '' ) );
			$first = wp_get_attachment_image( $id, $size, false, array( 'class' => 'hxb-split__img' ) + ( '' !== $alt ? array( 'alt' => $alt ) : array() ) );
			$other = wp_get_attachment_image( $id, $size, false, array( 'class' => 'hxb-split__img', 'alt' => '' ) );
		} elseif ( 'hxb-preview' === $class ) {
			$other = '<svg class="hxb-split__img" viewBox="0 0 640 427" preserveAspectRatio="xMidYMid slice" style="background:#e2e8f0" aria-hidden="true"><path d="M0 340l170-150 120 100 130-110 220 160v87H0z" fill="#94a3b8"/><circle cx="470" cy="100" r="40" fill="#94a3b8"/></svg>';
			$first = $other;
		} else {
			return '';
		}
		$ratio = $pick( 'ratio', array( 'orig', '1x1', '4x3', '3x2', '16x9', '21x9' ) );
		if ( 'orig' !== $ratio ) {
			list( $w, $h ) = array_map( 'intval', explode( 'x', $ratio ) );
		}
		$layout = $pick( 'layout', array_keys( self::LAYOUTS ) );
		$edge   = str_starts_with( $layout, 'c' ) ? $pick( 'edge', array( 'even', 'middle', 'zigzag' ) ) : 'even';
		$panels = self::LAYOUTS[ $layout ];
		$mid    = (float) ( ( count( $panels ) - 1 ) / 2 );
		$html   = '';
		foreach ( $panels as $n => $p ) {
			// Lower strips show a smaller part of the photo, so the picture still runs through all of them.
			if ( 'middle' === $edge ) {
				$cut = .16 * ( abs( $n - $mid ) - ( $mid === floor( $mid ) ? 0 : .5 ) ) / max( 1, floor( $mid ) );
				$p   = array( $p[0], $cut, $p[2], 1 - 2 * $cut );
			} elseif ( 'zigzag' === $edge ) {
				$p = array( $p[0], $n % 2 ? .1 : 0, $p[2], .9 );
			}
			$html .= sprintf( '<span class="hxb-split__part" style="--x:%s;--y:%s;--w:%s;--h:%s">%s</span>', self::num( $p[0] ), self::num( $p[1] ), self::num( $p[2] ), self::num( $p[3] ), 0 === $n ? $first : $other );
		}
		return sprintf(
			'<div class="%s" style="--hxb-sg:%dpx;--hxb-sr:%dpx"><div class="hxb-split__box" style="aspect-ratio:%d/%d">%s</div></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-split', ! empty( $data['shadow'] ) ? 'hxb-split--shadow' : '', $class ) ),
			max( 2, min( 40, (int) ( $data['gap'] ?? 14 ) ) ),
			max( 0, min( 60, (int) ( $data['radius'] ?? 6 ) ) ),
			$w,
			$h,
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup or fixed sample, numbers only.
		);
	}

	/** Number for CSS, always with a dot. */
	private static function num( float $n ): string {
		return rtrim( rtrim( number_format( $n, 5, '.', '' ), '0' ), '.' );
	}
}
