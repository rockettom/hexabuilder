<?php
/**
 * Freemius SDK bootstrap (HexaBuilder PRO build only).
 *
 * Loaded by hexabuilder.php when the bundled SDK folder `freemius/` exists. The free build
 * published on WordPress.org does not contain the SDK and never loads this file.
 *
 * @package HexaBuilder
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'hexa_fs' ) ) {
	/**
	 * Freemius accessor.
	 *
	 * @return \Freemius
	 */
	function hexa_fs() {
		global $hexa_fs;

		if ( ! isset( $hexa_fs ) ) {
			require_once HEXA_DIR . 'freemius/start.php';

			$hexa_fs = fs_dynamic_init(
				array(
					'id'                  => '47504',
					'slug'                => 'hexabuilder',
					'premium_slug'        => 'hexabuilder-pro',
					'type'                => 'plugin',
					'public_key'          => 'pk_0e15df3e74e3a527977f9d20d9262',
					'is_premium'          => true,
					'premium_suffix'      => 'PRO',
					'has_premium_version' => true,
					'has_addons'          => false,
					'has_paid_plans'      => true,
					'menu'                => array(
						'slug'    => 'hexa-settings',
						'contact' => false,
						'support' => false,
					),
				)
			);
		}

		return $hexa_fs;
	}

	/** Uninstall cleanup (Freemius `after_uninstall` hook; this build has no uninstall.php). */
	function hexa_fs_uninstall_cleanup() {
		\HexaBuilder\Core\Uninstaller::run();
	}

	hexa_fs()->add_action( 'after_uninstall', 'hexa_fs_uninstall_cleanup' );
	do_action( 'hexa_fs_loaded' );
}
