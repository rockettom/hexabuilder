<?php
/**
 * Plugin Name:       HexaBuilder
 * Plugin URI:        https://github.com/rockettom/hexabuilder
 * Description:       A fast, container-based page builder for WordPress. Clean HTML, static CSS files, no lock-in of your content.
 * Version:           1.6.4
 * Requires at least: 7.0
 * Requires PHP:      8.2
 * Author:            rockettom
 * Author URI:        https://profiles.wordpress.org/rockettom/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hexabuilder
 * Domain Path:       /languages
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

define( 'HEXA_VERSION', '1.6.4' );
define( 'HEXA_FILE', __FILE__ );
define( 'HEXA_DIR', plugin_dir_path( __FILE__ ) );
define( 'HEXA_URL', plugin_dir_url( __FILE__ ) );

if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>HexaBuilder requires PHP 8.2 or newer.</p></div>';
		}
	);
	return;
}

require_once HEXA_DIR . 'src/Core/Autoloader.php';
\HexaBuilder\Core\Autoloader::register( HEXA_DIR . 'src/' );

// PRO build: the Freemius SDK is bundled only in the licensed package.
if ( file_exists( HEXA_DIR . 'freemius/start.php' ) ) {
	require_once HEXA_DIR . 'src/Licensing/freemius-init.php';
	// PRO replaces Free: switch the Free copy off even if it is an older version without the guard above.
	if ( 'hexabuilder/hexabuilder.php' !== plugin_basename( HEXA_FILE ) ) {
		add_action( 'admin_init', 'hexabuilder_deactivate_free_copy' );
	}
}

register_activation_hook( HEXA_FILE, array( \HexaBuilder\Core\Activator::class, 'activate' ) );
add_action( 'plugins_loaded', array( \HexaBuilder\Plugin::class, 'boot' ) );
