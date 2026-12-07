<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Optional "Upgrade to PRO" link: the Plugins list row and a link next to the planned packs.
 * No banners, no notices, no external requests - it is only a link to the product page.
 * Hidden while no product page URL is configured, and hidden by the PRO build once licensed.
 */
final class Upgrade {

	/** Product page. Empty until the page exists (then the link is not shown at all). */
	public const URL = '';

	public static function init(): void {
		add_filter( 'plugin_action_links_' . plugin_basename( HEXA_FILE ), array( self::class, 'action_links' ) );
	}

	/** Validated product page URL, or an empty string. */
	public static function url(): string {
		/**
		 * Filter the product page URL.
		 *
		 * @param string $url URL.
		 */
		$url = apply_filters( 'hexa_upgrade_url', self::URL );
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}
		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		return '' !== $url ? $url : '';
	}

	/** Whether the upgrade link may be shown. */
	public static function visible(): bool {
		/**
		 * Filter whether the upgrade link is shown (the PRO build turns it off for licensed sites).
		 *
		 * @param bool $show Show the link.
		 */
		return '' !== self::url() && (bool) apply_filters( 'hexa_show_upgrade', true );
	}

	/**
	 * @param array<int|string,string> $links Existing action links.
	 * @return array<int|string,string>
	 */
	public static function action_links( $links ): array {
		$links = is_array( $links ) ? $links : array();
		if ( self::visible() ) {
			$links['hexa_upgrade'] = '<a href="' . esc_url( self::url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Upgrade to PRO', 'hexabuilder' ) . '</a>';
		}
		return $links;
	}
}
