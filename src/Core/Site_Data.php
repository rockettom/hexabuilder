<?php
namespace HexaBuilder\Core;

defined( 'ABSPATH' ) || exit;

/**
 * What a site says about itself, entered once: logo, colours, company, contact details, the address for
 * notifications and legal pages. HexaAddOns modules and other extensions read it here; HexaThemes adds the
 * values of the skin in use with the filter "hexa_site_data".
 *
 * The logo is WordPress's own site logo and the privacy policy is the page from Settings > Privacy, so
 * nothing is stored twice.
 */
final class Site_Data {

	public const OPTION = 'hexa_site';

	/** @var array<string,string>|null */
	private static ?array $memo = null;

	/**
	 * Fields of "Texts and contact".
	 *
	 * @return array<string,array{type:string,label:string,help:string}>
	 */
	public static function fields(): array {
		return array(
			'company' => array( 'type' => 'text', 'label' => __( 'Company name', 'hexabuilder' ), 'help' => '' ),
			'phone'   => array( 'type' => 'text', 'label' => __( 'Phone number', 'hexabuilder' ), 'help' => '' ),
			'email'   => array( 'type' => 'email', 'label' => __( 'E-mail address', 'hexabuilder' ), 'help' => __( 'The one visitors see.', 'hexabuilder' ) ),
			'address' => array( 'type' => 'textarea', 'label' => __( 'Address', 'hexabuilder' ), 'help' => '' ),
			'tax_id'  => array( 'type' => 'text', 'label' => __( 'Tax number (VAT ID)', 'hexabuilder' ), 'help' => '' ),
			'notify'  => array( 'type' => 'email', 'label' => __( 'E-mail for notifications', 'hexabuilder' ), 'help' => __( 'Gets messages about bookings, payments, requests and the like. Empty: the administrator of the site.', 'hexabuilder' ) ),
			'terms'   => array( 'type' => 'page', 'label' => __( 'Terms and conditions', 'hexabuilder' ), 'help' => __( 'Modules that take payments, bookings or registrations ask people to accept this page.', 'hexabuilder' ) ),
			'privacy' => array( 'type' => 'page', 'label' => __( 'Privacy policy', 'hexabuilder' ), 'help' => __( 'The same page as in Settings > Privacy.', 'hexabuilder' ) ),
		);
	}

	/** @return array<string,string> Values as entered here, without those of a skin. */
	public static function stored(): array {
		$raw = get_option( self::OPTION, array() );
		$raw = is_array( $raw ) ? $raw : array();
		$out = array();
		foreach ( array( 'company', 'phone', 'email', 'address', 'tax_id', 'notify', 'terms' ) as $key ) {
			$out[ $key ] = is_scalar( $raw[ $key ] ?? '' ) ? (string) ( $raw[ $key ] ?? '' ) : '';
		}
		$out['privacy'] = (string) ( absint( get_option( 'wp_page_for_privacy_policy' ) ) ?: '' );
		$out['logo']    = (string) ( absint( get_theme_mod( 'custom_logo' ) ) ?: '' );
		// Colours count only when somebody has chosen them: the ones HexaBuilder starts with say nothing about the site.
		$tokens  = (array) Settings::stored()['tokens'];
		$default = Settings::defaults()['tokens'];
		foreach ( array( 'primary', 'secondary' ) as $name ) {
			$hex          = sanitize_hex_color( (string) ( $tokens[ 'color-' . $name ] ?? '' ) );
			$out[ $name ] = $hex && strtolower( $hex ) !== $default[ 'color-' . $name ] ? $hex : '';
		}
		return $out;
	}

	/** @return array<string,string> Values in use; '' = not given. */
	public static function all(): array {
		if ( null === self::$memo ) {
			$stored = self::stored();
			/**
			 * Data of the site: company, phone, email, address, tax_id, notify, terms, privacy (page IDs),
			 * logo (attachment ID), primary and secondary (hex colours). '' = not given.
			 *
			 * @param array<string,string> $stored Values.
			 */
			$all        = apply_filters( 'hexa_site_data', $stored );
			self::$memo = array_map( 'strval', array_merge( $stored, array_filter( is_array( $all ) ? $all : array(), 'is_scalar' ) ) );
			foreach ( array( 'primary', 'secondary' ) as $name ) {
				$hex = self::$memo[ $name ];
				self::$memo[ 'on_' . $name ] = '' === $hex ? '' : self::readable_on( $hex );
			}
		}
		return self::$memo;
	}

	public static function get( string $key ): string {
		return self::all()[ $key ] ?? '';
	}

	public static function reset(): void {
		self::$memo = null;
	}

	/** White or near-black, whichever is easier to read on a colour. */
	public static function readable_on( string $hex ): string {
		$hex = ltrim( $hex, '#' );
		$hex = 3 === strlen( $hex ) ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex;
		$sum = 0.0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
			$c    = hexdec( substr( $hex, 2 * $i, 2 ) ) / 255;
			$sum += $weight * ( $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4 );
		}
		// Contrast with white against contrast with #111827 (luminance 0.0094).
		return 1.05 / ( $sum + 0.05 ) >= ( $sum + 0.05 ) / 0.0594 ? '#ffffff' : '#111827';
	}

	/**
	 * Save what a form sent; keys that are not in it stay as they are. The caller checks the nonce and rights.
	 *
	 * @param array<string,mixed> $input Unslashed values: keys of fields(), "logo" and "tokens" (colours).
	 */
	public static function save( array $input ): void {
		$raw = get_option( self::OPTION, array() );
		$raw = is_array( $raw ) ? $raw : array();
		foreach ( self::fields() as $key => $field ) {
			if ( ! array_key_exists( $key, $input ) || ! is_scalar( $input[ $key ] ) ) {
				continue;
			}
			$value = trim( (string) $input[ $key ] );
			switch ( $field['type'] ) {
				case 'email':
					$value = (string) ( is_email( $value ) ?: '' );
					break;
				case 'page':
					$value = 'page' === get_post_type( absint( $value ) ) ? (string) absint( $value ) : '';
					break;
				case 'textarea':
					$value = sanitize_textarea_field( $value );
					break;
				default:
					$value = sanitize_text_field( $value );
			}
			if ( 'privacy' === $key ) {
				if ( current_user_can( 'manage_privacy_options' ) ) {
					update_option( 'wp_page_for_privacy_policy', absint( $value ) );
				}
				continue;
			}
			$raw[ $key ] = $value;
		}
		update_option( self::OPTION, $raw );

		if ( isset( $input['logo'] ) && is_scalar( $input['logo'] ) ) {
			$logo = absint( $input['logo'] );
			if ( $logo && wp_attachment_is_image( $logo ) ) {
				set_theme_mod( 'custom_logo', $logo );
				update_option( 'site_logo', $logo );
			} elseif ( ! $logo ) {
				remove_theme_mod( 'custom_logo' );
				delete_option( 'site_logo' );
			}
		}
		if ( isset( $input['tokens'] ) && is_array( $input['tokens'] ) ) {
			$all = Settings::stored();
			foreach ( $input['tokens'] as $name => $value ) {
				if ( str_starts_with( (string) $name, 'color-' ) && isset( $all['tokens'][ $name ] ) && is_scalar( $value ) ) {
					$all['tokens'][ $name ] = trim( (string) $value );
				}
			}
			update_option( Settings::OPTION, Settings::sanitize( $all ) );
			Settings::reset_cache();
		}
		self::reset();
	}
}
