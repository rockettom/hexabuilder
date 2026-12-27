<?php
namespace HexaBuilder\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Groups of widgets in the Add panel of the editor.
 */
final class Widget_Groups {

	private const GROUPS = array(
		'basic'   => array( 'hxb/heading', 'hxb/text', 'hxb/button', 'hxb/image', 'hxb/icon', 'hxb/icon-list', 'hxb/divider', 'hxb/spacer', 'hxb/connector', 'hxb/brace', 'hxb/shortcode', 'hxb/html' ),
		'media'   => array( 'hxb/gallery', 'hxb/carousel', 'hxb/video', 'hxb/map', 'hxb/dimensions', 'hxb/split-image', 'hxb/paper-photo', 'hxb/layers', 'hxb/photo-letters', 'hxb/text-wrap', 'hexa/slider', 'hexa/before-after', 'hexa/hotspots', 'hexa/logos' ),
		'content' => array( 'hxb/stats', 'hxb/notice', 'hxb/quote', 'hxb/rating', 'hxb/stamp', 'hxb/path', 'hxb/trait-scale', 'hxb/leaflet', 'hxb/envelope', 'hxb/metro', 'hxb/social', 'hxb/toc', 'hexa/accordion', 'hexa/tabs', 'hexa/testimonial', 'hexa/icon-box', 'hxb/image-box', 'hexa/progress', 'hexa/counter', 'hexa/pricing', 'hexa/price-switch', 'hexa/team', 'hexa/timeline', 'hexa/table', 'hexa/compare', 'hexa/steps', 'hexa/countdown', 'hexa/switcher', 'hexa/show-more' ),
		'site'    => array( 'hxb/breadcrumbs', 'hexa/posts-grid', 'hexa/search', 'hexa/post-content', 'hexa/global' ),
	);

	/** @return array<string,string> Group => label, in the order of the panel. */
	public static function labels(): array {
		return array(
			'basic'   => __( 'Basics', 'hexabuilder' ),
			'media'   => __( 'Pictures and media', 'hexabuilder' ),
			'content' => __( 'Content blocks', 'hexabuilder' ),
			'forms'   => __( 'Forms and contact', 'hexabuilder' ),
			'site'    => __( 'Posts and site', 'hexabuilder' ),
			'shop'    => __( 'Shop and payments', 'hexabuilder' ),
			'other'   => __( 'Other', 'hexabuilder' ),
		);
	}

	public static function of( Widget_Base $widget ): string {
		$group = 'other';
		foreach ( self::GROUPS as $name => $ids ) {
			if ( in_array( $widget->id(), $ids, true ) ) {
				$group = $name;
				break;
			}
		}
		/**
		 * Group of a widget in the Add panel: basic, media, content, forms, site, shop or other.
		 *
		 * @param string      $group  Group.
		 * @param Widget_Base $widget Widget.
		 */
		$group = apply_filters( 'hexa_widget_group', $group, $widget );
		return is_string( $group ) && isset( self::labels()[ $group ] ) ? $group : 'other';
	}

	/** @return array<string,string> Plugin => label, in the order of the tabs of the Widgets screen. */
	public static function sources(): array {
		return array(
			'hexabuilder' => 'HexaBuilder',
			'hexaaddons'  => 'HexaAddOns',
			'other'       => __( 'Other plugins', 'hexabuilder' ),
		);
	}

	/** Plugin a widget comes from, told by the namespace of its ID. */
	public static function source( Widget_Base $widget ): string {
		$map = array(
			'hxb'  => 'hexabuilder',
			'hexa' => 'hexabuilder',
			'hxa'  => 'hexaaddons',
		);
		return $map[ strstr( $widget->id(), '/', true ) ] ?? 'other';
	}

	/** Whether the widget belongs to a paid edition (shown as a "PRO" label). */
	public static function is_pro( Widget_Base $widget ): bool {
		/**
		 * Whether a widget gets the "PRO" label.
		 *
		 * @param bool        $pro    Default: every HexaBuilder widget outside the free pack.
		 * @param Widget_Base $widget Widget.
		 */
		return (bool) apply_filters( 'hexa_widget_is_pro', 'hexabuilder' === self::source( $widget ) && 'free' !== $widget->pack(), $widget );
	}
}
