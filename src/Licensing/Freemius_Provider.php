<?php
namespace HexaBuilder\Licensing;

defined( 'ABSPATH' ) || exit;

/**
 * Provider backed by the Freemius WordPress SDK.
 *
 * Only used when the SDK is present and initialised (Premium build). It reports facts and never
 * decides policy. Every SDK call is guarded, so a missing method degrades to "no licence"
 * instead of a fatal error.
 *
 * The Freemius dashboard has one paid plan (unique name "pro", one price, annual licence).
 */
final class Freemius_Provider implements Provider {

	/** Packs included in every paid plan (there is a single paid plan). */
	private const ALL_PACKS = array( 'essentials' ); // Add a pack here when its widgets exist.

	/** @var object Freemius instance (the object returned by the product's `hexa_fs()` function). */
	private object $fs;

	public function __construct( object $fs ) {
		$this->fs = $fs;
	}

	/** Build a provider from the global accessor if the SDK is loaded; null otherwise. */
	public static function detect(): ?self {
		if ( function_exists( 'hexa_fs' ) ) {
			$fs = hexa_fs();
			if ( is_object( $fs ) ) {
				return new self( $fs );
			}
		}
		return null;
	}

	private function license(): ?object {
		if ( method_exists( $this->fs, '_get_license' ) ) {
			$license = $this->fs->_get_license();
			return is_object( $license ) ? $license : null;
		}
		return null;
	}

	public function plan(): string {
		if ( ! $this->has_license() ) {
			return 'free';
		}
		if ( method_exists( $this->fs, 'is_plan' ) && $this->fs->is_plan( 'pro', true ) ) {
			return 'pro';
		}
		// Expired licences make is_plan() false: fall back to the plan the licence was bought for.
		if ( method_exists( $this->fs, 'get_plan' ) ) {
			$plan = $this->fs->get_plan();
			if ( is_object( $plan ) && isset( $plan->name ) && 'pro' === $plan->name ) {
				return 'pro';
			}
		}
		return $this->has_license() ? 'pro' : 'free';
	}

	public function has_license(): bool {
		return null !== $this->license();
	}

	public function expires_at(): ?int {
		$license = $this->license();
		if ( null === $license || empty( $license->expiration ) ) {
			return null; // Lifetime or none.
		}
		$ts = strtotime( (string) $license->expiration . ' UTC' );
		return false === $ts ? null : $ts;
	}

	public function packs(): array {
		return $this->has_license() ? self::ALL_PACKS : array();
	}
}
