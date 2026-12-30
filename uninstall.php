<?php
/**
 * Uninstall: removes plugin data ONLY if "Delete all plugin data" is enabled.
 * Page content saved in post_content is never touched.
 *
 * @package HexaBuilder
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Recursively remove a directory.
 *
 * @param string $dir Directory path.
 */
function hexabuilder_uninstall_rmdir( $dir ) {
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
			hexabuilder_uninstall_rmdir( $path );
		} else {
			wp_delete_file( $path );
		}
	}
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	@rmdir( $dir );
}

/** Clean up the current site. */
function hexabuilder_uninstall_site() {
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
		'_hexa_section',
		'_hexa_global',
		'_hexa_tpl_type',
		'_hexa_tpl_term',
	);
	foreach ( $meta_keys as $key ) {
		delete_post_meta_by_key( $key );
	}

	// Content types of the PRO version, if it was used on this site (saved sections, post templates).
	$hexabuilder_own = get_posts(
		array(
			'post_type'   => array( 'hexa_section', 'hexa_template' ),
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);
	foreach ( $hexabuilder_own as $hexabuilder_own_id ) {
		wp_delete_post( (int) $hexabuilder_own_id, true );
	}

	$options = array(
		'hexa_settings',
		'hexa_site',
		'hexa_version',
		'hexa_migrated_from_wppb',
		'hexa_global_css_hash',
		'hexa_global_css_mode',
		'hexa_global_css_inline',
		'hexa_css_epoch',
		'hexa_prefix_migrated',
	);
	foreach ( $options as $option ) {
		delete_option( $option );
	}
	delete_transient( 'hexa_theme_css' );
	delete_transient( 'hexa_theme_css_2' );
	delete_transient( 'hexa_tpl_types' );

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
	hexabuilder_uninstall_rmdir( rtrim( (string) $uploads['basedir'], '/\\' ) . '/hxb' );
}

// Free and PRO share the same data: never delete it while another HexaBuilder copy is installed
// (e.g. this Free copy deleted after moving to PRO).
if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
foreach ( get_plugins() as $hexabuilder_file => $hexabuilder_data ) {
	if ( WP_UNINSTALL_PLUGIN !== $hexabuilder_file && 'hexabuilder' === ( $hexabuilder_data['TextDomain'] ?? '' ) ) {
		return;
	}
}

if ( is_multisite() ) {
	$hexabuilder_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $hexabuilder_sites as $hexabuilder_site_id ) {
		switch_to_blog( (int) $hexabuilder_site_id );
		hexabuilder_uninstall_site();
		restore_current_blog();
	}
} else {
	hexabuilder_uninstall_site();
}
