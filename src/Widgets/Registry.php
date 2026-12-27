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
use HexaBuilder\Widgets\Free\Rating;
use HexaBuilder\Widgets\Free\Icon;
use HexaBuilder\Widgets\Free\Map;
use HexaBuilder\Widgets\Free\Breadcrumbs;
use HexaBuilder\Widgets\Free\Toc;
use HexaBuilder\Widgets\Free\Html;
use HexaBuilder\Widgets\Free\Image_Box;
use HexaBuilder\Widgets\Free\Carousel;
use HexaBuilder\Widgets\Free\Connector;
use HexaBuilder\Widgets\Free\Dimensions;
use HexaBuilder\Widgets\Free\Stamp;
use HexaBuilder\Widgets\Free\Brace;
use HexaBuilder\Widgets\Free\Winding_Path;
use HexaBuilder\Widgets\Free\Split_Image;
use HexaBuilder\Widgets\Free\Paper_Photo;
use HexaBuilder\Widgets\Free\Trait_Scale;
use HexaBuilder\Widgets\Free\Leaflet;
use HexaBuilder\Widgets\Free\Envelope;
use HexaBuilder\Widgets\Free\Metro_Line;
use HexaBuilder\Widgets\Free\Exploded_Layers;
use HexaBuilder\Widgets\Free\Photo_Letters;
use HexaBuilder\Widgets\Free\Text_Wrap;
use HexaBuilder\Widgets\Free\Accordion;
use HexaBuilder\Widgets\Free\Tabs;
use HexaBuilder\Widgets\Free\Testimonial;
use HexaBuilder\Widgets\Free\Icon_Box;
use HexaBuilder\Widgets\Free\Slider;
use HexaBuilder\Widgets\Free\Progress;
use HexaBuilder\Widgets\Free\Counter;
use HexaBuilder\Widgets\Free\Video;
use HexaBuilder\Widgets\Free\Gallery;
use HexaBuilder\Widgets\Free\Social_Icons;
use HexaBuilder\Widgets\Free\Shortcode;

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

		$widgets = array( new Heading(), new Text(), new Button(), new Image(), new Spacer(), new Divider(), new Icon_List(), new Stats(), new Notice(), new Quote(), new Video(), new Gallery(), new Social_Icons(), new Shortcode(), new Rating(), new Icon(), new Map(), new Breadcrumbs(), new Toc(), new Html(), new Image_Box(), new Carousel(), new Connector(), new Dimensions(), new Stamp(), new Brace(), new Winding_Path(), new Split_Image(), new Paper_Photo(), new Trait_Scale(), new Leaflet(), new Envelope(), new Metro_Line(), new Exploded_Layers(), new Photo_Letters(), new Text_Wrap(),
			new Accordion(), new Tabs(), new Testimonial(), new Icon_Box(), new Slider(), new Progress(), new Counter() );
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
