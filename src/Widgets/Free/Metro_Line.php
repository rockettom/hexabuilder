<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Metro line: stops, interchanges and branches, for an offer, a training plan or a history. Plain HTML and CSS. */
final class Metro_Line extends Widget_Base {

	public function id(): string {
		return 'hxb/metro';
	}

	public function title(): string {
		return __( 'Metro line', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'metro.css' );
	}

	/** @return array<string,string> */
	private static function colors(): array {
		return array(
			'primary'   => __( 'Primary', 'hexabuilder' ),
			'secondary' => __( 'Secondary', 'hexabuilder' ),
			'red'       => __( 'Red', 'hexabuilder' ),
			'orange'    => __( 'Orange', 'hexabuilder' ),
			'green'     => __( 'Green', 'hexabuilder' ),
			'blue'      => __( 'Blue', 'hexabuilder' ),
			'purple'    => __( 'Purple', 'hexabuilder' ),
		);
	}

	public function fields(): array {
		return array(
			'name'   => array( 'type' => 'text', 'label' => __( 'Name of the line', 'hexabuilder' ), 'default' => 'M1' ),
			'items'  => array(
				'type'        => 'repeater',
				'label'       => __( 'Stops', 'hexabuilder' ),
				'max_items'   => 20,
				'default'     => array(
					array( 'title' => __( 'First stop', 'hexabuilder' ), 'text' => '' ),
					array( 'title' => __( 'Interchange', 'hexabuilder' ), 'text' => '', 'change' => 'A, B' ),
					array( 'title' => __( 'Stop with a branch', 'hexabuilder' ), 'text' => '', 'branch' => __( 'Extra stop', 'hexabuilder' ) . "\n" . __( 'End of the branch', 'hexabuilder' ), 'branch_color' => 'orange' ),
					array( 'title' => __( 'Last stop', 'hexabuilder' ), 'text' => '' ),
				),
				'item_fields' => array(
					'title'        => array( 'type' => 'text', 'label' => __( 'Name', 'hexabuilder' ), 'default' => '' ),
					'text'         => array( 'type' => 'textarea', 'label' => __( 'Description', 'hexabuilder' ), 'default' => '' ),
					'url'          => array( 'type' => 'url', 'label' => __( 'Link (optional)', 'hexabuilder' ), 'default' => '' ),
					'change'       => array( 'type' => 'text', 'label' => __( 'Interchange: other lines, after commas', 'hexabuilder' ), 'default' => '' ),
					'branch'       => array( 'type' => 'textarea', 'label' => __( 'Branch: its stops, one per line', 'hexabuilder' ), 'default' => '' ),
					'branch_color' => array( 'type' => 'select', 'label' => __( 'Color of the branch', 'hexabuilder' ), 'default' => 'orange', 'options' => self::colors() ),
				),
			),
			'layout' => array(
				'type'    => 'select',
				'label'   => __( 'Layout', 'hexabuilder' ),
				'default' => 'down',
				'options' => array(
					'down'   => __( 'From the top down', 'hexabuilder' ),
					'across' => __( 'From left to right (up to 8 stops; down on a narrow screen)', 'hexabuilder' ),
				),
			),
			'color'  => array( 'type' => 'select', 'label' => __( 'Color of the line', 'hexabuilder' ), 'default' => 'primary', 'options' => self::colors() ),
			'tag'    => array( 'type' => 'select', 'label' => __( 'Heading level', 'hexabuilder' ), 'default' => 'h3', 'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => __( 'Plain text', 'hexabuilder' ) ) ),
		);
	}

	public function render( array $data, string $class ): string {
		$one   = static fn( $value, array $allowed ): string => in_array( (string) $value, $allowed, true ) ? (string) $value : $allowed[0];
		$tag   = $one( $data['tag'] ?? '', array( 'h3', 'h2', 'h4', 'p' ) );
		$names = array_keys( self::colors() );
		$items = array_values( array_filter( (array) ( $data['items'] ?? array() ), static fn( $i ): bool => is_array( $i ) && '' !== trim( (string) ( $i['title'] ?? '' ) ) ) );
		if ( ! $items ) {
			return '';
		}
		$html = '';
		foreach ( $items as $item ) {
			$title = esc_html( (string) $item['title'] );
			$url   = (string) ( $item['url'] ?? '' );
			$text  = trim( (string) ( $item['text'] ?? '' ) );
			$lines = array_slice( array_filter( array_map( 'trim', explode( ',', (string) ( $item['change'] ?? '' ) ) ), static fn( string $v ): bool => '' !== $v ), 0, 6 );
			$stops = array_slice( array_filter( array_map( 'trim', explode( "\n", (string) ( $item['branch'] ?? '' ) ) ), static fn( string $v ): bool => '' !== $v ), 0, 12 );
			$html .= '<li class="hxb-metro__stop' . ( $lines ? ' hxb-metro__stop--change' : '' ) . '"><div class="hxb-metro__label"><' . $tag . ' class="hxb-metro__title">' . ( '' !== $url ? '<a href="' . esc_url( $url ) . '">' . $title . '</a>' : $title ) . '</' . $tag . '>';
			if ( $lines ) {
				$html .= '<p class="hxb-metro__lines"><span class="hxb-sr">' . esc_html__( 'Interchange:', 'hexabuilder' ) . ' </span>';
				foreach ( $lines as $line ) {
					$html .= '<span class="hxb-metro__line">' . esc_html( $line ) . '</span> ';
				}
				$html .= '</p>';
			}
			$html .= ( '' !== $text ? '<p class="hxb-metro__text">' . nl2br( esc_html( $text ) ) . '</p>' : '' ) . '</div>';
			if ( $stops ) {
				$html .= '<ul class="hxb-metro__branch hxb-metro--c-' . $one( $item['branch_color'] ?? '', array_merge( array( 'orange' ), $names ) ) . '">';
				foreach ( $stops as $stop ) {
					$html .= '<li class="hxb-metro__side">' . esc_html( $stop ) . '</li>';
				}
				$html .= '</ul>';
			}
			$html .= '</li>';
		}
		$name = trim( (string) ( $data['name'] ?? '' ) );
		return sprintf(
			'<div class="%s">%s<ol class="hxb-metro__list" style="--hxb-mn:%d">%s</ol></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-metro', 'hxb-metro--' . ( 'across' === ( $data['layout'] ?? '' ) && count( $items ) <= 8 ? 'across' : 'down' ), 'hxb-metro--c-' . $one( $data['color'] ?? '', $names ), $class ) ),
			'' !== $name ? '<p class="hxb-metro__name"><span class="hxb-metro__line">' . esc_html( $name ) . '</span></p>' : '',
			count( $items ),
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
