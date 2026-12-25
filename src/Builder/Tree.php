<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Registry;

/**
 * The layout tree: parsing, validation and sanitization (v2 schema).
 */
final class Tree {

	public const VERSION   = 2;
	public const MAX_DEPTH = 8;
	public const MAX_NODES = 2000;

	/**
	 * Decode JSON into an array. Returns null on invalid JSON.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function parse( string $json ): ?array {
		$data = json_decode( $json, true, 64 );
		return is_array( $data ) ? $data : null;
	}

	/**
	 * Sanitize an untrusted tree. Unknown keys, unknown widgets and invalid
	 * values are dropped; each removal adds a warning.
	 *
	 * With the stored tree of the same post, widgets and element settings that belong to a plugin or module
	 * which is switched off now are kept exactly as stored (they can be moved, renamed and removed, not added
	 * or changed), so they work again when it is switched back on.
	 *
	 * @param array<string,mixed>      $input    Untrusted tree.
	 * @param array<int,string>        $warnings Warnings (by reference).
	 * @param array<string,mixed>|null $stored   Tree stored for this post.
	 * @return array<string,mixed>
	 */
	public static function sanitize( array $input, array &$warnings = array(), ?array $stored = null ): array {
		$ctx   = array(
			'count'   => 0,
			'ids'     => array(),
			'anchors' => array(),
			'stored'  => array(),
		);
		if ( null !== $stored ) {
			Css_Compiler::walk(
				(array) ( $stored['root'] ?? array() ),
				static function ( array $node ) use ( &$ctx ): void {
					if ( is_string( $node['id'] ?? null ) ) {
						$ctx['stored'][ $node['id'] ] = $node;
					}
				}
			);
		}
		$root  = array();
		$nodes = $input['root'] ?? array();
		if ( ! is_array( $nodes ) ) {
			$nodes = array();
		}
		foreach ( $nodes as $i => $node ) {
			$clean = self::node( $node, 1, $ctx, $warnings, 'root[' . $i . ']' );
			if ( null !== $clean ) {
				$root[] = $clean;
			}
		}
		return array(
			'version' => self::VERSION,
			'root'    => $root,
		);
	}

	/**
	 * @param mixed               $node     Raw node.
	 * @param array<string,mixed> $ctx      Counters (by reference).
	 * @param array<int,string>   $warnings Warnings (by reference).
	 * @return array<string,mixed>|null
	 */
	private static function node( $node, int $depth, array &$ctx, array &$warnings, string $path ): ?array {
		if ( ! is_array( $node ) ) {
			$warnings[] = $path . ': node is not an object, removed.';
			return null;
		}
		if ( $depth > self::MAX_DEPTH ) {
			$warnings[] = $path . ': maximum nesting depth exceeded, removed.';
			return null;
		}
		if ( ++$ctx['count'] > self::MAX_NODES ) {
			$warnings[] = $path . ': maximum node count exceeded, removed.';
			return null;
		}

		$id = self::unique_id( $node['id'] ?? '', $ctx, $warnings, $path );

		$type = $node['type'] ?? '';
		if ( 'container' === $type ) {
			$props = is_array( $node['props'] ?? null ) ? $node['props'] : array();
			$out   = array(
				'id'    => $id,
				'type'  => 'container',
				'props' => Css_Compiler::sanitize_props( $props, $warnings, $path . '.props' ),
			);
			$name  = self::name( $node['name'] ?? '' );
			if ( '' !== $name ) {
				$out['name'] = $name;
			}
			$out['props'] = self::unique_anchor( $out['props'], $ctx, $warnings, $path );

			$responsive = array();
			if ( is_array( $node['responsive'] ?? null ) ) {
				foreach ( array( 'tablet', 'mobile' ) as $bp ) {
					if ( is_array( $node['responsive'][ $bp ] ?? null ) ) {
						$clean = Css_Compiler::sanitize_props( $node['responsive'][ $bp ], $warnings, $path . '.responsive.' . $bp );
						$clean = array_diff_key( $clean, array_flip( Css_Compiler::DESKTOP_ONLY ) );
						if ( $clean ) {
							$responsive[ $bp ] = $clean;
						}
					}
				}
			}
			if ( $responsive ) {
				$out['responsive'] = $responsive;
			}

			$children = array();
			if ( is_array( $node['children'] ?? null ) ) {
				foreach ( $node['children'] as $i => $child ) {
					$clean = self::node( $child, $depth + 1, $ctx, $warnings, $path . '.children[' . $i . ']' );
					if ( null !== $clean ) {
						$children[] = $clean;
					}
				}
			}
			$out['children'] = $children;
			return self::extend( $out, $node, $ctx['stored'][ $id ] ?? array() );
		}

		if ( 'widget' === $type ) {
			$widget_id = is_string( $node['widget'] ?? null ) ? $node['widget'] : '';
			$widget    = Registry::get( $widget_id );
			if ( null === $widget ) {
				$kept = $ctx['stored'][ $id ] ?? array();
				if ( '' !== $widget_id && 'widget' === ( $kept['type'] ?? '' ) && ( $kept['widget'] ?? '' ) === $widget_id ) {
					unset( $kept['name'] );
					$name = self::name( $node['name'] ?? '' );
					if ( '' !== $name ) {
						$kept['name'] = $name;
					}
					if ( is_array( $kept['props'] ?? null ) ) {
						$kept['props'] = self::unique_anchor( $kept['props'], $ctx, $warnings, $path );
					}
					return $kept;
				}
				$warnings[] = sprintf( '%s: unknown widget "%s" removed.', $path, $widget_id );
				return null;
			}
			$data = is_array( $node['data'] ?? null ) ? $node['data'] : array();
			$out  = array(
				'id'     => $id,
				'type'   => 'widget',
				'widget' => $widget_id,
				'data'   => $widget->sanitize( $data ),
			);
			$kept        = $ctx['stored'][ $id ] ?? array();
			$out['data'] = $widget->guard( $out['data'], ( $kept['widget'] ?? '' ) === $widget_id ? (array) ( $kept['data'] ?? array() ) : array() );
			// Advanced settings (spacing, look, visibility...), same rules as for containers but a smaller key set.
			$name = self::name( $node['name'] ?? '' );
			if ( '' !== $name ) {
				$out['name'] = $name;
			}
			$props = Css_Compiler::sanitize_props( is_array( $node['props'] ?? null ) ? $node['props'] : array(), $warnings, $path . '.props', Css_Compiler::WIDGET_KEYS );
			$props = self::unique_anchor( $props, $ctx, $warnings, $path );
			if ( $props ) {
				$out['props'] = $props;
			}
			$responsive = array();
			foreach ( array( 'tablet', 'mobile' ) as $bp ) {
				if ( is_array( $node['responsive'][ $bp ] ?? null ) ) {
					$clean = Css_Compiler::sanitize_props( $node['responsive'][ $bp ], $warnings, $path . '.responsive.' . $bp, Css_Compiler::WIDGET_KEYS );
					$clean = array_diff_key( $clean, array_flip( Css_Compiler::DESKTOP_ONLY ) );
					if ( $clean ) {
						$responsive[ $bp ] = $clean;
					}
				}
			}
			if ( $responsive ) {
				$out['responsive'] = $responsive;
			}
			$children = self::slot_children( $node, $widget->child_slots( $out['data'] ), $depth, $ctx, $warnings, $path );
			if ( $children ) {
				$out['children'] = $children;
			}
			return self::extend( $out, $node, $ctx['stored'][ $id ] ?? array() );
		}

		$warnings[] = $path . ': unknown node type, removed.';
		return null;
	}

	/**
	 * Containers inside a widget (e.g. in the items of Tabs): one for each place the widget offers.
	 *
	 * @param array<string,mixed> $node     Raw widget node.
	 * @param string[]            $slots    Keys of the places, from Widget_Base::child_slots().
	 * @param array<string,mixed> $ctx      Context (by reference).
	 * @param array<int,string>   $warnings Warnings (by reference).
	 * @return array<int,array<string,mixed>>
	 */
	private static function slot_children( array $node, array $slots, int $depth, array &$ctx, array &$warnings, string $path ): array {
		$out = array();
		foreach ( is_array( $node['children'] ?? null ) ? $node['children'] : array() as $i => $child ) {
			$slot = is_array( $child ) && 'container' === ( $child['type'] ?? '' ) && is_string( $child['slot'] ?? null ) ? $child['slot'] : '';
			if ( isset( $out[ $slot ] ) || ! in_array( $slot, $slots, true ) ) {
				$warnings[] = $path . '.children[' . $i . ']: no place for this element in the widget, removed.';
				continue;
			}
			$clean = self::node( $child, $depth + 1, $ctx, $warnings, $path . '.children[' . $i . ']' );
			if ( null !== $clean ) {
				$clean['slot'] = $slot;
				$out[ $slot ]  = $clean;
			}
		}
		return array_values( $out );
	}

	/** Node keys handled by the core. */
	private const CORE_KEYS = array( 'id', 'type', 'widget', 'name', 'props', 'data', 'responsive', 'children', 'slot' );

	/**
	 * Lets extensions keep their own sanitized node keys. Core keys cannot be replaced.
	 *
	 * @param array<string,mixed> $out    Sanitized node.
	 * @param array<string,mixed> $raw    Raw node.
	 * @param array<string,mixed> $stored The same node as stored now (empty when new).
	 * @return array<string,mixed>
	 */
	private static function extend( array $out, array $raw, array $stored = array() ): array {
		if ( ! function_exists( 'apply_filters' ) ) {
			return $out;
		}
		/**
		 * Filter extra keys of a sanitized layout node.
		 *
		 * @param array<string,mixed> $extra Extra keys (empty by default).
		 * @param array<string,mixed> $raw   Raw node as received.
		 * @param array<string,mixed> $out   Sanitized node.
		 */
		$extra = apply_filters( 'hexa_node_extra', array(), $raw, $out );
		foreach ( is_array( $extra ) ? $extra : array() as $key => $value ) {
			if ( is_string( $key ) && ! array_key_exists( $key, $out ) && 1 === preg_match( '/^[a-z_]{1,20}$/', $key ) ) {
				$out[ $key ] = $value;
			}
		}
		// Settings nobody handles now (their module is switched off): kept while they are the same as stored.
		foreach ( array_diff_key( $stored, $out, array_flip( self::CORE_KEYS ) ) as $key => $value ) {
			if ( array_key_exists( $key, $raw ) && $raw[ $key ] == $value ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- key order may differ.
				$out[ $key ] = $value;
			}
		}
		return $out;
	}

	/**
	 * An anchor id must be unique on the page: later duplicates are dropped.
	 *
	 * @param array<string,mixed> $props    Sanitized props.
	 * @param array<string,mixed> $ctx      Context (by reference).
	 * @param array<int,string>   $warnings Warnings (by reference).
	 * @return array<string,mixed>
	 */
	private static function unique_anchor( array $props, array &$ctx, array &$warnings, string $path ): array {
		if ( isset( $props['html_id'] ) ) {
			$key = strtolower( (string) $props['html_id'] );
			if ( isset( $ctx['anchors'][ $key ] ) ) {
				$warnings[] = sprintf( '%s: anchor ID "%s" is already used on this page, removed.', $path, $props['html_id'] );
				unset( $props['html_id'] );
			} else {
				$ctx['anchors'][ $key ] = true;
			}
		}
		return $props;
	}

	/** Layer name shown in the editor (never rendered on the front end). @param mixed $raw Raw name. */
	private static function name( $raw ): string {
		return is_string( $raw ) ? mb_substr( trim( sanitize_text_field( $raw ) ), 0, 60 ) : '';
	}

	/**
	 * @param mixed               $raw      Raw id.
	 * @param array<string,mixed> $ctx      Context (by reference).
	 * @param array<int,string>   $warnings Warnings (by reference).
	 */
	private static function unique_id( $raw, array &$ctx, array &$warnings, string $path ): string {
		$id = is_string( $raw ) ? $raw : '';
		if ( 1 !== preg_match( '/^[a-z0-9_]{1,24}$/', $id ) || isset( $ctx['ids'][ $id ] ) ) {
			if ( '' !== $id ) {
				$warnings[] = $path . ': invalid or duplicate id replaced.';
			}
			do {
				$id = 'n_' . bin2hex( random_bytes( 4 ) );
			} while ( isset( $ctx['ids'][ $id ] ) );
		}
		$ctx['ids'][ $id ] = true;
		return $id;
	}

	/**
	 * Unique widget type ids used in a tree.
	 *
	 * @param array<string,mixed> $tree Sanitized tree.
	 * @return array<int,string>
	 */
	public static function used_widgets( array $tree ): array {
		$used = array();
		Css_Compiler::walk(
			$tree['root'] ?? array(),
			static function ( array $node ) use ( &$used ): void {
				if ( 'widget' === ( $node['type'] ?? '' ) && isset( $node['widget'] ) ) {
					$used[ $node['widget'] ] = true;
				}
			}
		);
		return array_keys( $used );
	}

	/**
	 * Find a node by id.
	 *
	 * @param array<string,mixed> $tree Tree.
	 * @return array<string,mixed>|null
	 */
	public static function find( array $tree, string $id ): ?array {
		$found = null;
		Css_Compiler::walk(
			$tree['root'] ?? array(),
			static function ( array $node ) use ( &$found, $id ): void {
				if ( null === $found && ( $node['id'] ?? null ) === $id ) {
					$found = $node;
				}
			}
		);
		return $found;
	}
}
