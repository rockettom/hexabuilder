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

	/** Place of a slot's elements in the HTML of a widget, see Widget_Base::slot_marker(). */
	private const SLOT_PATTERN = '/<!--hxb:slot ([a-z0-9_]{1,24})-->/';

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
			$extra = trim( (string) ( $node['props']['css_class'] ?? '' ) . ' ' . implode( ' ', self::node_classes( $node ) ) );
			$attrs = 'class="hxb-c ' . esc_attr( $class . ( '' !== $extra ? ' ' . $extra : '' ) ) . '"';
			$anchor = (string) ( $node['props']['html_id'] ?? '' );
			if ( '' !== $anchor ) {
				$attrs .= ' id="' . esc_attr( $anchor ) . '"';
			}
			return self::node_html( '<' . $tag . ' ' . $attrs . '>' . $inner . '</' . $tag . '>', $node, $with_dynamic );
		}

		if ( 'widget' === ( $node['type'] ?? '' ) ) {
			$widget = Registry::get( (string) ( $node['widget'] ?? '' ) );
			if ( null === $widget ) {
				// Its plugin or module is switched off: nothing is shown, but the saved page keeps the place,
				// so the widget is back as soon as it is available again.
				return $with_dynamic ? '' : '<!--hxb:dyn id="' . $id . '"-->';
			}
			if ( $widget->is_dynamic() && ! $with_dynamic ) {
				return '<!--hxb:dyn id="' . $id . '"-->';
			}
			$data = (array) ( $node['data'] ?? array() );
			if ( function_exists( 'apply_filters' ) ) {
				/**
				 * Widget data just before rendering (e.g. values from the current post filled in by extensions).
				 *
				 * @param array<string,mixed> $data         Sanitized widget data.
				 * @param array<string,mixed> $node         Node.
				 * @param bool                $with_dynamic Rendering for a page view (true) or for saving (false).
				 */
				$filtered = apply_filters( 'hexa_widget_data', $data, $node, $with_dynamic );
				$data     = is_array( $filtered ) ? $widget->sanitize( $filtered ) : $data;
			}
			$html = self::decorate( $widget->render( $data, $class ), $id, (array) ( $node['props'] ?? array() ), self::node_classes( $node ) );
			return self::node_html( self::fill_slots( $html, $node, $with_dynamic ), $node, $with_dynamic );
		}

		return '';
	}

	/**
	 * Put the elements kept inside a widget (e.g. in the items of Tabs) in their places.
	 *
	 * @param string              $html         Widget HTML with slot markers.
	 * @param array<string,mixed> $node         Widget node.
	 * @param bool                $with_dynamic Render dynamic widgets.
	 */
	private static function fill_slots( string $html, array $node, bool $with_dynamic ): string {
		if ( ! str_contains( $html, '<!--hxb:slot ' ) ) {
			return $html;
		}
		$children = array_column( (array) ( $node['children'] ?? array() ), null, 'slot' );
		$filled   = preg_replace_callback(
			self::SLOT_PATTERN,
			static function ( array $m ) use ( &$children, $with_dynamic ): string {
				$child = $children[ $m[1] ] ?? null;
				unset( $children[ $m[1] ] );
				return is_array( $child ) ? self::render_node( $child, $with_dynamic ) : '';
			},
			$html
		);
		return is_string( $filled ) ? $filled : $html;
	}

	/** Slot markers as empty elements, for the editor preview: the editor draws the elements inside them itself. */
	public static function preview_slots( string $html ): string {
		return (string) preg_replace( self::SLOT_PATTERN, '<div class="hxb-ed-slot" data-hxb-slot="$1"></div>', $html );
	}

	/**
	 * Let extensions change an element's final HTML (e.g. wrap it, or add a layer inside a container).
	 * Runs when the layout is rendered for saving, not on every page view.
	 *
	 * @param string              $html Element HTML.
	 * @param array<string,mixed> $node Node.
	 */
	private static function node_html( string $html, array $node, bool $with_dynamic = false ): string {
		if ( '' === $html || ! function_exists( 'apply_filters' ) ) {
			return $html;
		}
		$out = apply_filters( 'hexa_node_html', $html, $node, $with_dynamic );
		return is_string( $out ) ? $out : $html;
	}

	/**
	 * Put the node classes, the custom class and the anchor id on the widget's root element,
	 * so advanced settings work for every widget without each one handling them.
	 *
	 * @param string              $html  Widget HTML.
	 * @param string              $id    Node id.
	 * @param array<string,mixed> $props Sanitized node props.
	 */
	public static function decorate( string $html, string $id, array $props = array(), array $classes = array() ): string {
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
		foreach ( $classes as $extra ) {
			$p->add_class( $extra );
		}
		$anchor = (string) ( $props['html_id'] ?? '' );
		if ( '' !== $anchor && null === $p->get_attribute( 'id' ) ) {
			$p->set_attribute( 'id', $anchor );
		}
		return $p->get_updated_html();
	}

	/**
	 * Extra classes for a node from extensions (e.g. entrance animations). Only safe class names pass.
	 *
	 * @param array<string,mixed> $node Node.
	 * @return string[]
	 */
	private static function node_classes( array $node ): array {
		if ( ! function_exists( 'apply_filters' ) ) {
			return array();
		}
		$out = array();
		foreach ( (array) apply_filters( 'hexa_node_classes', array(), $node ) as $c ) {
			if ( is_string( $c ) && 1 === preg_match( '/^[a-z][a-z0-9_-]{0,40}$/', $c ) ) {
				$out[] = $c;
			}
		}
		return array_values( array_unique( $out ) );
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
