<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Photo as a paper print: with a torn edge or in an instant camera frame, optionally stuck with tape. Plain HTML and CSS. */
final class Paper_Photo extends Widget_Base {

	public function id(): string {
		return 'hxb/paper-photo';
	}

	public function title(): string {
		return __( 'Paper photo', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'paper-photo.css' );
	}

	public function fields(): array {
		return array(
			'image' => array( 'type' => 'image', 'label' => __( 'Image', 'hexabuilder' ), 'default' => '' ),
			'alt'   => array( 'type' => 'text', 'label' => __( 'Alt text (empty = from the media library)', 'hexabuilder' ), 'default' => '' ),
			'look'  => array(
				'type'    => 'select',
				'label'   => __( 'Look', 'hexabuilder' ),
				'default' => 'polaroid',
				'options' => array(
					'polaroid' => __( 'Instant photo with a white frame', 'hexabuilder' ),
					'torn'     => __( 'Torn paper', 'hexabuilder' ),
					'print'    => __( 'Print with a narrow border', 'hexabuilder' ),
				),
			),
			'text'  => array( 'type' => 'text', 'label' => __( 'Caption', 'hexabuilder' ), 'default' => '' ),
			'tape'  => array(
				'type'    => 'select',
				'label'   => __( 'Tape', 'hexabuilder' ),
				'default' => 'top',
				'options' => array(
					'top'     => __( 'One piece at the top', 'hexabuilder' ),
					'corners' => __( 'Two corners', 'hexabuilder' ),
					'none'    => __( 'No tape', 'hexabuilder' ),
				),
			),
			'turn'  => array( 'type' => 'range', 'label' => __( 'Rotation', 'hexabuilder' ), 'default' => '-3', 'min' => -15, 'max' => 15, 'step' => 1, 'unit' => '°' ),
			'ratio' => array(
				'type'    => 'select',
				'label'   => __( 'Shape', 'hexabuilder' ),
				'default' => '1x1',
				'options' => array(
					'orig' => __( 'Original', 'hexabuilder' ),
					'1x1'  => '1:1',
					'4x3'  => '4:3',
					'3x2'  => '3:2',
					'3x4'  => __( '3:4 (portrait)', 'hexabuilder' ),
				),
			),
			'width' => array( 'type' => 'range', 'label' => __( 'Width', 'hexabuilder' ), 'default' => '320', 'min' => 120, 'max' => 900, 'step' => 10, 'unit' => 'px' ),
			'align' => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'hexabuilder' ),
				'default' => 'center',
				'options' => array(
					'left'   => __( 'Left', 'hexabuilder' ),
					'center' => __( 'Center', 'hexabuilder' ),
					'right'  => __( 'Right', 'hexabuilder' ),
				),
			),
			'url'   => array( 'type' => 'url', 'label' => __( 'Link (optional)', 'hexabuilder' ), 'default' => '' ),
			'size'  => array(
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
		if ( $id > 0 && wp_attachment_is_image( $id ) ) {
			$attr = array( 'class' => 'hxb-paper__img' );
			$alt  = trim( (string) ( $data['alt'] ?? '' ) );
			if ( '' !== $alt ) {
				$attr['alt'] = $alt;
			}
			$img = wp_get_attachment_image( $id, $pick( 'size', array( 'large', 'medium', 'full' ) ), false, $attr );
		} elseif ( 'hxb-preview' === $class ) {
			$img = '<svg class="hxb-paper__img" viewBox="0 0 640 480" preserveAspectRatio="xMidYMid slice" style="background:#cbd5e1" role="img" aria-label="' . esc_attr__( 'Sample image - choose an image in the properties', 'hexabuilder' ) . '"><path d="M0 380l170-150 120 100 130-110 220 160v100H0z" fill="#94a3b8"/><circle cx="430" cy="130" r="40" fill="#94a3b8"/></svg>';
		} else {
			return '';
		}
		$url   = (string) ( $data['url'] ?? '' );
		$text  = trim( (string) ( $data['text'] ?? '' ) );
		$tape  = $pick( 'tape', array( 'top', 'corners', 'none' ) );
		$align = $pick( 'align', array( 'center', 'left', 'right' ) );
		if ( '' !== $url ) {
			$img = '<a class="hxb-paper__link" href="' . esc_url( $url ) . '">' . $img . '</a>';
		}
		return sprintf(
			'<div class="%s"><figure class="hxb-paper__card" style="width:%dpx;transform:rotate(%ddeg)"><div class="hxb-paper__sheet"><div class="hxb-paper__photo">%s</div>%s</div>%s</figure></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-paper', 'hxb-paper--' . $pick( 'look', array( 'polaroid', 'torn', 'print' ) ), 'hxb-paper--r' . $pick( 'ratio', array( '1x1', 'orig', '4x3', '3x2', '3x4' ) ), 'hxb-paper--' . $align, $class ) ),
			max( 120, min( 900, (int) ( $data['width'] ?? 320 ) ) ),
			max( -15, min( 15, (int) ( $data['turn'] ?? -3 ) ) ),
			$img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup or fixed sample, link escaped above.
			'' !== $text ? '<figcaption class="hxb-paper__text">' . esc_html( $text ) . '</figcaption>' : '',
			'none' !== $tape ? '<span class="hxb-paper__tape hxb-paper__tape--' . esc_attr( $tape ) . '" aria-hidden="true"></span>' : ''
		);
	}
}
