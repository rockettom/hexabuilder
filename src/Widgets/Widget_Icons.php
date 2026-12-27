<?php
namespace HexaBuilder\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Icons of the widgets in the Add panel, the layers and the Widgets screen (a small file, not the full icon set).
 */
final class Widget_Icons {

	private const ICONS = array(
		'hxb/heading'          => 'heading-1',
		'hxb/text'             => 'text-align-start',
		'hxb/button'           => 'mouse-pointer-click',
		'hxb/image'            => 'image',
		'hxb/spacer'           => 'move-vertical',
		'hxb/divider'          => 'separator-horizontal',
		'hxb/icon-list'        => 'list-checks',
		'hxb/stats'            => 'hash',
		'hxb/notice'           => 'info',
		'hxb/quote'            => 'quote',
		'hxb/video'            => 'circle-play',
		'hxb/gallery'          => 'images',
		'hxb/social'           => 'thumbs-up',
		'hxb/shortcode'        => 'brackets',
		'hxb/rating'           => 'star',
		'hxb/icon'             => 'face-slightly-smiling',
		'hxb/map'              => 'map',
		'hxb/breadcrumbs'      => 'chevrons-right',
		'hxb/toc'              => 'table-of-contents',
		'hxb/html'             => 'code-xml',
		'hxb/image-box'        => 'id-card',
		'hxb/carousel'         => 'gallery-horizontal-end',
		'hxb/connector'        => 'spline',
		'hxb/dimensions'       => 'ruler-dimension-line',
		'hxb/stamp'            => 'stamp',
		'hxb/brace'              => 'braces',
		'hxb/path'               => 'route',
		'hxb/split-image'        => 'blinds',
		'hxb/paper-photo'        => 'sticky-note',
		'hxb/trait-scale'        => 'sliders-horizontal',
		'hxb/leaflet'          => 'map',
		'hxb/envelope'         => 'mail-open',
		'hxb/metro'            => 'train-front',
		'hxb/layers'           => 'layers',
		'hxb/photo-letters'    => 'case-upper',
		'hxb/text-wrap'        => 'panel-left-dashed',
		'hexa/accordion'       => 'list-collapse',
		'hexa/tabs'            => 'app-window',
		'hexa/testimonial'     => 'message-square-quote',
		'hexa/icon-box'        => 'square-star',
		'hexa/slider'          => 'gallery-horizontal',
		'hexa/progress'        => 'chart-bar',
		'hexa/counter'         => 'gauge',
		'hexa/pricing'         => 'badge-dollar-sign',
		'hexa/posts-grid'      => 'layout-grid',
		'hexa/price-switch'    => 'toggle-left',
		'hexa/team'            => 'user-round',
		'hexa/logos'           => 'award',
		'hexa/timeline'        => 'git-commit-vertical',
		'hexa/table'           => 'table',
		'hexa/compare'         => 'table-2',
		'hexa/steps'           => 'list-ordered',
		'hexa/before-after'    => 'columns-2',
		'hexa/countdown'       => 'timer',
		'hexa/switcher'        => 'arrow-left-right',
		'hexa/show-more'       => 'text-wrap',
		'hexa/hotspots'        => 'scan-search',
		'hexa/search'          => 'search',
		'hexa/post-content'    => 'file-text',
		'hexa/global'          => 'globe',
	);

	private const SHAPES = array(
		'path'     => array( 'd' => true, 'fill' => true ),
		'circle'   => array( 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true ),
		'rect'     => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'fill' => true ),
		'line'     => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ),
		'ellipse'  => array( 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true ),
		'polyline' => array( 'points' => true ),
		'polygon'  => array( 'points' => true ),
	);

	/** @var array<string,string>|null Icon name => inner SVG markup. */
	private static ?array $markup = null;

	private static function markup( string $name ): string {
		if ( null === self::$markup ) {
			$file         = dirname( __DIR__, 2 ) . '/assets/icons/ui.php';
			$data         = is_readable( $file ) ? include $file : array();
			self::$markup = is_array( $data ) ? $data : array();
		}
		return (string) ( self::$markup[ $name ] ?? '' );
	}

	/** Icon of a widget: SVG shapes on a 24 x 24 grid, drawn with a 2 px stroke in the current colour. */
	public static function of( Widget_Base $widget ): string {
		$default = self::markup( self::ICONS[ $widget->id() ] ?? 'box' );
		/**
		 * Icon of a widget in the editor and on the Widgets screen.
		 *
		 * @param string      $shapes SVG shapes without the <svg> element (24 x 24 grid, stroked).
		 * @param Widget_Base $widget Widget.
		 */
		$shapes = apply_filters( 'hexa_widget_icon', $default, $widget );
		return is_string( $shapes ) && $shapes !== $default ? wp_kses( $shapes, self::SHAPES ) : $default;
	}

	/** Complete inline SVG around the shapes of an icon. */
	public static function svg( string $shapes, int $size = 20 ): string {
		return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $shapes . '</svg>';
	}

	/** Icon of a HexaBuilder widget by its ID, also when it is not installed (the list of PRO widgets in the free version). */
	public static function by_id( string $id ): string {
		return self::markup( self::ICONS[ $id ] ?? 'box' );
	}
}
