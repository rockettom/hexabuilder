<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Folded leaflet: a cover and three panels with any elements; a click on the cover unfolds it. Open without JavaScript. */
final class Leaflet extends Widget_Base {

	public function id(): string {
		return 'hxb/leaflet';
	}

	public function title(): string {
		return __( 'Folded leaflet', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'leaflet.css', 'js' => 'leaflet.js' );
	}

	public function fields(): array {
		$item = static fn( int $n ): array => array(
			/* translators: %d: item number */
			'title'   => sprintf( __( 'Item %d', 'hexabuilder' ), $n ),
			'content' => '<p>' . __( 'One or two sentences that explain what you offer and why it matters.', 'hexabuilder' ) . '</p>',
		);
		return array(
			'title'  => array( 'type' => 'text', 'label' => __( 'Title on the cover', 'hexabuilder' ), 'default' => __( 'Our offer', 'hexabuilder' ) ),
			'text'   => array( 'type' => 'textarea', 'label' => __( 'Text on the cover', 'hexabuilder' ), 'default' => '' ),
			'image'  => array( 'type' => 'image', 'label' => __( 'Picture on the cover', 'hexabuilder' ), 'default' => '' ),
			'items'  => array(
				'type'        => 'repeater',
				'label'       => __( 'Panels', 'hexabuilder' ),
				'max_items'   => 3,
				'default'     => array( $item( 1 ), $item( 2 ), $item( 3 ) ),
				'item_fields' => array(
					'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'hexabuilder' ), 'default' => '' ),
					'content' => array( 'type' => 'richtext', 'label' => __( 'Content', 'hexabuilder' ), 'default' => '' ),
					'slot'    => array( 'type' => 'slot', 'label' => __( 'Elements', 'hexabuilder' ), 'default' => '' ),
				),
			),
			'color'  => array(
				'type'    => 'select',
				'label'   => __( 'Color of the cover', 'hexabuilder' ),
				'default' => 'primary',
				'options' => array(
					'primary'   => __( 'Primary', 'hexabuilder' ),
					'secondary' => __( 'Secondary', 'hexabuilder' ),
					'light'     => __( 'Light paper', 'hexabuilder' ),
				),
			),
			'tag'    => array( 'type' => 'select', 'label' => __( 'Heading level', 'hexabuilder' ), 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => __( 'Plain text', 'hexabuilder' ) ) ),
			'open'   => array( 'type' => 'text', 'label' => __( 'Button on the cover', 'hexabuilder' ), 'default' => __( 'Unfold', 'hexabuilder' ) ),
			'close'  => array( 'type' => 'text', 'label' => __( 'Button that folds it back', 'hexabuilder' ), 'default' => __( 'Fold', 'hexabuilder' ) ),
		);
	}

	public function render( array $data, string $class ): string {
		$pick  = static fn( string $key, array $allowed ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $allowed[0];
		$tag   = $pick( 'tag', array( 'h3', 'h2', 'h4', 'p' ) );
		$items = array();
		foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
			$title = trim( (string) ( $item['title'] ?? '' ) );
			$text  = trim( (string) ( $item['content'] ?? '' ) );
			$slot  = (string) ( $item['slot'] ?? '' );
			if ( '' !== $title . $text . $slot ) {
				$items[] = ( '' !== $title ? '<' . $tag . ' class="hxb-leaflet__title">' . esc_html( $title ) . '</' . $tag . '>' : '' ) . wp_kses_post( $text ) . $this->slot_marker( $slot );
			}
		}
		if ( ! $items ) {
			return '';
		}
		$count = count( $items );
		$html  = '';
		foreach ( $items as $n => $inside ) {
			// With one panel only the cover opens; the second one folds to the right and the third one makes the middle of three.
			$side  = 3 === $count ? array( 'left', 'mid', 'right' )[ $n ] : array( 'mid', 'right' )[ $n ];
			$html .= '<div class="hxb-leaflet__panel hxb-leaflet__panel--' . $side . '">' . $inside . '</div>';
		}
		$id    = absint( $data['image'] ?? 0 );
		$img   = $id > 0 && wp_attachment_is_image( $id ) ? wp_get_attachment_image( $id, 'large', false, array( 'class' => 'hxb-leaflet__img', 'alt' => '' ) ) : '';
		$title = trim( (string) ( $data['title'] ?? '' ) );
		$text  = trim( (string) ( $data['text'] ?? '' ) );
		$open  = trim( (string) ( $data['open'] ?? '' ) );
		$close = trim( (string) ( $data['close'] ?? '' ) );
		return sprintf(
			'<div class="%1$s"><div class="hxb-leaflet__sheet">%2$s<div class="hxb-leaflet__cover">%3$s<div class="hxb-leaflet__front">%4$s%5$s<button type="button" class="hxb-leaflet__open" aria-expanded="false">%6$s</button></div></div></div><button type="button" class="hxb-leaflet__close">%7$s</button></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-leaflet', 'hxb-leaflet--' . $count, 'hxb-leaflet--' . $pick( 'color', array( 'primary', 'secondary', 'light' ) ), $class ) ),
			$html, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			$img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
			'' !== $title ? '<p class="hxb-leaflet__name">' . esc_html( $title ) . '</p>' : '',
			'' !== $text ? '<p class="hxb-leaflet__text">' . nl2br( esc_html( $text ) ) . '</p>' : '',
			esc_html( '' !== $open ? $open : __( 'Unfold', 'hexabuilder' ) ),
			esc_html( '' !== $close ? $close : __( 'Fold', 'hexabuilder' ) )
		);
	}
}
