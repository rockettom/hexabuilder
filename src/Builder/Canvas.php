<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Page templates: "canvas" (no theme header/footer) and "wide" (full width, theme header/footer kept).
 */
final class Canvas {

	public static function init(): void {
		add_filter( 'template_include', array( self::class, 'template' ), 99 );
	}

	/**
	 * @param string $template Resolved template path.
	 */
	public static function template( $template ) {
		if ( ! is_singular() ) {
			return $template;
		}
		$post_id = (int) get_queried_object_id();
		if ( $post_id <= 0 || ! Storage::is_enabled( $post_id ) ) {
			return $template;
		}
		$mode = Storage::template( $post_id );
		if ( 'canvas' === $mode ) {
			return HEXA_DIR . 'templates/canvas.php';
		}
		if ( 'wide' === $mode ) {
			add_filter(
				'body_class',
				static function ( array $classes ): array {
					$classes[] = 'hxb-wide';
					return $classes;
				}
			);
			return HEXA_DIR . 'templates/wide.php';
		}
		return $template;
	}
}
