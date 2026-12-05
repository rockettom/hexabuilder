<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Icons;
use HexaBuilder\Widgets\Widget_Base;

/** List with an icon in front of every line. */
final class Icon_List extends Widget_Base {

	public function id(): string {
		return 'hxb/icon-list';
	}

	public function title(): string {
		return __( 'Icon list', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'icon-list.css' );
	}

	public function fields(): array {
		return array(
			'items' => array(
				'type'        => 'repeater',
				'label'       => __( 'Items', 'hexabuilder' ),
				'max_items'   => 30,
				'default'     => array(
					array( 'text' => __( 'First point', 'hexabuilder' ) ),
					array( 'text' => __( 'Second point', 'hexabuilder' ) ),
				),
				'item_fields' => array(
					'text' => array( 'type' => 'text', 'label' => __( 'Text', 'hexabuilder' ), 'default' => '' ),
					'icon' => array(
						'type'    => 'select',
						'label'   => __( 'Icon of this item', 'hexabuilder' ),
						'default' => '',
						'options' => array( '' => __( 'Default icon', 'hexabuilder' ) ) + Icons::options(),
						'show_if' => array( 'same_icon' => false ),
					),
				),
			),
			'same_icon' => array( 'type' => 'checkbox', 'label' => __( 'Use the same icon for all items', 'hexabuilder' ), 'default' => true ),
			'icon'      => array( 'type' => 'select', 'label' => __( 'Icon (default for all items)', 'hexabuilder' ), 'default' => 'check', 'options' => Icons::options() ),
		);
	}

	public function render( array $data, string $class ): string {
		$default = (string) ( $data['icon'] ?? 'check' );
		$same    = ! array_key_exists( 'same_icon', $data ) || ! empty( $data['same_icon'] );
		$items   = '';
		foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
			$text = is_array( $item ) ? trim( (string) ( $item['text'] ?? '' ) ) : '';
			if ( '' === $text ) {
				continue;
			}
			$key    = ( ! $same && Icons::has( (string) ( $item['icon'] ?? '' ) ) ) ? (string) $item['icon'] : $default;
			$items .= '<li>' . Icons::svg( $key, 'hxb-ilist__icon', 20 ) . '<span>' . esc_html( $text ) . '</span></li>';
		}
		if ( '' === $items ) {
			return '';
		}
		return sprintf(
			'<ul class="%s">%s</ul>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-ilist', $class ) ),
			$items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
