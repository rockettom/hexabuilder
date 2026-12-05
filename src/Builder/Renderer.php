<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Registry;

/**
 * Canonical PHP renderer: sanitized tree -> HTML.
 *
 * Static widgets are rendered in full. Dynamic widgets are rendered either
 * as a placeholder comment (when baking HTML into post_content) or in full
 * (at request time).
 */
final class Renderer {

	private const DYN_PATTERN = '/<!--hxb:dyn id="([a-z0-9_]{1,24})"-->/';

	/**
	 * Render a whole tree.
	 *
	 * @param array<string,mixed> $tree        Sanitized tree.
	 * @param bool                $with_dynamic True: render dynamic widgets now. False: placeholders.
	 */
	public static function render( array $tree, bool $with_dynamic = false ): string {
		$html = '';
		foreach ( (array) ( $tree['root'] ?? array() ) as $node ) {
			$html .= self::render_node( (array) $node, $with_dynamic );
		}
		return $html;
	}

	/**
	 * @param array<string,mixed> $node         Node.
	 * @param bool                $with_dynamic Render dynamic widgets.
	 */
	public static function render_node( array $node, bool $with_dynamic ): string {
		$id = (string) ( $node['id'] ?? '' );
		if ( 1 !== preg_match( '/^[a-z0-9_]{1,24}$/', $id ) ) {
			return '';
		}
		$class = 'hxb-' . $id;

		if ( 'container' === ( $node['type'] ?? '' ) ) {
			$tag = (string) ( $node['props']['tag'] ?? 'div' );
			if ( ! in_array( $tag, array( 'div', 'section', 'header', 'footer', 'nav', 'aside', 'main', 'article' ), true ) ) {
				$tag = 'div';
			}
			$inner = '';
			foreach ( (array) ( $node['children'] ?? array() ) as $child ) {
				$inner .= self::render_node( (array) $child, $with_dynamic );
			}
			$extra = (string) ( $node['props']['css_class'] ?? '' );
			$attrs = 'class="hxb-c ' . esc_attr( $class . ( '' !== $extra ? ' ' . $extra : '' ) ) . '"';
			$anchor = (string) ( $node['props']['html_id'] ?? '' );
			if ( '' !== $anchor ) {
				$attrs .= ' id="' . esc_attr( $anchor ) . '"';
			}
			return '<' . $tag . ' ' . $attrs . '>' . $inner . '</' . $tag . '>';
		}

		if ( 'widget' === ( $node['type'] ?? '' ) ) {
			$widget = Registry::get( (string) ( $node['widget'] ?? '' ) );
			if ( null === $widget ) {
				return '';
			}
			if ( $widget->is_dynamic() && ! $with_dynamic ) {
				return '<!--hxb:dyn id="' . $id . '"-->';
			}
			return self::decorate( $widget->render( (array) ( $node['data'] ?? array() ), $class ), $id, (array) ( $node['props'] ?? array() ) );
		}

		return '';
	}

	/**
	 * Put the node classes, the custom class and the anchor id on the widget's root element,
	 * so advanced settings work for every widget without each one handling them.
	 *
	 * @param string              $html  Widget HTML.
	 * @param string              $id    Node id.
	 * @param array<string,mixed> $props Sanitized node props.
	 */
	public static function decorate( string $html, string $id, array $props = array() ): string {
		if ( '' === $html || '<' !== ltrim( $html )[0] || 1 !== preg_match( '/^[a-z0-9_]{1,24}$/', $id ) ) {
			return $html;
		}
		$p = new \WP_HTML_Tag_Processor( $html );
		if ( ! $p->next_tag() ) {
			return $html;
		}
		$p->add_class( 'hxb-w' );
		$p->add_class( 'hxb-' . $id );
		foreach ( preg_split( '/\s+/', (string) ( $props['css_class'] ?? '' ) ) ?: array() as $extra ) {
			if ( '' !== $extra ) {
				$p->add_class( $extra );
			}
		}
		$anchor = (string) ( $props['html_id'] ?? '' );
		if ( '' !== $anchor && null === $p->get_attribute( 'id' ) ) {
			$p->set_attribute( 'id', $anchor );
		}
		return $p->get_updated_html();
	}

	/**
	 * Replace dynamic placeholders in saved content with live output.
	 *
	 * @param string              $html Saved post_content.
	 * @param array<string,mixed> $tree Stored tree.
	 */
	public static function fill_dynamic( string $html, array $tree ): string {
		if ( false === strpos( $html, '<!--hxb:dyn' ) ) {
			return $html;
		}
		$result = preg_replace_callback(
			self::DYN_PATTERN,
			static function ( array $m ) use ( $tree ): string {
				$node = Tree::find( $tree, $m[1] );
				return $node ? self::render_node( $node, true ) : '';
			},
			$html
		);
		return is_string( $result ) ? $result : $html;
	}
}
