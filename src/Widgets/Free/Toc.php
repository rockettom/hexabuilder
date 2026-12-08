<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Table of contents: a list of links to the headings of the page, built on the server when the page is
 * viewed (headings without an id get one). No script; works for search engines and screen readers.
 */
final class Toc extends Widget_Base {

	private const MAX = 60;

	public function id(): string {
		return 'hxb/toc';
	}

	public function title(): string {
		return __( 'Table of contents', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'toc.css' );
	}

	public function fields(): array {
		return array(
			'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'hexabuilder' ), 'default' => __( 'Contents', 'hexabuilder' ) ),
			'levels'   => array(
				'type'    => 'select',
				'label'   => __( 'Headings', 'hexabuilder' ),
				'default' => '23',
				'options' => array(
					'2'   => __( 'H2 only', 'hexabuilder' ),
					'23'  => __( 'H2 and H3', 'hexabuilder' ),
					'234' => __( 'H2 to H4', 'hexabuilder' ),
				),
			),
			'numbered' => array( 'type' => 'checkbox', 'label' => __( 'Numbered list', 'hexabuilder' ), 'default' => false ),
			'style'    => array(
				'type'    => 'select',
				'label'   => __( 'Look', 'hexabuilder' ),
				'default' => 'box',
				'options' => array( 'box' => __( 'Box', 'hexabuilder' ), 'plain' => __( 'Plain', 'hexabuilder' ) ),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$levels  = in_array( (string) ( $data['levels'] ?? '23' ), array( '2', '23', '234' ), true ) ? (string) $data['levels'] : '23';
		$title   = trim( (string) ( $data['title'] ?? '' ) );
		$tag     = ! empty( $data['numbered'] ) ? 'ol' : 'ul';
		$style   = 'plain' === ( $data['style'] ?? 'box' ) ? 'plain' : 'box';
		$preview = str_contains( $class, 'hxb-preview' );
		$label   = '' !== $title ? $title : __( 'Table of contents', 'hexabuilder' );
		$inner   = $preview
			? '<' . $tag . ' class="hxb-toc__list"><li><a href="#">' . esc_html__( 'Built from the headings of the page', 'hexabuilder' ) . '</a></li><li class="hxb-toc__l3"><a href="#">' . esc_html__( 'Heading 3', 'hexabuilder' ) . '</a></li></' . $tag . '>'
			: '<!--hxb:toc:' . $levels . ':' . $tag . '-->';
		return '<nav class="' . esc_attr( $this->classes( 'hxb-w', 'hxb-toc', 'hxb-toc--' . $style, $class ) ) . '" aria-label="' . esc_attr( $label ) . '">'
			. ( '' !== $title ? '<p class="hxb-toc__title">' . esc_html( $title ) . '</p>' : '' ) . $inner . '</nav>';
	}

	/**
	 * Headings written as content: Heading widgets and headings typed in text (no class). Headings that
	 * are part of other widgets (post titles in a grid, team names...) carry their own class and are skipped.
	 */
	private static function is_content_heading( string $attrs ): bool {
		if ( 1 !== preg_match( '/\sclass=(["\'])([^"\']*)\1/i', $attrs, $c ) ) {
			return true;
		}
		$classes = preg_split( '/\s+/', trim( $c[2] ) ) ?: array();
		return in_array( 'hxb-heading', $classes, true ) || ! array_filter( $classes, static fn( $x ) => str_starts_with( $x, 'hxb-' ) );
	}

	/**
	 * Replace table-of-contents markers in page HTML with the list of its headings, adding ids to headings
	 * that have none.
	 */
	public static function process( string $html ): string {
		if ( 1 !== preg_match( '/<!--hxb:toc:(2|23|234):(ul|ol)-->/', $html ) ) {
			return $html;
		}
		$used  = array();
		$items = array();
		$html  = (string) preg_replace_callback(
			'#<h([2-4])(\s[^>]*)?>(.*?)</h\1>#is',
			static function ( array $m ) use ( &$used, &$items ): string {
				$attrs = (string) ( $m[2] ?? '' );
				$text  = trim( html_entity_decode( wp_strip_all_tags( $m[3] ), ENT_QUOTES, 'UTF-8' ) );
				if ( '' === $text || count( $items ) >= self::MAX || ! self::is_content_heading( $attrs ) ) {
					return $m[0];
				}
				if ( preg_match( '/\sid=(["\'])([^"\']+)\1/i', $attrs, $idm ) ) {
					$id = $idm[2];
				} else {
					$base = sanitize_title( $text );
					$base = '' !== $base ? $base : 'section';
					$id   = $base;
					for ( $i = 2; isset( $used[ $id ] ); $i++ ) {
						$id = $base . '-' . $i;
					}
					$attrs .= ' id="' . esc_attr( $id ) . '"';
				}
				$used[ $id ] = true;
				$items[]     = array( (int) $m[1], $id, $text );
				return '<h' . $m[1] . $attrs . '>' . $m[3] . '</h' . $m[1] . '>';
			},
			$html
		);
		$out = preg_replace_callback(
			'/<!--hxb:toc:(2|23|234):(ul|ol)-->/',
			static function ( array $m ) use ( $items ): string {
				$list = '';
				foreach ( $items as $it ) {
					if ( false === strpos( $m[1], (string) $it[0] ) ) {
						continue;
					}
					$list .= '<li class="hxb-toc__l' . $it[0] . '"><a href="#' . esc_attr( $it[1] ) . '">' . esc_html( $it[2] ) . '</a></li>';
				}
				return '' === $list ? '' : '<' . $m[2] . ' class="hxb-toc__list">' . $list . '</' . $m[2] . '>';
			},
			$html
		);
		return is_string( $out ) ? $out : $html;
	}
}
