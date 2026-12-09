<?php
namespace HexaBuilder\Licensing;

defined( 'ABSPATH' ) || exit;

/**
 * Single place that decides whether premium features may be used or edited.
 *
 * States:
 *  - free       no licence
 *  - active     licence valid
 *  - grace      licence expired less than GRACE_DAYS ago: still works, renew soon
 *  - expired    licence expired and grace is over
 *
 * Only "active" and "grace" allow editing premium widgets. Published pages are never affected:
 * rendering does not consult this class.
 */
final class Feature_Gate {

	public const GRACE_DAYS = 14;

	/** Packs sold with the HexaBuilder PRO licence. Any other pack belongs to an add-on plugin. */
	public const BUILTIN_PACKS = array( 'essentials' );

	private static ?Provider $provider = null;

	/** @var array<string,mixed>|null */
	private static ?array $status = null;

	public static function init(): void {
		self::$provider = null;
		self::$status   = null;
	}

	/** Replace the provider (tests, or code that wires its own backend). Null = detect again. */
	public static function set_provider( ?Provider $provider ): void {
		self::$provider = $provider;
		self::$status   = null;
	}

	public static function provider(): Provider {
		if ( null === self::$provider ) {
			/**
			 * Filter the licensing provider (Premium build only).
			 *
			 * @param Provider $provider Provider instance.
			 */
			$provider       = apply_filters( 'hexa_license_provider', ( class_exists( Freemius_Provider::class ) ? Freemius_Provider::detect() : null ) ?? new Null_Provider() );
			self::$provider = $provider instanceof Provider ? $provider : new Null_Provider();
		}
		return self::$provider;
	}

	/**
	 * Current licence status.
	 *
	 * @param int|null $now Unix time (tests only; null = now, and the result is cached per request).
	 * @return array{state:string,plan:string,expires_at:?int,grace_until:?int,packs:string[]}
	 */
	public static function status( ?int $now = null ): array {
		if ( null === $now && null !== self::$status ) {
			return self::$status;
		}
		$cache = null === $now;
		$now   = $now ?? time();
		$p     = self::provider();

		$expires = $p->expires_at();
		$grace   = null !== $expires ? $expires + self::GRACE_DAYS * DAY_IN_SECONDS : null;

		if ( ! $p->has_license() ) {
			$state = 'free';
		} elseif ( null === $expires || $now <= $expires ) {
			$state = 'active';
		} elseif ( null !== $grace && $now <= $grace ) {
			$state = 'grace';
		} else {
			$state = 'expired';
		}

		$status = array(
			'state'        => $state,
			'plan'         => $p->plan(),
			'expires_at'   => $expires,
			'grace_until'  => $grace,
			'packs'        => array_values( array_map( 'strval', $p->packs() ) ),
		);
		if ( $cache ) {
			self::$status = $status;
		}
		return $status;
	}

	/** Freemius account page (renew / manage licence) in the PRO build; empty string otherwise. */
	public static function account_url(): string {
		if ( function_exists( 'hexa_fs' ) ) {
			$fs = hexa_fs();
			if ( is_object( $fs ) && method_exists( $fs, 'get_account_url' ) ) {
				return (string) $fs->get_account_url();
			}
		}
		return '';
	}

	public static function state(): string {
		return self::status()['state'];
	}

	/** Whether the plan includes a pack (regardless of the licence state). */
	public static function owns_pack( string $pack ): bool {
		if ( 'free' === $pack ) {
			return true;
		}
		if ( ! in_array( $pack, self::BUILTIN_PACKS, true ) ) {
			return self::addon_can_edit( $pack );
		}
		return in_array( $pack, self::status()['packs'], true );
	}

	/**
	 * Whether widgets of a pack may be added or changed. Free widgets: always.
	 * Premium widgets: only with a licence that is active or in its grace period.
	 */
	public static function can_edit_pack( string $pack, ?int $now = null ): bool {
		if ( 'free' === $pack ) {
			return true;
		}
		if ( ! in_array( $pack, self::BUILTIN_PACKS, true ) ) {
			return self::addon_can_edit( $pack );
		}
		$status = self::status( $now );
		return in_array( $status['state'], array( 'active', 'grace' ), true ) && in_array( $pack, $status['packs'], true );
	}

	/**
	 * Widgets of an add-on pack (HexaAddOns or a third-party plugin) are licensed by that add-on.
	 * Without an answer they stay locked: they still render and can be removed, never edited.
	 * The filter is not asked about HexaBuilder's own packs, so it cannot unlock them.
	 */
	private static function addon_can_edit( string $pack ): bool {
		/**
		 * Whether widgets of an add-on pack may be added or changed.
		 *
		 * @param bool   $can  Default false.
		 * @param string $pack Pack slug returned by the widgets' pack().
		 */
		return true === apply_filters( 'hexa_can_edit_pack', false, $pack );
	}

	/** Generic feature check: "pack:<slug>". Unknown features are denied. */
	public static function can( string $feature ): bool {
		if ( str_starts_with( $feature, 'pack:' ) ) {
			return self::can_edit_pack( substr( $feature, 5 ) );
		}
		return false;
	}
}
