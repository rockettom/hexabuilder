<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Exploded view: the layers of a product lie on each other and move apart, each with its description. Apart without JavaScript. */
final class Exploded_Layers extends Widget_Base {

	public function id(): string {
		return 'hxb/layers';
	}

	public function title(): string {
		return __( 'Exploded layers', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'layers.css', 'js' => 'layers.js' );
	}

	public function fields(): array {
		return array(
			'items' => array(
				'type'        => 'repeater',
				'label'       => __( 'Layers, from the top', 'hexabuilder' ),
				'max_items'   => 8,
				'default'     => array(
					array( 'title' => __( 'Top layer', 'hexabuilder' ), 'text' => __( 'What it is made of and what it does.', 'hexabuilder' ), 'color' => 'blue' ),
					array( 'title' => __( 'Middle layer', 'hexabuilder' ), 'text' => __( 'What it is made of and what it does.', 'hexabuilder' ), 'color' => 'orange' ),
					array( 'title' => __( 'Base', 'hexabuilder' ), 'text' => __( 'What it is made of and what it does.', 'hexabuilder' ), 'color' => 'dark' ),
				),
				'item_fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'hexabuilder' ), 'default' => '' ),
					'text'  => array( 'type' => 'textarea', 'label' => __( 'Description', 'hexabuilder' ), 'default' => '' ),
					'image' => array( 'type' => 'image', 'label' => __( 'Picture of the layer (empty = a plain sheet)', 'hexabuilder' ), 'default' => '' ),
					'color' => array(
						'type'    => 'select',
						'label'   => __( 'Color of the sheet without a picture', 'hexabuilder' ),
						'default' => 'primary',
						'options' => array(
							'primary'   => __( 'Primary', 'hexabuilder' ),
							'secondary' => __( 'Secondary', 'hexabuilder' ),
							'blue'      => __( 'Blue', 'hexabuilder' ),
							'orange'    => __( 'Orange', 'hexabuilder' ),
							'green'     => __( 'Green', 'hexabuilder' ),
							'light'     => __( 'Light', 'hexabuilder' ),
							'dark'      => __( 'Dark', 'hexabuilder' ),
						),
					),
				),
			),
			'view'  => array(
				'type'    => 'select',
				'label'   => __( 'View', 'hexabuilder' ),
				'default' => 'iso',
				'options' => array(
					'iso'  => __( 'Lying, turned by a corner', 'hexabuilder' ),
					'flat' => __( 'Lying, seen from the front', 'hexabuilder' ),
					'none' => __( 'As in the picture (for pictures already drawn at an angle)', 'hexabuilder' ),
				),
			),
			'start' => array(
				'type'    => 'select',
				'label'   => __( 'Moves apart', 'hexabuilder' ),
				'default' => 'scroll',
				'options' => array(
					'scroll' => __( 'By itself, when it comes into view', 'hexabuilder' ),
					'click'  => __( 'After a click', 'hexabuilder' ),
				),
			),
			'tag'   => array( 'type' => 'select', 'label' => __( 'Heading level', 'hexabuilder' ), 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => __( 'Plain text', 'hexabuilder' ) ) ),
			'open'  => array( 'type' => 'text', 'label' => __( 'Button that moves the layers apart', 'hexabuilder' ), 'default' => __( 'Take apart', 'hexabuilder' ) ),
			'close' => array( 'type' => 'text', 'label' => __( 'Button that puts them together', 'hexabuilder' ), 'default' => __( 'Put together', 'hexabuilder' ) ),
		);
	}

	public function render( array $data, string $class ): string {
		$one   = static fn( $value, array $allowed ): string => in_array( (string) $value, $allowed, true ) ? (string) $value : $allowed[0];
		$tag   = $one( $data['tag'] ?? '', array( 'h3', 'h2', 'h4', 'p' ) );
		$items = array();
		foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
			$id    = absint( $item['image'] ?? 0 );
			$img   = $id > 0 && wp_attachment_is_image( $id ) ? wp_get_attachment_image( $id, 'large', false, array( 'class' => 'hxb-layers__img' ) ) : '';
			$title = trim( (string) ( $item['title'] ?? '' ) );
			$text  = trim( (string) ( $item['text'] ?? '' ) );
			if ( '' !== $img . $title . $text ) {
				$items[] = array( $img, $title, $text, $one( $item['color'] ?? '', array( 'primary', 'secondary', 'blue', 'orange', 'green', 'light', 'dark' ) ) );
			}
		}
		if ( ! $items ) {
			return '';
		}
		$last = count( $items ) - 1;
		$html = '';
		foreach ( $items as $n => list( $img, $title, $text, $color ) ) {
			$html .= sprintf(
				'<li class="hxb-layers__item" style="--hxb-lz:%1$d;--hxb-lm:%2$s"><div class="hxb-layers__place"><div class="hxb-layers__sheet hxb-layers__sheet--%3$s%4$s">%5$s</div></div><div class="hxb-layers__body">%6$s%7$s</div></li>',
				$last - $n + 1,
				rtrim( rtrim( number_format( $last / 2 - $n, 1, '.', '' ), '0' ), '.' ),
				$color,
				'' !== $img ? ' hxb-layers__sheet--img' : '',
				$img,
				'' !== $title ? '<' . $tag . ' class="hxb-layers__title">' . esc_html( $title ) . '</' . $tag . '>' : '',
				'' !== $text ? '<p class="hxb-layers__text">' . nl2br( esc_html( $text ) ) . '</p>' : ''
			);
		}
		$open  = trim( (string) ( $data['open'] ?? '' ) );
		$close = trim( (string) ( $data['close'] ?? '' ) );
		$open  = '' !== $open ? $open : __( 'Take apart', 'hexabuilder' );
		$close = '' !== $close ? $close : __( 'Put together', 'hexabuilder' );
		return sprintf(
			'<div class="%1$s" data-start="%2$s"><ol class="hxb-layers__list">%3$s</ol><button type="button" class="hxb-layers__btn" data-open="%4$s" data-close="%5$s">%5$s</button></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-layers', 'hxb-layers--' . $one( $data['view'] ?? '', array( 'iso', 'flat', 'none' ) ), $class ) ),
			$one( $data['start'] ?? '', array( 'scroll', 'click' ) ),
			$html, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above, core image markup.
			esc_attr( $open ),
			esc_attr( $close )
		);
	}
}
