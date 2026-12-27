<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Traits between two poles, e.g. mild and sharp, with a marker on each scale. Plain HTML and CSS. */
final class Trait_Scale extends Widget_Base {

	public function id(): string {
		return 'hxb/trait-scale';
	}

	public function title(): string {
		return __( 'Trait scale', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'trait-scale.css' );
	}

	public function fields(): array {
		return array(
			'items' => array(
				'type'        => 'repeater',
				'label'       => __( 'Traits', 'hexabuilder' ),
				'max_items'   => 20,
				'default'     => array(
					array( 'left' => __( 'Mild', 'hexabuilder' ), 'right' => __( 'Sharp', 'hexabuilder' ), 'value' => '25' ),
					array( 'left' => __( 'Delicate', 'hexabuilder' ), 'right' => __( 'Intense', 'hexabuilder' ), 'value' => '75' ),
				),
				'item_fields' => array(
					'name'  => array( 'type' => 'text', 'label' => __( 'Name of the trait (optional)', 'hexabuilder' ), 'default' => '' ),
					'left'  => array( 'type' => 'text', 'label' => __( 'Left pole', 'hexabuilder' ), 'default' => '' ),
					'right' => array( 'type' => 'text', 'label' => __( 'Right pole', 'hexabuilder' ), 'default' => '' ),
					'value' => array( 'type' => 'range', 'label' => __( 'Place of the marker', 'hexabuilder' ), 'default' => '50', 'min' => 0, 'max' => 100, 'step' => 5, 'unit' => '%' ),
				),
			),
			'look'  => array(
				'type'    => 'select',
				'label'   => __( 'Look', 'hexabuilder' ),
				'default' => 'line',
				'options' => array(
					'line' => __( 'Line with a marker', 'hexabuilder' ),
					'dots' => __( 'Five dots', 'hexabuilder' ),
					'fade' => __( 'Wide bar with a gradient', 'hexabuilder' ),
				),
			),
			'color' => array(
				'type'    => 'select',
				'label'   => __( 'Colour', 'hexabuilder' ),
				'default' => 'primary',
				'options' => array(
					'primary'   => __( 'Primary colour', 'hexabuilder' ),
					'secondary' => __( 'Secondary colour', 'hexabuilder' ),
					'text'      => __( 'Text colour', 'hexabuilder' ),
				),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$pick = static fn( string $key, array $allowed ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $allowed[0];
		$look = $pick( 'look', array( 'line', 'dots', 'fade' ) );
		$list = '';
		foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$left  = trim( (string) ( $item['left'] ?? '' ) );
			$right = trim( (string) ( $item['right'] ?? '' ) );
			if ( '' === $left && '' === $right ) {
				continue;
			}
			$name  = trim( (string) ( $item['name'] ?? '' ) );
			$value = (int) round( max( 0, min( 100, (float) ( $item['value'] ?? 50 ) ) ) );
			if ( 'dots' === $look ) {
				$on    = (int) round( $value / 25 );
				$track = '';
				for ( $i = 0; $i < 5; $i++ ) {
					$track .= $i === $on ? '<i class="is-on"></i>' : '<i></i>';
				}
			} else {
				$track = '<i style="left:' . $value . '%"></i>';
			}
			$list .= sprintf(
				'<li class="hxb-scale__row">%s<span class="hxb-scale__pole">%s</span><span class="hxb-scale__track" aria-hidden="true">%s</span><span class="hxb-scale__pole hxb-scale__pole--right">%s</span><span class="hxb-scale__sr">%s</span></li>',
				'' !== $name ? '<strong class="hxb-scale__name">' . esc_html( $name ) . '</strong>' : '',
				esc_html( $left ),
				$track,
				esc_html( $right ),
				/* translators: %d: place on a scale between two traits, 0 = the left one, 100 = the right one */
				esc_html( sprintf( __( '%d on a scale from 0 (the first) to 100 (the second)', 'hexabuilder' ), $value ) )
			);
		}
		if ( '' === $list ) {
			return '';
		}
		return sprintf(
			'<div class="%s"><ul class="hxb-scale__list">%s</ul></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-scale', 'hxb-scale--' . $look, 'hxb-scale--c-' . $pick( 'color', array( 'primary', 'secondary', 'text' ) ), $class ) ),
			$list // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
