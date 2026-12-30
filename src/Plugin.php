<?php
namespace HexaBuilder;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Admin\Menu;
use HexaBuilder\Builder\Canvas;
use HexaBuilder\Builder\Editor_Screen;
use HexaBuilder\Builder\Frontend;
use HexaBuilder\Builder\Revisions;
use HexaBuilder\Builder\Gutenberg_Bridge;
use HexaBuilder\Core\Privacy;
use HexaBuilder\Core\Theme_Bridge;
use HexaBuilder\Licensing\Feature_Gate;
use HexaBuilder\Rest\Rest;
use HexaBuilder\Widgets\Registry;

/**
 * Plugin bootstrap: wires all modules together.
 */
final class Plugin {

	private static bool $booted = false;

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		// An update copied over FTP or by a deployment tool does not run the activation hook: keep the stored version current.
		if ( get_option( 'hexa_version' ) !== HEXA_VERSION ) {
			update_option( 'hexa_version', HEXA_VERSION );
		}

		add_action( 'init', array( Registry::class, 'init' ), 5 );

		Feature_Gate::init();
		Frontend::init();
		Canvas::init();
		Gutenberg_Bridge::init();
		Privacy::init();
		Theme_Bridge::init();
		\HexaBuilder\Core\Site_Health::init();
		Revisions::init();
		Rest::init();
		// Settings can change outside wp-admin too (colour tokens saved from the editor via REST).
		add_action( 'update_option_' . \HexaBuilder\Core\Settings::OPTION, array( \HexaBuilder\Admin\Settings_Screen::class, 'on_update' ), 10, 2 );
		add_action( 'add_option_' . \HexaBuilder\Core\Settings::OPTION, array( \HexaBuilder\Admin\Settings_Screen::class, 'on_update' ), 10, 0 );

		\HexaBuilder\Admin\App_Menu::init();
		if ( is_admin() ) {
			Menu::init();
			\HexaBuilder\Admin\Upgrade::init();
			Editor_Screen::init();
		}

		/**
		 * HexaBuilder is loaded: add-ons hook in here (check HEXA_API_VERSION first).
		 */
		do_action( 'hexa_loaded' );
	}
}
