<?php
namespace HexaBuilder\Core;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Builder\Css_Writer;
use HexaBuilder\Licensing\Feature_Gate;
use HexaBuilder\Widgets\Registry;

/**
 * WordPress Site Health integration: debug info and one direct test.
 * Only technical, non-sensitive values are reported.
 */
final class Site_Health {

	public static function init(): void {
		add_filter( 'debug_information', array( self::class, 'debug_information' ) );
		add_filter( 'site_status_tests', array( self::class, 'register_tests' ) );
	}

	/**
	 * @param array<string,mixed> $info Debug sections.
	 * @return array<string,mixed>
	 */
	public static function debug_information( $info ): array {
		$info     = is_array( $info ) ? $info : array();
		$settings = Settings::stored();
		$yes      = __( 'Yes', 'hexabuilder' );
		$no       = __( 'No', 'hexabuilder' );
		$disabled = (array) ( $settings['disabled_widgets'] ?? array() );
		$dir      = Css_Writer::dir();

		$info['hexabuilder'] = array(
			'label'  => __( 'HexaBuilder', 'hexabuilder' ),
			'fields' => array(
				'version'      => array( 'label' => __( 'Version', 'hexabuilder' ), 'value' => HEXA_VERSION ),
				'theme_type'   => array( 'label' => __( 'Theme type', 'hexabuilder' ), 'value' => Theme_Bridge::is_block_theme() ? __( 'Block theme', 'hexabuilder' ) : __( 'Classic theme', 'hexabuilder' ) ),
				'theme_integ'  => array( 'label' => __( 'Theme integration', 'hexabuilder' ), 'value' => ! empty( $settings['theme_integration'] ) ? $yes : $no ),
				'post_types'   => array( 'label' => __( 'Enabled post types', 'hexabuilder' ), 'value' => implode( ', ', array_map( 'sanitize_key', (array) $settings['post_types'] ) ) ),
				'pages'        => array( 'label' => __( 'Posts built with HexaBuilder', 'hexabuilder' ), 'value' => (string) self::built_count() ),
				'widgets'      => array( 'label' => __( 'Registered widgets', 'hexabuilder' ), 'value' => (string) count( Registry::all() ) ),
				'widgets_off'  => array( 'label' => __( 'Disabled widgets', 'hexabuilder' ), 'value' => (string) count( $disabled ) ),
				'css_dir'      => array( 'label' => __( 'CSS directory writable', 'hexabuilder' ), 'value' => self::css_writable() ? $yes : $no ),
				'css_dir_path' => array( 'label' => __( 'CSS directory', 'hexabuilder' ), 'value' => str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( $dir ) ) ),
				'license'      => array( 'label' => __( 'Licence state', 'hexabuilder' ), 'value' => Feature_Gate::state() ),
				'delete_data'  => array( 'label' => __( 'Delete data on uninstall', 'hexabuilder' ), 'value' => ! empty( $settings['delete_data'] ) ? $yes : $no ),
			),
		);
		return $info;
	}

	/**
	 * @param array<string,mixed> $tests Site Health tests.
	 * @return array<string,mixed>
	 */
	public static function register_tests( $tests ): array {
		$tests            = is_array( $tests ) ? $tests : array();
		$tests['direct']['hexabuilder_css'] = array(
			'label' => __( 'HexaBuilder CSS directory', 'hexabuilder' ),
			'test'  => array( self::class, 'test_css_dir' ),
		);
		return $tests;
	}

	/** @return array<string,mixed> */
	public static function test_css_dir(): array {
		$result = array(
			'label'       => __( 'HexaBuilder can write its CSS files', 'hexabuilder' ),
			'status'      => 'good',
			'badge'       => array( 'label' => __( 'HexaBuilder', 'hexabuilder' ), 'color' => 'blue' ),
			'description' => '<p>' . esc_html__( 'The uploads directory is writable, so styles are served as cached files.', 'hexabuilder' ) . '</p>',
			'actions'     => '',
			'test'        => 'hexabuilder_css',
		);
		if ( ! self::css_writable() ) {
			$result['status']      = 'recommended';
			$result['label']       = __( 'HexaBuilder cannot write its CSS files', 'hexabuilder' );
			$result['description'] = '<p>' . esc_html__( 'The uploads directory is not writable. HexaBuilder falls back to inline styles, which works but is slower. Check the permissions of wp-content/uploads.', 'hexabuilder' ) . '</p>';
		}
		return $result;
	}

	private static function css_writable(): bool {
		$uploads = wp_get_upload_dir();
		if ( ! empty( $uploads['error'] ) ) {
			return false;
		}
		$dir = Css_Writer::dir();
		return is_dir( $dir ) ? wp_is_writable( $dir ) : wp_is_writable( (string) $uploads['basedir'] );
	}

	private static function built_count(): int {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s", '_hexa_enabled', '1' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
