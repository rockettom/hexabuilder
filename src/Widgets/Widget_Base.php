<?php
namespace HexaBuilder\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Base class for all widgets. A widget declares its fields and renders HTML;
 * the editor form is generated from fields().
 *
 * Field spec: [ 'type' => text|textarea|richtext|url|select|checkbox|image (attachment id),
 *               |repeater (list of items; needs 'item_fields' and optional 'max_items'),
 *               |code (raw HTML code; the widget itself decides in guard() who may save it),
 *               |range (number picked with a slider; needs min, max, step and optional unit),
 *               |node (another element of the page, stored as its node ID; copies of both keep the link),
 *               |slot (only in 'item_fields': the item can hold other elements, see child_slots()),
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
	 * "editor_js" => true also runs the script in the canvas of the editor.
	 * "uses" names other widgets whose assets this one shares (IDs).
	 *
	 * @return array{css?:string,js?:string,uses?:string[],editor_js?:bool}
	 */
	public function assets(): array {
		return array();
	}

	/**
	 * Folder and URL the file names of assets() are relative to. Widgets of other plugins
	 * (HexaAddOns, third parties) override this to point at their own folder.
	 *
	 * @return array{dir:string,url:string} Both end with a slash.
	 */
	public function asset_base(): array {
		return array(
			'dir' => HEXA_DIR . 'assets/widgets/',
			'url' => HEXA_URL . 'assets/widgets/',
		);
	}

	/** Version string added to the URLs of the widget's scripts (cache busting). */
	public function asset_version(): string {
		return HEXA_VERSION;
	}

	/** Full path of an asset file named by assets() (empty when the name is not a plain file name). */
	final public function asset_path( string $file ): string {
		return self::asset_name_ok( $file ) ? trailingslashit( (string) ( $this->asset_base()['dir'] ?? '' ) ) . $file : '';
	}

	/** URL of an asset file named by assets() (empty when the name is not a plain file name). */
	final public function asset_url( string $file ): string {
		return self::asset_name_ok( $file ) ? trailingslashit( (string) ( $this->asset_base()['url'] ?? '' ) ) . $file : '';
	}

	/** Asset names are plain file names (no folders, no "..") ending in .css or .js. */
	private static function asset_name_ok( string $file ): bool {
		return 1 === preg_match( '/^[A-Za-z0-9_][A-Za-z0-9_.-]*\.(css|js)$/', $file );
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
				case 'code':
					$clean[ $key ] = wp_check_invalid_utf8( $value );
					break;
				case 'range':
					$number        = is_numeric( $value ) ? (float) $value : (float) ( $field['default'] ?? 0 );
					$number        = max( (float) ( $field['min'] ?? 0 ), min( (float) ( $field['max'] ?? 100 ), $number ) );
					$clean[ $key ] = (string) round( $number, 2 );
					break;
				case 'node':
				case 'slot':
					$clean[ $key ] = 1 === preg_match( '/^[a-z0-9_]{1,24}$/', $value ) ? $value : '';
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

	/**
	 * Keys of the places of this widget that can hold other elements: the values of the "slot" fields of its
	 * repeaters. The elements are containers in the node's "children", each with the key of its place in "slot".
	 * render() marks where they go with slot_marker().
	 *
	 * @param array<string,mixed> $data Sanitized data.
	 * @return string[]
	 */
	final public function child_slots( array $data ): array {
		$slots = array();
		foreach ( $this->fields() as $key => $field ) {
			foreach ( 'repeater' === ( $field['type'] ?? '' ) ? (array) ( $field['item_fields'] ?? array() ) : array() as $name => $sub ) {
				if ( 'slot' === ( $sub['type'] ?? '' ) ) {
					$slots = array_merge( $slots, array_column( array_filter( (array) ( $data[ $key ] ?? array() ), 'is_array' ), $name ) );
				}
			}
		}
		return array_values( array_unique( array_filter( $slots, static fn( $slot ): bool => is_string( $slot ) && '' !== $slot ) ) );
	}

	/**
	 * Items of the "items" repeater that have a title. In the editor an item that already holds elements is
	 * shown also before it gets one, under its number.
	 *
	 * @param array<string,mixed> $data    Widget data.
	 * @param string              $title   Name of the title field.
	 * @param bool                $preview Editor preview.
	 * @return array<int,array<string,mixed>>
	 */
	protected function shown_items( array $data, string $title, bool $preview ): array {
		$items = array();
		foreach ( array_values( (array) ( $data['items'] ?? array() ) ) as $n => $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			if ( $preview && '' === trim( (string) ( $item[ $title ] ?? '' ) ) && '' !== (string) ( $item['slot'] ?? '' ) ) {
				/* translators: %d: item number */
				$item[ $title ] = sprintf( __( 'Item %d', 'hexabuilder' ), $n + 1 );
			}
			if ( '' !== trim( (string) ( $item[ $title ] ?? '' ) ) ) {
				$items[] = $item;
			}
		}
		return $items;
	}

	/** Place of the elements of a slot in the widget's HTML; the renderer puts them there. */
	protected function slot_marker( string $slot ): string {
		return 1 === preg_match( '/^[a-z0-9_]{1,24}$/', $slot ) ? '<!--hxb:slot ' . $slot . '-->' : '';
	}

	/**
	 * Last check of data sent by the current user, when a layout is saved or checked. Unlike sanitize(), it
	 * does not run when a page is shown, so it may depend on what the user is allowed to do.
	 *
	 * @param array<string,mixed> $data   Sanitized data.
	 * @param array<string,mixed> $stored Data stored for the same element now (empty when it is new).
	 * @return array<string,mixed>
	 */
	public function guard( array $data, array $stored ): array {
		return $data;
	}

	/** Join CSS classes, skipping empty ones. */
	protected function classes( string ...$classes ): string {
		return trim( implode( ' ', array_filter( $classes, static fn( $c ) => '' !== trim( $c ) ) ) );
	}
}
