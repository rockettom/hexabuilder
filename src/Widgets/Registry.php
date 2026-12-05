<?php
namespace HexaBuilder\Widgets;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Free\Button;
use HexaBuilder\Widgets\Free\Divider;
use HexaBuilder\Widgets\Free\Heading;
use HexaBuilder\Widgets\Free\Icon_List;
use HexaBuilder\Widgets\Free\Image;
use HexaBuilder\Widgets\Free\Notice;
use HexaBuilder\Widgets\Free\Quote;
use HexaBuilder\Widgets\Free\Spacer;
use HexaBuilder\Widgets\Free\Stats;
use HexaBuilder\Widgets\Free\Text;

/**
 * Widget registry. Third parties and the Premium build add widgets through
 * the `hexa_register_widgets` filter.
 */
final class Registry {

	/** @var array<string,Widget_Base> */
	private static array $widgets = array();

	private static bool $ready = false;

	public static function init(): void {
		if ( self::$ready ) {
			return;
		}
		self::$ready = true;

		$widgets = array( new Heading(), new Text(), new Button(), new Image(), new Spacer(), new Divider(), new Icon_List(), new Stats(), new Notice(), new Quote() );

		// Essentials pack. Always registered when present so existing content keeps rendering and
		// stays removable; whether it can be added or changed is decided by the licence (Feature_Gate).
		foreach ( array( 'Accordion', 'Tabs', 'Pricing_Table', 'Testimonial', 'Icon_Box', 'Posts_Grid' ) as $name ) {
			$class = 'HexaBuilder\\Widgets\\Pro\\' . $name;
			if ( class_exists( $class ) ) {
				$widgets[] = new $class();
			}
		}
		/**
		 * Filter the list of registered widget instances.
		 *
		 * @param Widget_Base[] $widgets Widget instances.
		 */
		$widgets = apply_filters( 'hexa_register_widgets', $widgets );
		foreach ( (array) $widgets as $widget ) {
			if ( $widget instanceof Widget_Base ) {
				self::register( $widget );
			}
		}
	}

	public static function register( Widget_Base $widget ): void {
		self::$widgets[ $widget->id() ] = $widget;
	}

	public static function get( string $id ): ?Widget_Base {
		self::init();
		return self::$widgets[ $id ] ?? null;
	}

	/** @return array<string,Widget_Base> */
	public static function all(): array {
		self::init();
		return self::$widgets;
	}

	/** For tests. */
	public static function reset(): void {
		self::$widgets = array();
		self::$ready   = false;
	}
}
