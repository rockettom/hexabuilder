<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Admin menu: Settings and Widgets.
 */
final class Menu {

	public const CAP = 'manage_options';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'register' ) );
		Settings_Screen::init();
		Widgets_Screen::init();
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
