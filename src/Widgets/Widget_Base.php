<?php
namespace HexaBuilder\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Base class for all widgets. A widget declares its fields and renders HTML;
 * the editor form is generated from fields().
 *
 * Field spec: [ 'type' => text|textarea|richtext|url|select|checkbox|image (attachment id),
 *               |repeater (list of items; needs 'item_fields' and optional 'max_items'),
 *               'label' => string, 'default' => mixed, 'options' => [..],
 *               'translatable' => bool ]
 */
abstract class Widget_Base {

	/** Unique id, e.g. "hxb/heading". */
	abstract public function id(): string;

	abstract public function title(): string;

	/** @return array<string,array<string,mixed>> */
	abstract public function fields(): array;

	/**
	 * Render the widget's HTML. Must escape all output.
	 *
	 * @param array<string,mixed> $data  Sanitized data.
	 * @param string              $class Node-specific class (hxb-<id>), put on the root element.
	 */
	abstract public function render( array $data, string $class ): string;

	/** Pack this widget belongs to: "free" or a PRO pack slug. */
	public function pack(): string {
		return 'free';
	}

	/** Dynamic widgets render at request time instead of being baked into post_content. */
	public function is_dynamic(): bool {
		return false;
	}

	/** Editor preview mode: "client" (React) or "server" (REST). */
	public function preview_mode(): string {
		return 'server';
	}

	/**
	 * Widget-specific front-end assets, relative to assets/widgets/.
	 *
	 * @return array{css?:string}
	 */
	public function assets(): array {
		return array();
	}

	/**
	 * Sanitize untrusted data according to fields().
	 *
	 * @param array<string,mixed> $data Raw data.
	 * @return array<string,mixed>
	 */
	public function sanitize( array $data ): array {
		return self::sanitize_fields( $this->fields(), $data );
	}

	/**
	 * Sanitize data against a field spec list (also used for the items of a repeater).
	 *
	 * @param array<string,array<string,mixed>> $fields Field specs.
	 * @param array<string,mixed>               $data   Raw data.
	 * @return array<string,mixed>
	 */
	protected static function sanitize_fields( array $fields, array $data ): array {
		$clean = array();
		foreach ( $fields as $key => $field ) {
			$value = array_key_exists( $key, $data ) ? $data[ $key ] : ( $field['default'] ?? '' );
			$type  = $field['type'] ?? 'text';

			if ( 'repeater' === $type ) {
				$clean[ $key ] = self::sanitize_repeater( $field, $value );
				continue;
			}
			if ( 'checkbox' === $type ) {
				$clean[ $key ] = (bool) filter_var( $value, FILTER_VALIDATE_BOOLEAN );
				continue;
			}
			if ( ! is_scalar( $value ) ) {
				$value = $field['default'] ?? '';
			}
			$value = (string) $value;

			switch ( $type ) {
				case 'textarea':
					$clean[ $key ] = sanitize_textarea_field( $value );
					break;
				case 'richtext':
					$clean[ $key ] = wp_kses_post( $value );
					break;
				case 'url':
					$clean[ $key ] = esc_url_raw( $value );
					break;
				case 'image':
					$id            = absint( $value );
					$clean[ $key ] = $id > 0 ? (string) $id : '';
					break;
				case 'select':
					$options       = array_keys( (array) ( $field['options'] ?? array() ) );
					$clean[ $key ] = in_array( $value, array_map( 'strval', $options ), true ) ? $value : (string) ( $field['default'] ?? '' );
					break;
				case 'icon':
					// A known icon key; an empty value only where the field offers "no icon" (empty_label).
					if ( Icons::has( $value ) ) {
						$clean[ $key ] = $value;
					} else {
						$clean[ $key ] = isset( $field['empty_label'] ) ? '' : (string) ( $field['default'] ?? '' );
					}
					break;
				default:
					$clean[ $key ] = sanitize_text_field( $value );
			}
		}
		return $clean;
	}

	/**
	 * A repeater is a list of items, each with the scalar fields of `item_fields`.
	 *
	 * @param array<string,mixed> $field Field spec (item_fields, max_items).
	 * @param mixed               $value Raw value.
	 * @return array<int,array<string,mixed>>
	 */
	private static function sanitize_repeater( array $field, $value ): array {
		$items = is_array( $value ) ? $value : ( is_array( $field['default'] ?? null ) ? $field['default'] : array() );
		$max   = min( 50, max( 1, (int) ( $field['max_items'] ?? 20 ) ) );
		$out   = array();
		foreach ( array_values( $items ) as $item ) {
			if ( count( $out ) >= $max ) {
				break;
			}
			if ( is_array( $item ) ) {
				$sub = (array) ( $field['item_fields'] ?? array() );
				unset( $sub['__none'] );
				$out[] = self::sanitize_fields( array_filter( $sub, static fn( $f ) => 'repeater' !== ( $f['type'] ?? '' ) ), $item );
			}
		}
		return $out;
	}

	/** Join CSS classes, skipping empty ones. */
	protected function classes( string ...$classes ): string {
		return trim( implode( ' ', array_filter( $classes, static fn( $c ) => '' !== trim( $c ) ) ) );
	}
}
