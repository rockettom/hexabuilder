<?php
namespace HexaBuilder\Widgets\Pro;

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

	public function pack(): string {
		return 'essentials';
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
				),
			),
			'open_first' => array( 'type' => 'checkbox', 'label' => __( 'Open the first item', 'hexabuilder' ), 'default' => false ),
			'exclusive'  => array( 'type' => 'checkbox', 'label' => __( 'Only one item open at a time', 'hexabuilder' ), 'default' => false ),
			'faq_schema' => array( 'type' => 'checkbox', 'label' => __( 'Add FAQ structured data (JSON-LD). Use on one accordion per page.', 'hexabuilder' ), 'default' => false ),
		);
	}

	public function render( array $data, string $class ): string {
		$items = array_values(
			array_filter( (array) ( $data['items'] ?? array() ), static fn( $i ) => is_array( $i ) && '' !== trim( (string) ( $i['title'] ?? '' ) ) )
		);
		if ( ! $items ) {
			return '';
		}
		$group = $this->group_name( $class );
		$html  = '';
		foreach ( $items as $n => $item ) {
			$open  = ! empty( $data['open_first'] ) && 0 === $n ? ' open' : '';
			$name  = ! empty( $data['exclusive'] ) ? ' name="' . esc_attr( $group ) . '"' : '';
			$html .= sprintf(
				'<details class="hxb-acc__item"%s%s><summary class="hxb-acc__title">%s</summary><div class="hxb-acc__body">%s</div></details>',
				$name,
				$open,
				esc_html( (string) $item['title'] ),
				wp_kses_post( (string) ( $item['content'] ?? '' ) )
			);
		}
		$out = sprintf( '<div class="%s">%s%s</div>', esc_attr( $this->classes( 'hxb-w', 'hxb-acc', $class ) ), $html, ! empty( $data['faq_schema'] ) ? $this->schema( $items ) : '' );
		return $out;
	}

	private function group_name( string $class ): string {
		return 'hxb-acc-' . preg_replace( '/[^a-z0-9_-]/', '', strtolower( $class ) );
	}

	/** @param array<int,array<string,mixed>> $items Items. */
	private function schema( array $items ): string {
		$entities = array();
		foreach ( $items as $item ) {
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => (string) $item['title'],
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_kses_post( (string) ( $item['content'] ?? '' ) ) ),
			);
		}
		$json = wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		return '<script type="application/ld+json">' . $json . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HEX flags.
	}
}
