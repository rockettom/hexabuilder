<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Admin menu: Start, Settings and Widgets.
 */
final class Menu {

	public const CAP = 'manage_options';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		Start_Screen::init();
		Settings_Screen::init();
		Widgets_Screen::init();
	}

	/** Styles and script of the Start, Settings and Widgets screens (loaded nowhere else). */
	public static function assets(): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( (string) wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen.
		if ( ! in_array( $page, array( Start_Screen::PAGE, 'hexa-settings', 'hexa-widgets' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'hexa-admin', HEXA_URL . 'assets/admin/admin.css', array(), HEXA_VERSION );
		wp_enqueue_script( 'hexa-admin', HEXA_URL . 'assets/admin/admin.js', array(), HEXA_VERSION, true );
	}

	public static function register(): void {
		add_menu_page(
			__( 'HexaBuilder', 'hexabuilder' ),
			__( 'HexaBuilder', 'hexabuilder' ),
			self::CAP,
			'hexa-settings',
			array( Settings_Screen::class, 'render' ),
			'dashicons-layout',
			58
		);
		add_submenu_page(
			'hexa-settings',
			__( 'Settings', 'hexabuilder' ),
			__( 'Settings', 'hexabuilder' ),
			self::CAP,
			'hexa-settings',
			array( Settings_Screen::class, 'render' )
		);
		// First in the list, so a click on "HexaBuilder" opens it.
		add_submenu_page(
			'hexa-settings',
			__( 'Start', 'hexabuilder' ),
			__( 'Start', 'hexabuilder' ),
			self::CAP,
			Start_Screen::PAGE,
			array( Start_Screen::class, 'render' ),
			0
		);
		add_submenu_page(
			'hexa-settings',
			__( 'Widgets', 'hexabuilder' ),
			__( 'Widgets', 'hexabuilder' ),
			self::CAP,
			'hexa-widgets',
			array( Widgets_Screen::class, 'render' )
		);
	}
}
