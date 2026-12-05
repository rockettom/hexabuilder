<?php
namespace HexaBuilder\Licensing;

defined( 'ABSPATH' ) || exit;

/**
 * Single place that decides whether a premium feature is available.
 */
final class Feature_Gate {

	private static ?Provider $provider = null;

	public static function init(): void {
		self::$provider = null;
	}

	public static function provider(): Provider {
		if ( null === self::$provider ) {
			/**
			 * Filter the licensing provider (Premium build only).
			 *
			 * @param Provider $provider Provider instance.
			 */
			$provider       = apply_filters( 'hexa_license_provider', new Null_Provider() );
			self::$provider = $provider instanceof Provider ? $provider : new Null_Provider();
		}
		return self::$provider;
	}

	public static function can( string $feature ): bool {
		return self::provider()->can( $feature );
	}
}
