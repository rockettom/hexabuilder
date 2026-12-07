<?php
namespace HexaBuilder\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a suggested paragraph to the site's Privacy Policy guide.
 */
final class Privacy {

	public static function init(): void {
		add_action( 'admin_init', array( self::class, 'add_policy_content' ) );
	}

	public static function add_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$text  = '<h2>' . esc_html__( 'HexaBuilder', 'hexabuilder' ) . '</h2>';
		$text .= '<p>' . esc_html__( 'The free version of HexaBuilder does not send any data to external servers and does not set cookies.', 'hexabuilder' ) . '</p>';
		$text .= '<p>' . esc_html__( 'If you activate a paid licence, the licensing service receives, only after your explicit consent: your site address, the licence key, and the versions of WordPress, PHP and the plugin. Usage statistics are never collected unless you opt in separately. You can deactivate the licence at any time.', 'hexabuilder' ) . '</p>';

		wp_add_privacy_policy_content( 'HexaBuilder', $text );
	}
}
