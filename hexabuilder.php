<?php
/**
 * Plugin Name:       HexaBuilder
 * Plugin URI:        https://hexaapp.org/hexabuilder/
 * Description:       A fast, container-based page builder for WordPress. Clean HTML, static CSS files, no lock-in of your content.
 * Version:           1.10.0
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * Author:            HexaApp
 * Author URI:        https://hexaapp.org
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hexabuilder
 *
 * @package HexaBuilder
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'hexabuilder_deactivate_free_copy' ) ) {
	/** Switch off the wp.org Free copy (hexabuilder/hexabuilder.php) if it is active. */
	function hexabuilder_deactivate_free_copy() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active( 'hexabuilder/hexabuilder.php' ) ) {
			deactivate_plugins( 'hexabuilder/hexabuilder.php' );
		}
	}
}

// Free and PRO copies must never run together (same classes and constants).
// Plugins load in alphabetical order, so "hexabuilder-pro/" runs before "hexabuilder/": whichever copy
// gets here second, the wp.org Free copy is the one switched off.
if ( defined( 'HEXA_VERSION' ) ) {
	add_action( 'admin_init', 'hexabuilder_deactivate_free_copy' );
	add_action(
		'admin_notices',
		static function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'HexaBuilder Free and HexaBuilder PRO cannot run together. The Free version is switched off while PRO is active - reload this page.', 'hexabuilder' ) . '</p></div>';
			}
		}
	);
	return;
}

define( 'HEXA_VERSION', '1.10.0' );
define( 'HEXA_FILE', __FILE__ );
// Version of the extension API for add-ons (hexa_register_widgets, Widget_Base::asset_base(),
// hexa_can_edit_pack, hexa_pack_label, hexa_loaded). Raised only when that contract changes.
define( 'HEXA_API_VERSION', 1 );
define( 'HEXA_DIR', plugin_dir_path( __FILE__ ) );
define( 'HEXA_URL', plugin_dir_url( __FILE__ ) );

if ( version_compare( PHP_VERSION, '8.3', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>HexaBuilder requires PHP 8.3 or newer.</p></div>';
		}
	);
	return;
}

require_once HEXA_DIR . 'src/Core/Autoloader.php';
\HexaBuilder\Core\Autoloader::register( HEXA_DIR . 'src/' );

register_activation_hook( HEXA_FILE, array( \HexaBuilder\Core\Activator::class, 'activate' ) );
add_action( 'plugins_loaded', array( \HexaBuilder\Plugin::class, 'boot' ) );
