<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Icons;
use HexaBuilder\Widgets\Widget_Base;

/** Envelope that opens on a click and lets out a card with any elements, e.g. an invitation or a coupon. Open without JavaScript. */
final class Envelope extends Widget_Base {

	public function id(): string {
		return 'hxb/envelope';
	}

	public function title(): string {
		return __( 'Envelope', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'envelope.css', 'js' => 'envelope.js' );
	}

	public function fields(): array {
		return array(
			'text'  => array( 'type' => 'text', 'label' => __( 'Text on the envelope', 'hexabuilder' ), 'default' => __( 'For you', 'hexabuilder' ) ),
			'items' => array(
				'type'        => 'repeater',
				'label'       => __( 'Cards inside', 'hexabuilder' ),
				'max_items'   => 3,
				'default'     => array(
					array(
						'title'   => __( 'You are invited', 'hexabuilder' ),
						'content' => '<p>' . __( 'Write here what is in the envelope: an invitation, a coupon or a thank-you note.', 'hexabuilder' ) . '</p>',
					),
				),
				'item_fields' => array(
					'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'hexabuilder' ), 'default' => '' ),
					'content' => array( 'type' => 'richtext', 'label' => __( 'Content', 'hexabuilder' ), 'default' => '' ),
					'slot'    => array( 'type' => 'slot', 'label' => __( 'Elements', 'hexabuilder' ), 'default' => '' ),
				),
			),
			'color' => array(
				'type'    => 'select',
				'label'   => __( 'Paper of the envelope', 'hexabuilder' ),
				'default' => 'kraft',
				'options' => array(
					'kraft'     => __( 'Brown paper', 'hexabuilder' ),
					'cream'     => __( 'Cream', 'hexabuilder' ),
					'red'       => __( 'Red', 'hexabuilder' ),
					'primary'   => __( 'Primary', 'hexabuilder' ),
					'secondary' => __( 'Secondary', 'hexabuilder' ),
				),
			),
			'seal'  => array( 'type' => 'icon', 'label' => __( 'Sign on the seal', 'hexabuilder' ), 'default' => 'heart', 'empty_label' => __( 'No seal', 'hexabuilder' ) ),
			'width' => array( 'type' => 'range', 'label' => __( 'Width', 'hexabuilder' ), 'default' => '460', 'min' => 240, 'max' => 800, 'step' => 10, 'unit' => 'px' ),
			'tag'   => array( 'type' => 'select', 'label' => __( 'Heading level', 'hexabuilder' ), 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => __( 'Plain text', 'hexabuilder' ) ) ),
			'open'  => array( 'type' => 'text', 'label' => __( 'Button that opens it', 'hexabuilder' ), 'default' => __( 'Open the envelope', 'hexabuilder' ) ),
			'close' => array( 'type' => 'text', 'label' => __( 'Button that closes it', 'hexabuilder' ), 'default' => __( 'Close the envelope', 'hexabuilder' ) ),
		);
	}

	public function render( array $data, string $class ): string {
		$pick  = static fn( string $key, array $allowed ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $allowed[0];
		$label = static fn( string $key, string $fallback ): string => '' !== trim( (string) ( $data[ $key ] ?? '' ) ) ? trim( (string) $data[ $key ] ) : $fallback;
		$tag   = $pick( 'tag', array( 'h3', 'h2', 'h4', 'p' ) );
		$cards = '';
		foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
			$title = trim( (string) ( $item['title'] ?? '' ) );
			$text  = trim( (string) ( $item['content'] ?? '' ) );
			$slot  = (string) ( $item['slot'] ?? '' );
			if ( '' !== $title . $text . $slot ) {
				$cards .= '<div class="hxb-envelope__card">' . ( '' !== $title ? '<' . $tag . ' class="hxb-envelope__title">' . esc_html( $title ) . '</' . $tag . '>' : '' ) . wp_kses_post( $text ) . $this->slot_marker( $slot ) . '</div>';
			}
		}
		if ( '' === $cards ) {
			return '';
		}
		$text = trim( (string) ( $data['text'] ?? '' ) );
		$seal = (string) ( $data['seal'] ?? '' );
		$open = $label( 'open', __( 'Open the envelope', 'hexabuilder' ) );
		return sprintf(
			'<div class="%1$s" style="--hxb-ew:%2$dpx"><div class="hxb-envelope__letter"><div class="hxb-envelope__inside">%3$s</div></div><div class="hxb-envelope__body"><span class="hxb-envelope__flap" aria-hidden="true"></span><span class="hxb-envelope__pocket" aria-hidden="true"></span>%4$s%5$s</div><button type="button" class="hxb-envelope__btn" aria-expanded="true" data-open="%6$s" data-close="%7$s">%7$s</button></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-envelope', 'hxb-envelope--' . $pick( 'color', array( 'kraft', 'cream', 'red', 'primary', 'secondary' ) ), $class ) ),
			max( 240, min( 800, (int) ( $data['width'] ?? 460 ) ) ),
			$cards, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			'' !== $seal ? '<span class="hxb-envelope__seal" aria-hidden="true">' . Icons::svg( $seal, '', 26 ) . '</span>' : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed icon markup.
			'' !== $text ? '<p class="hxb-envelope__text">' . esc_html( $text ) . '</p>' : '',
			esc_attr( $open ),
			esc_attr( $label( 'close', __( 'Close the envelope', 'hexabuilder' ) ) )
		);
	}
}
