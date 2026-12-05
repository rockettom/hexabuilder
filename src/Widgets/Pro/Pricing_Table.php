<?php
namespace HexaBuilder\Widgets\Pro;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** One pricing plan card. Place several in a row container to build a pricing table. */
final class Pricing_Table extends Widget_Base {

	public function id(): string {
		return 'hexa/pricing';
	}

	public function title(): string {
		return __( 'Pricing plan', 'hexabuilder' );
	}

	public function pack(): string {
		return 'essentials';
	}

	public function assets(): array {
		return array( 'css' => 'pricing.css' );
	}

	public function fields(): array {
		return array(
			'name'      => array( 'type' => 'text', 'label' => __( 'Plan name', 'hexabuilder' ), 'default' => __( 'Standard', 'hexabuilder' ) ),
			'price'     => array( 'type' => 'text', 'label' => __( 'Price', 'hexabuilder' ), 'default' => '$29' ),
			'period'    => array( 'type' => 'text', 'label' => __( 'Period', 'hexabuilder' ), 'default' => __( 'per month', 'hexabuilder' ) ),
			'features'  => array( 'type' => 'textarea', 'label' => __( 'Features (one per line)', 'hexabuilder' ), 'default' => '' ),
			'btn_text'  => array( 'type' => 'text', 'label' => __( 'Button label', 'hexabuilder' ), 'default' => __( 'Choose plan', 'hexabuilder' ) ),
			'btn_url'   => array( 'type' => 'url', 'label' => __( 'Button link', 'hexabuilder' ), 'default' => '' ),
			'featured'  => array( 'type' => 'checkbox', 'label' => __( 'Highlight this plan', 'hexabuilder' ), 'default' => false ),
			'badge'     => array( 'type' => 'text', 'label' => __( 'Badge (for the highlighted plan)', 'hexabuilder' ), 'default' => '' ),
		);
	}

	public function render( array $data, string $class ): string {
		$name = (string) ( $data['name'] ?? '' );
		if ( '' === $name && '' === (string) ( $data['price'] ?? '' ) ) {
			return '';
		}
		$features = array_filter( array_map( 'trim', explode( "\n", (string) ( $data['features'] ?? '' ) ) ), static fn( $l ) => '' !== $l );
		$li       = '';
		foreach ( array_slice( $features, 0, 30 ) as $line ) {
			$li .= '<li>' . esc_html( $line ) . '</li>';
		}
		$featured = ! empty( $data['featured'] );
		$badge    = $featured && '' !== (string) ( $data['badge'] ?? '' ) ? '<span class="hxb-price__badge">' . esc_html( (string) $data['badge'] ) . '</span>' : '';
		$button   = '' !== (string) ( $data['btn_text'] ?? '' )
			? sprintf( '<a class="hxb-price__btn" href="%s">%s</a>', esc_url( '' !== (string) ( $data['btn_url'] ?? '' ) ? (string) $data['btn_url'] : '#' ), esc_html( (string) $data['btn_text'] ) )
			: '';

		return sprintf(
			'<div class="%s">%s<h3 class="hxb-price__name">%s</h3><p class="hxb-price__amount"><span class="hxb-price__value">%s</span> <span class="hxb-price__period">%s</span></p>%s%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-price', $featured ? 'is-featured' : '', $class ) ),
			$badge, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			esc_html( $name ),
			esc_html( (string) ( $data['price'] ?? '' ) ),
			esc_html( (string) ( $data['period'] ?? '' ) ),
			$li ? '<ul class="hxb-price__features">' . $li . '</ul>' : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			$button // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
