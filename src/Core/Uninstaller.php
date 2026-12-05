<?php
namespace HexaBuilder\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Removes plugin data ONLY if "Delete all plugin data" is enabled.
 * Page content saved in post_content is never touched.
 *
 * The PRO build has no uninstall.php (Freemius requires the `after_uninstall` hook instead), so
 * this class is called from that hook (see src/Licensing/freemius-init.php).
 */
final class Uninstaller {

	/** Clean up every site of the network (or the single site). */
	public static function run(): void {
		// Free and PRO share the same data: never delete it while the other copy is still installed
		// (e.g. Free deleted after moving to PRO).
		if ( self::other_copy_installed( defined( 'HEXA_FILE' ) ? plugin_basename( HEXA_FILE ) : '' ) ) {
			return;
		}
		if ( is_multisite() ) {
			$sites = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);
			foreach ( $sites as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::clean_site();
				restore_current_blog();
			}
		} else {
			self::clean_site();
		}
	}

	/** True when another installed plugin is a HexaBuilder copy (same text domain). */
	public static function other_copy_installed( string $self ): bool {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( get_plugins() as $file => $data ) {
			if ( $file !== $self && 'hexabuilder' === ( $data['TextDomain'] ?? '' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Recursively remove a directory.
	 *
	 * @param string $dir Directory path.
	 */
	private static function rmdir( string $dir ): void {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$items = scandir( $dir );
		if ( false === $items ) {
			return;
		}
		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}
			$path = $dir . '/' . $item;
			if ( is_dir( $path ) && ! is_link( $path ) ) {
				self::rmdir( $path );
			} else {
				wp_delete_file( $path );
			}
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		@rmdir( $dir );
	}

	/** Clean up the current site. */
	private static function clean_site(): void {
		$settings = get_option( 'hexa_settings' );
		if ( ! is_array( $settings ) || empty( $settings['delete_data'] ) ) {
			return;
		}

		$meta_keys = array(
			'_hexa_data',
			'_hexa_enabled',
			'_hexa_used',
			'_hexa_canvas',
			'_hexa_css_hash',
			'_hexa_css_mode',
			'_hexa_css_inline',
			'_hexa_css_stamp',
			'_hexa_template',
			'_hexa_backup_content',
		);
		foreach ( $meta_keys as $key ) {
			delete_post_meta_by_key( $key );
		}

		$options = array(
			'hexa_settings',
			'hexa_version',
			'hexa_migrated_from_wppb',
			'hexa_global_css_hash',
			'hexa_global_css_mode',
			'hexa_global_css_inline',
			'hexa_css_epoch',
		);
		foreach ( $options as $option ) {
			delete_option( $option );
		}
		delete_transient( 'hexa_theme_css' );

		// Per-post CSS regeneration locks (short-lived transients).
		global $wpdb;
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_hexa_css_lock_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_hexa_css_lock_' ) . '%'
			)
		);

		$uploads = wp_upload_dir( null, false );
		self::rmdir( rtrim( (string) $uploads['basedir'], '/\\' ) . '/hxb' );
	}
}
