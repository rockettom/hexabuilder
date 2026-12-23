<?php
namespace HexaBuilder\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Groups of widgets in the Add panel of the editor.
 */
final class Widget_Groups {

	private const GROUPS = array(
		'basic'   => array( 'hxb/heading', 'hxb/text', 'hxb/button', 'hxb/image', 'hxb/icon', 'hxb/icon-list', 'hxb/divider', 'hxb/spacer', 'hxb/shortcode' ),
		'media'   => array( 'hxb/gallery', 'hxb/video', 'hxb/map', 'hexa/slider', 'hexa/before-after', 'hexa/hotspots', 'hexa/logos' ),
		'content' => array( 'hxb/stats', 'hxb/notice', 'hxb/quote', 'hxb/rating', 'hxb/social', 'hxb/toc', 'hexa/accordion', 'hexa/tabs', 'hexa/testimonial', 'hexa/icon-box', 'hexa/progress', 'hexa/counter', 'hexa/pricing', 'hexa/price-switch', 'hexa/team', 'hexa/timeline', 'hexa/table', 'hexa/compare', 'hexa/steps', 'hexa/countdown', 'hexa/switcher', 'hexa/show-more' ),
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
}
