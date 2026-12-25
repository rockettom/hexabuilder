<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Tabs with the ARIA tabs pattern. Without JavaScript every panel is shown under its own heading;
 * the script (assets/widgets/tabs.js) turns it into tabs.
 */
final class Tabs extends Widget_Base {

	public function id(): string {
		return 'hexa/tabs';
	}

	public function title(): string {
		return __( 'Tabs', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'tabs.css', 'js' => 'tabs.js' );
	}

	public function fields(): array {
		return array(
			'items'       => array(
				'type'        => 'repeater',
				'label'       => __( 'Tabs', 'hexabuilder' ),
				'max_items'   => 12,
				'default'     => array(
					array( 'label' => __( 'Tab one', 'hexabuilder' ), 'content' => __( 'Content of the first tab.', 'hexabuilder' ) ),
					array( 'label' => __( 'Tab two', 'hexabuilder' ), 'content' => __( 'Content of the second tab.', 'hexabuilder' ) ),
				),
				'item_fields' => array(
					'label'   => array( 'type' => 'text', 'label' => __( 'Label', 'hexabuilder' ), 'default' => '' ),
					'content' => array( 'type' => 'richtext', 'label' => __( 'Content', 'hexabuilder' ), 'default' => '' ),
					'slot'    => array( 'type' => 'slot', 'label' => __( 'Elements', 'hexabuilder' ), 'default' => '' ),
				),
			),
			'orientation' => array(
				'type'    => 'select',
				'label'   => __( 'Layout', 'hexabuilder' ),
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Horizontal', 'hexabuilder' ),
					'vertical'   => __( 'Vertical', 'hexabuilder' ),
				),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$items = $this->shown_items( $data, 'label', 'hxb-preview' === $class );
		if ( ! $items ) {
			return '';
		}
		$base   = 'hxb-tabs-' . preg_replace( '/[^a-z0-9_-]/', '', strtolower( $class ) );
		$orient = 'vertical' === ( $data['orientation'] ?? '' ) ? 'vertical' : 'horizontal';

		$list   = '';
		$panels = '';
		foreach ( $items as $n => $item ) {
			$tab_id   = $base . '-t' . $n;
			$panel_id = $base . '-p' . $n;
			$list    .= sprintf(
				'<button type="button" role="tab" class="hxb-tabs__tab" id="%1$s" aria-controls="%2$s" aria-selected="%3$s" tabindex="%4$s">%5$s</button>',
				esc_attr( $tab_id ),
				esc_attr( $panel_id ),
				0 === $n ? 'true' : 'false',
				0 === $n ? '0' : '-1',
				esc_html( (string) $item['label'] )
			);
			$panels  .= sprintf(
				'<div class="hxb-tabs__panel" role="tabpanel" id="%1$s" aria-labelledby="%2$s"><h3 class="hxb-tabs__heading">%3$s</h3><div class="hxb-tabs__body">%4$s</div></div>',
				esc_attr( $panel_id ),
				esc_attr( $tab_id ),
				esc_html( (string) $item['label'] ),
				wp_kses_post( (string) ( $item['content'] ?? '' ) ) . $this->slot_marker( (string) ( $item['slot'] ?? '' ) )
			);
		}
		return sprintf(
			'<div class="%s" data-orientation="%s"><div class="hxb-tabs__list" role="tablist" aria-orientation="%s">%s</div>%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-tabs', 'hxb-tabs--' . $orient, $class ) ),
			esc_attr( $orient ),
			esc_attr( $orient ),
			$list, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			$panels // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
