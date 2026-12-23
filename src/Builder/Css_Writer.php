<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Registry;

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
		return HEXA_VERSION . ':' . (int) get_option( self::OPT_EPOCH, 1 ) . ':' . (string) get_option( self::OPT_GLOBAL_HASH, '' );
	}

	/** Stamp of one post's stylesheet; extensions add what else it depends on (e.g. global elements). */
	public static function post_stamp( int $post_id ): string {
		$stamp = self::stamp();
		// Widgets that are not available now have no CSS in the file: rebuild it when they come back.
		$used = get_post_meta( $post_id, Storage::META_USED, true );
		$off  = array_filter( is_array( $used ) ? $used : array(), static fn( $id ): bool => null === Registry::get( (string) $id ) );
		if ( $off ) {
			$stamp .= ':off' . substr( md5( implode( ',', $off ) ), 0, 8 );
		}
		return (string) apply_filters( 'hexa_css_stamp', $stamp, $post_id );
	}

	/**
	 * Everything a page needs in one stylesheet: base styles, design tokens, the CSS of the widgets
	 * used on the page and the page's own layout. One request instead of one per widget.
	 */
	public static function bundle( int $post_id, string $page_css ): string {
		$parts = array();
		$read  = static function ( string $file ): string {
			return is_readable( $file ) ? trim( (string) file_get_contents( $file ) ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		};
		$parts[] = $read( HEXA_DIR . 'assets/frontend/core.css' );
		$parts[] = trim( Css_Compiler::global_css( Settings::all() ) );
		foreach ( Storage::used_widgets( $post_id ) as $widget_id ) {
			$widget = Registry::get( (string) $widget_id );
			$assets = $widget ? $widget->assets() : array();
			if ( $widget && ! empty( $assets['css'] ) && str_ends_with( (string) $assets['css'], '.css' ) ) {
				$file = $widget->asset_path( (string) $assets['css'] );
				if ( '' !== $file ) {
					$parts[] = $read( $file );
				}
			}
		}
		$parts[] = trim( $page_css );
		/**
		 * Filter the parts of a page's stylesheet (extensions add their CSS here).
		 *
		 * @param string[] $parts   CSS parts in order.
		 * @param int      $post_id Post ID.
		 */
		$parts = array_map( 'strval', (array) apply_filters( 'hexa_page_css', $parts, $post_id ) );
		return implode( "\n", array_filter( $parts, static fn( string $p ): bool => '' !== $p ) ) . "\n";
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
		$fresh = self::post_stamp( $post_id ) === (string) get_post_meta( $post_id, self::META_STAMP, true );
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
			update_post_meta( $post_id, self::META_STAMP, self::post_stamp( $post_id ) );
		}
		delete_transient( $lock );
	}

	public static function dir(): string {
		$u = wp_upload_dir( null, false );
		return rtrim( (string) $u['basedir'], '/\\' ) . '/hxb/css';
	}

	/**
	 * Address of the CSS folder in the scheme of the current request: a site whose address is saved
	 * as http:// but viewed over https:// would otherwise get stylesheets the browser blocks as mixed content.
	 */
	public static function url(): string {
		$u = wp_upload_dir( null, false );
		return set_url_scheme( rtrim( (string) $u['baseurl'], '/' ) . '/hxb/css' );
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
		$css  = self::bundle( $post_id, $css );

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
		// Empty index files so servers that list folders do not reveal the post IDs of the stylesheets.
		foreach ( array( $dir, dirname( $dir ) ) as $folder ) {
			if ( ! is_file( $folder . '/index.php' ) ) {
				@file_put_contents( $folder . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged
			}
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		return false !== @file_put_contents( $file, $css, LOCK_EX );
	}
}
