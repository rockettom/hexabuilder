<?php
namespace HexaBuilder\Core;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Builder\Storage;
use HexaBuilder\Builder\Css_Compiler;
use HexaBuilder\Builder\Css_Writer;

/**
 * One-time import of data created by the pre-release "WP Power Builder" (0.1.x / 0.2.0),
 * which used the wppb_ prefix. Runs once; the old plugin must be deactivated.
 */
final class Migrator {

	private const DONE = 'hexa_migrated_from_wppb';

	private const META_MAP = array(
		'_wppb_data'           => '_hexa_data',
		'_wppb_enabled'        => '_hexa_enabled',
		'_wppb_used'           => '_hexa_used',
		'_wppb_canvas'         => '_hexa_canvas',
		'_wppb_backup_content' => '_hexa_backup_content',
	);

	private const PREFIX_DONE = 'hexa_prefix_migrated';

	/** Option names used before 1.0.0 (prefix "hxb_"). */
	private const LEGACY_OPTIONS = array(
		'hxb_settings'            => 'hexa_settings',
		'hxb_version'             => 'hexa_version',
		'hxb_migrated_from_wppb'  => 'hexa_migrated_from_wppb',
		'hxb_global_css_hash'     => 'hexa_global_css_hash',
		'hxb_global_css_mode'     => 'hexa_global_css_mode',
		'hxb_global_css_inline'   => 'hexa_global_css_inline',
		'hxb_css_epoch'           => 'hexa_css_epoch',
	);

	/** Post meta keys used before 1.0.0. */
	private const LEGACY_META = array(
		'_hxb_data', '_hxb_enabled', '_hxb_used', '_hxb_canvas', '_hxb_template', '_hxb_backup_content',
		'_hxb_css_hash', '_hxb_css_mode', '_hxb_css_inline', '_hxb_css_stamp',
	);

	public static function init(): void {
		// Boot already runs on plugins_loaded, so a later-priority hook would never fire: call directly.
		self::upgrade_prefix();
		add_action( 'init', array( self::class, 'maybe_run' ), 20 );
	}

	/**
	 * One-time rename of options and post meta from the pre-1.0.0 "hxb_" prefix to "hexa_".
	 * Stored layouts, templates and settings are kept; page stylesheets are rebuilt lazily.
	 */
	public static function upgrade_prefix(): void {
		if ( get_option( self::PREFIX_DONE ) ) {
			return;
		}
		global $wpdb;

		foreach ( self::LEGACY_OPTIONS as $old => $new ) {
			$value = get_option( $old, null );
			if ( null !== $value ) {
				if ( false === get_option( $new, false ) ) {
					add_option( $new, $value );
				}
				delete_option( $old );
			}
		}
		foreach ( self::LEGACY_META as $old ) {
			$new = '_hexa_' . substr( $old, 5 );
			$wpdb->update( $wpdb->postmeta, array( 'meta_key' => $new ), array( 'meta_key' => $old ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time migration.
		}
		delete_transient( 'hxb_theme_css' );
		wp_cache_flush();
		Settings::reset_cache();
		update_option( self::PREFIX_DONE, time() );
		// Stylesheet stamps were renamed with the meta: force a lazy rebuild so file names and markup are current.
		Css_Writer::invalidate_all();
	}

	public static function maybe_run(): void {
		if ( get_option( self::DONE ) || ! is_admin() ) {
			return;
		}
		// The old plugin still active would re-render with old classes: wait until it is gone.
		if ( defined( 'WPPB_VERSION' ) ) {
			return;
		}
		self::run();
		update_option( self::DONE, time(), false );
	}

	public static function run(): void {
		global $wpdb;

		$old_settings = get_option( 'wppb_settings', null );
		if ( is_array( $old_settings ) && false === get_option( Settings::OPTION, false ) ) {
			add_option( Settings::OPTION, $old_settings );
			Settings::reset_cache();
		}

		foreach ( self::META_MAP as $old => $new ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_key' => $new ), array( 'meta_key' => $old ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time migration.
		}
		wp_cache_flush();

		Css_Writer::write_global( Css_Compiler::global_css( Settings::all() ) );

		// Re-render every migrated post so the stored HTML and CSS use the new class names.
		$ids = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => Storage::META_DATA, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time migration.
			)
		);
		foreach ( $ids as $id ) {
			$tree = Storage::load( (int) $id );
			if ( $tree ) {
				Storage::save( (int) $id, $tree );
			}
		}

		delete_option( 'wppb_settings' );
		delete_option( 'wppb_version' );
	}
}
