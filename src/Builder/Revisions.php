<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Makes WordPress revisions carry the builder layout, and rebuilds CSS/HTML after a restore.
 */
final class Revisions {

	private static bool $busy = false;

	public static function init(): void {
		add_filter( 'wp_post_revision_meta_keys', array( self::class, 'meta_keys' ) );
		add_action( 'wp_restore_post_revision', array( self::class, 'after_restore' ), 10, 2 );
	}

	/**
	 * @param array<int,string> $keys Meta keys copied into revisions.
	 * @return array<int,string>
	 */
	public static function meta_keys( $keys ): array {
		return array_values( array_unique( array_merge( (array) $keys, array( Storage::META_DATA, Storage::META_TEMPLATE ) ) ) );
	}

	/** After a restore the stored layout is the old one: re-render HTML and CSS from it. */
	public static function after_restore( $post_id, $revision_id ): void {
		unset( $revision_id );
		$post_id = (int) $post_id;
		if ( self::$busy || ! Storage::is_enabled( $post_id ) ) {
			return;
		}
		$tree = Storage::load( $post_id );
		if ( ! $tree ) {
			return;
		}
		self::$busy = true;
		Storage::save( $post_id, $tree );
		self::$busy = false;
	}
}
