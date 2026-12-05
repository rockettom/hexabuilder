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
use HexaBuilder\Core\Migrator;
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

		add_action( 'init', array( self::class, 'load_textdomain' ) );
		add_action( 'init', array( Registry::class, 'init' ), 5 );

		Feature_Gate::init();
		add_filter( 'hexa_show_upgrade', static fn( $show ) => $show && 'free' === Feature_Gate::state() );
		Frontend::init();
		Canvas::init();
		Gutenberg_Bridge::init();
		Privacy::init();
		Migrator::init();
		Theme_Bridge::init();
		\HexaBuilder\Core\Site_Health::init();
		Revisions::init();
		Rest::init();
		// Settings can change outside wp-admin too (colour tokens saved from the editor via REST).
		add_action( 'update_option_' . \HexaBuilder\Core\Settings::OPTION, array( \HexaBuilder\Admin\Settings_Screen::class, 'on_update' ), 10, 2 );
		add_action( 'add_option_' . \HexaBuilder\Core\Settings::OPTION, array( \HexaBuilder\Admin\Settings_Screen::class, 'on_update' ), 10, 0 );

		if ( is_admin() ) {
			Menu::init();
			\HexaBuilder\Admin\Upgrade::init();
			Editor_Screen::init();
		}
	}

	public static function load_textdomain(): void {
		load_plugin_textdomain( 'hexabuilder', false, dirname( plugin_basename( HEXA_FILE ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- also distributed outside wp.org (bundled pl_PL).
	}
}
