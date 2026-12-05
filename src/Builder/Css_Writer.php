<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Core\Settings;

/**
 * Writes compiled CSS to wp-content/uploads/hxb/css/ and tracks versions.
 * If the file cannot be written, CSS is kept in the database and printed
 * in <head> instead (never in the body).
 */
final class Css_Writer {

	public const META_HASH   = '_hexa_css_hash';
	public const META_MODE   = '_hexa_css_mode';
	public const META_INLINE = '_hexa_css_inline';

	public const META_STAMP  = '_hexa_css_stamp';
	public const OPT_EPOCH   = 'hexa_css_epoch';

	public const OPT_GLOBAL_HASH   = 'hexa_global_css_hash';
	public const OPT_GLOBAL_MODE   = 'hexa_global_css_mode';
	public const OPT_GLOBAL_INLINE = 'hexa_global_css_inline';

	/** Identifies the rules a post's CSS was compiled with: plugin version + settings epoch. */
	public static function stamp(): string {
		return HEXA_VERSION . ':' . (int) get_option( self::OPT_EPOCH, 1 );
	}

	/** Mark all per-post CSS as outdated; each post is recompiled the next time it is viewed. */
	public static function invalidate_all(): void {
		update_option( self::OPT_EPOCH, (int) get_option( self::OPT_EPOCH, 1 ) + 1, false );
	}

	/**
	 * Compile a post's CSS now if it is outdated or its file is missing (cloned post, restored backup,
	 * cleaned uploads, plugin update, changed breakpoints). Cheap check, one post at a time, so a large
	 * site never rebuilds everything in a single request.
	 */
	public static function ensure_post( int $post_id ): void {
		$mode  = (string) get_post_meta( $post_id, self::META_MODE, true );
		$fresh = self::stamp() === (string) get_post_meta( $post_id, self::META_STAMP, true );
		if ( $fresh && ( 'file' !== $mode || is_file( self::post_file( $post_id ) ) ) ) {
			return;
		}
		$lock = 'hexa_css_lock_' . $post_id;
		if ( get_transient( $lock ) ) {
			return;
		}
		set_transient( $lock, 1, 30 );
		$tree = Storage::load( $post_id );
		if ( null !== $tree ) {
			self::write_post( $post_id, Css_Compiler::compile( $tree, (array) Settings::all()['breakpoints'] ) );
			update_post_meta( $post_id, self::META_STAMP, self::stamp() );
		}
		delete_transient( $lock );
	}

	public static function dir(): string {
		$u = wp_upload_dir( null, false );
		return rtrim( (string) $u['basedir'], '/\\' ) . '/hxb/css';
	}

	public static function url(): string {
		$u = wp_upload_dir( null, false );
		return rtrim( (string) $u['baseurl'], '/' ) . '/hxb/css';
	}

	public static function post_file( int $post_id ): string {
		return self::dir() . '/post-' . $post_id . '.css';
	}

	public static function post_url( int $post_id ): string {
		return self::url() . '/post-' . $post_id . '.css';
	}

	/**
	 * Persist CSS for a post.
	 *
	 * @return string "file", "inline" or "none".
	 */
	public static function write_post( int $post_id, string $css ): string {
		$file = self::post_file( $post_id );

		if ( '' === $css ) {
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
			}
			delete_post_meta( $post_id, self::META_HASH );
			delete_post_meta( $post_id, self::META_INLINE );
			update_post_meta( $post_id, self::META_MODE, 'none' );
			return 'none';
		}

		$hash = substr( md5( $css ), 0, 12 );
		update_post_meta( $post_id, self::META_HASH, $hash );

		if ( self::put( $file, $css ) ) {
			delete_post_meta( $post_id, self::META_INLINE );
			update_post_meta( $post_id, self::META_MODE, 'file' );
			return 'file';
		}

		update_post_meta( $post_id, self::META_INLINE, wp_slash( $css ) );
		update_post_meta( $post_id, self::META_MODE, 'inline' );
		return 'inline';
	}

	/**
	 * Persist the global design-token stylesheet.
	 *
	 * @return string "file" or "inline".
	 */
	public static function write_global( string $css ): string {
		$file = self::dir() . '/global.css';
		update_option( self::OPT_GLOBAL_HASH, substr( md5( $css ), 0, 12 ), false );

		if ( self::put( $file, $css ) ) {
			delete_option( self::OPT_GLOBAL_INLINE );
			update_option( self::OPT_GLOBAL_MODE, 'file', false );
			return 'file';
		}
		update_option( self::OPT_GLOBAL_INLINE, $css, false );
		update_option( self::OPT_GLOBAL_MODE, 'inline', false );
		return 'inline';
	}

	public static function delete_post( int $post_id ): void {
		$file = self::post_file( $post_id );
		if ( is_file( $file ) ) {
			wp_delete_file( $file );
		}
	}

	private static function put( string $file, string $css ): bool {
		$dir = dirname( $file );
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		return false !== @file_put_contents( $file, $css, LOCK_EX );
	}
}
