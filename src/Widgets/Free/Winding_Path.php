<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Icons;
use HexaBuilder\Widgets\Widget_Base;

/**
 * Stages along a winding road. Every stage draws the road to the next one; all rows have the same height,
 * so the pieces join into one smooth line whatever the length of the texts.
 */
final class Winding_Path extends Widget_Base {

	public function id(): string {
		return 'hxb/path';
	}

	public function title(): string {
		return __( 'Winding path', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'path.css' );
	}

	public function fields(): array {
		/* translators: %d: item number */
		$stage = static fn( int $n ): array => array( 'title' => sprintf( __( 'Stage %d', 'hexabuilder' ), $n ), 'text' => '', 'icon' => '' );
		return array(
			'items' => array(
				'type'        => 'repeater',
				'label'       => __( 'Stages', 'hexabuilder' ),
				'max_items'   => 20,
				'default'     => array( $stage( 1 ), $stage( 2 ), $stage( 3 ), $stage( 4 ) ),
				'item_fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'hexabuilder' ), 'default' => '' ),
					'text'  => array( 'type' => 'textarea', 'label' => __( 'Text', 'hexabuilder' ), 'default' => '' ),
					'icon'  => array( 'type' => 'icon', 'label' => __( 'Icon (instead of the number)', 'hexabuilder' ), 'default' => '', 'empty_label' => __( 'No icon', 'hexabuilder' ) ),
				),
			),
			'tag'   => array(
				'type'    => 'select',
				'label'   => __( 'Heading level', 'hexabuilder' ),
				'default' => 'h3',
				'options' => array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'p' => __( 'Paragraph', 'hexabuilder' ) ),
			),
			'look'  => array(
				'type'    => 'select',
				'label'   => __( 'Path', 'hexabuilder' ),
				'default' => 'road',
				'options' => array(
					'road'   => __( 'Road', 'hexabuilder' ),
					'solid'  => __( 'Solid line', 'hexabuilder' ),
					'dashed' => __( 'Dashed', 'hexabuilder' ),
				),
			),
			'color' => array(
				'type'    => 'select',
				'label'   => __( 'Colour', 'hexabuilder' ),
				'default' => 'primary',
				'options' => array(
					'primary'   => __( 'Primary colour', 'hexabuilder' ),
					'secondary' => __( 'Secondary colour', 'hexabuilder' ),
				),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$pick  = static fn( string $key, array $allowed ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $allowed[0];
		$items = array_values( array_filter( (array) ( $data['items'] ?? array() ), static fn( $i ): bool => is_array( $i ) && '' !== trim( ( $i['title'] ?? '' ) . ( $i['text'] ?? '' ) ) ) );
		if ( ! $items ) {
			return '';
		}
		$tag  = $pick( 'tag', array( 'h3', 'h2', 'h4', 'h5', 'p' ) );
		$last = count( $items ) - 1;
		$list = '';
		foreach ( $items as $n => $item ) {
			$title = trim( (string) ( $item['title'] ?? '' ) );
			$text  = trim( (string) ( $item['text'] ?? '' ) );
			$icon  = (string) ( $item['icon'] ?? '' );
			$icon  = '' !== $icon ? Icons::svg( $icon, '', 22 ) : '';
			$list .= sprintf(
				'<li class="hxb-path__item"><div class="hxb-path__way" aria-hidden="true">%s<span class="hxb-path__dot">%s</span></div><div class="hxb-path__body">%s%s</div></li>',
				$n < $last ? self::road( 1 === $n % 2 ) : '',
				'' !== $icon ? $icon : (string) ( $n + 1 ),
				'' !== $title ? '<' . $tag . ' class="hxb-path__title">' . esc_html( $title ) . '</' . $tag . '>' : '',
				'' !== $text ? '<p class="hxb-path__text">' . nl2br( esc_html( $text ) ) . '</p>' : ''
			);
		}
		return sprintf(
			'<div class="%s"><ol class="hxb-path__list">%s</ol></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-path', 'hxb-path--' . $pick( 'look', array( 'road', 'solid', 'dashed' ) ), 'hxb-path--c-' . $pick( 'color', array( 'primary', 'secondary' ) ), $class ) ),
			$list // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- texts escaped above, bundled icon, fixed shapes.
		);
	}

	/** The road from a stage to the next one, which stands on the other side one row lower (all rows are equal). */
	private static function road( bool $left ): string {
		$d = $left ? 'M15 50C15 100 85 100 85 150' : 'M85 50C85 100 15 100 15 150';
		return '<svg class="hxb-path__road" viewBox="0 0 100 100" preserveAspectRatio="none" focusable="false"><path d="' . $d . '"/><path class="hxb-path__mid" d="' . $d . '"/></svg>';
	}
}
