<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Collapsible sections (native details/summary: accessible, works without JavaScript). */
final class Accordion extends Widget_Base {

	public function id(): string {
		return 'hexa/accordion';
	}

	public function title(): string {
		return __( 'Accordion / FAQ', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'accordion.css' );
	}

	public function fields(): array {
		return array(
			'items'      => array(
				'type'        => 'repeater',
				'label'       => __( 'Items', 'hexabuilder' ),
				'max_items'   => 30,
				'default'     => array(
					array( 'title' => __( 'First question', 'hexabuilder' ), 'content' => __( 'The answer goes here.', 'hexabuilder' ) ),
					array( 'title' => __( 'Second question', 'hexabuilder' ), 'content' => __( 'The answer goes here.', 'hexabuilder' ) ),
				),
				'item_fields' => array(
					'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'hexabuilder' ), 'default' => '' ),
					'content' => array( 'type' => 'richtext', 'label' => __( 'Content', 'hexabuilder' ), 'default' => '' ),
					'slot'    => array( 'type' => 'slot', 'label' => __( 'Elements', 'hexabuilder' ), 'default' => '' ),
				),
			),
			'open_first' => array( 'type' => 'checkbox', 'label' => __( 'Open the first item', 'hexabuilder' ), 'default' => false ),
			'exclusive'  => array( 'type' => 'checkbox', 'label' => __( 'Only one item open at a time', 'hexabuilder' ), 'default' => false ),
			'faq_schema' => array( 'type' => 'checkbox', 'label' => __( 'Add FAQ structured data (JSON-LD). Use on one accordion per page.', 'hexabuilder' ), 'default' => false ),
		);
	}

	public function render( array $data, string $class ): string {
		$preview = 'hxb-preview' === $class;
		$items   = $this->shown_items( $data, 'title', $preview );
		if ( ! $items ) {
			return '';
		}
		$group = $this->group_name( $class );
		$html  = '';
		foreach ( $items as $n => $item ) {
			$slot  = $this->slot_marker( (string) ( $item['slot'] ?? '' ) );
			// In the editor, items that hold elements stay open so the elements can be selected.
			$open  = ( ! empty( $data['open_first'] ) && 0 === $n ) || ( $preview && '' !== $slot ) ? ' open' : '';
			$name  = ! empty( $data['exclusive'] ) && ! $preview ? ' name="' . esc_attr( $group ) . '"' : '';
			$html .= sprintf(
				'<details class="hxb-acc__item"%s%s><summary class="hxb-acc__title">%s</summary><div class="hxb-acc__body">%s</div></details>',
				$name,
				$open,
				esc_html( (string) $item['title'] ),
				wp_kses_post( (string) ( $item['content'] ?? '' ) ) . $slot
			);
		}
		$out = sprintf( '<div class="%s">%s%s</div>', esc_attr( $this->classes( 'hxb-w', 'hxb-acc', $class ) ), $html, ! empty( $data['faq_schema'] ) ? $this->schema( $items ) : '' );
		return $out;
	}

	private function group_name( string $class ): string {
		return 'hxb-acc-' . preg_replace( '/[^a-z0-9_-]/', '', strtolower( $class ) );
	}

	/**
	 * Only the text of an item is its answer; items that hold nothing but elements are left out.
	 *
	 * @param array<int,array<string,mixed>> $items Items.
	 */
	private function schema( array $items ): string {
		$entities = array();
		foreach ( $items as $item ) {
			if ( '' !== (string) ( $item['slot'] ?? '' ) && '' === trim( wp_strip_all_tags( (string) ( $item['content'] ?? '' ) ) ) ) {
				continue;
			}
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => (string) $item['title'],
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_kses_post( (string) ( $item['content'] ?? '' ) ) ),
			);
		}
		if ( ! $entities ) {
			return '';
		}
		$json = wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		return '<script type="application/ld+json">' . $json . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HEX flags.
	}
}
