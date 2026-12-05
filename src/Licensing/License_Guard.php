<?php
namespace HexaBuilder\Licensing;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Registry;

/**
 * Server-side enforcement of the licence rules when a layout is saved.
 *
 * Without a licence that allows editing a premium pack, widgets of that pack may be kept,
 * moved or removed, but not added or changed. Comparison is by node id and data, so existing
 * content survives untouched and nothing is ever dropped.
 */
final class License_Guard {

	/**
	 * @param array<string,mixed>      $new Sanitized new tree.
	 * @param array<string,mixed>|null $old Currently stored tree (null when none).
	 * @return string[] IDs of widgets (e.g. "hexa/pro-tabs") that may not be added or changed.
	 */
	public static function violations( array $new, ?array $old ): array {
		$before = array();
		if ( is_array( $old ) ) {
			self::index( (array) ( $old['root'] ?? array() ), $before );
		}
		$after = array();
		self::index( (array) ( $new['root'] ?? array() ), $after );

		$bad = array();
		foreach ( $after as $node_id => $node ) {
			$widget = Registry::get( (string) ( $node['widget'] ?? '' ) );
			if ( null === $widget || Feature_Gate::can_edit_pack( $widget->pack() ) ) {
				continue;
			}
			$prev = $before[ $node_id ] ?? null;
			// Compare against the stored data re-sanitized with today's schema, so an untouched widget stays
			// "unchanged" after a plugin update adds a field or a referenced term is deleted.
			if ( null !== $prev && ( $prev['widget'] ?? null ) === $node['widget'] && $widget->sanitize( (array) ( $prev['data'] ?? array() ) ) == ( $node['data'] ?? null ) ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- key order may differ.
				continue;
			}
			$bad[ $node['widget'] ] = $node['widget'];
		}
		return array_values( $bad );
	}

	/**
	 * @param array<int,mixed>                     $nodes Nodes.
	 * @param array<string,array<string,mixed>>    $out   Widget nodes by id.
	 */
	private static function index( array $nodes, array &$out ): void {
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}
			if ( 'widget' === ( $node['type'] ?? '' ) && isset( $node['id'] ) ) {
				$out[ (string) $node['id'] ] = $node;
			}
			if ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
				self::index( $node['children'], $out );
			}
		}
	}
}
