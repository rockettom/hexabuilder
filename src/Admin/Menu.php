<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Admin menu: registers the screens. App_Menu then shows them, with those of HexaThemes and HexaAddOns, as one "HexaApp".
 */
final class Menu {

	public const CAP = 'manage_options';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		Start_Screen::init();
		Settings_Screen::init();
		Widgets_Screen::init();
		Site_Screen::init();
		Help_Page::init();
	}

	/** Styles and script of the Start, Settings and Widgets screens (loaded nowhere else). */
	public static function assets(): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( (string) wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the screen.
		if ( ! in_array( $page, array( Licences_Screen::PAGE, Start_Screen::PAGE, 'hexa-settings', 'hexa-widgets', Site_Screen::BRAND, Site_Screen::CONTACT ), true ) ) {
			return;
		}
		self::enqueue();
		if ( Site_Screen::BRAND === $page ) {
			wp_enqueue_media();
		}
	}

	/** Also for a plugin that prints Site_Screen::rows() on its own screen. */
	public static function enqueue(): void {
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
		$more = array(
			Licences_Screen::PAGE => array( __( 'Licences', 'hexabuilder' ), array( Licences_Screen::class, 'render' ) ),
			Site_Screen::BRAND    => array( __( 'Logo and colours', 'hexabuilder' ), array( Site_Screen::class, 'render' ) ),
			Site_Screen::CONTACT  => array( __( 'Texts and contact', 'hexabuilder' ), array( Site_Screen::class, 'render' ) ),
		);
		foreach ( $more as $slug => list( $title, $render ) ) {
			add_submenu_page( 'hexa-settings', $title, $title, self::CAP, $slug, $render );
		}
	}
}
