<?php
namespace HexaBuilder\Licensing;

defined( 'ABSPATH' ) || exit;

/**
 * Licensing backend contract. The Free build uses Null_Provider; the Premium build supplies
 * a Freemius-backed provider through the `hexa_license_provider` filter.
 *
 * A provider only reports facts. The policy (grace period, what is blocked) lives in
 * Feature_Gate so it is the same for every backend and easy to test.
 */
interface Provider {

	/** Plan slug: "free" or "pro". */
	public function plan(): string;

	/** Whether this site has a licence at all (valid or expired). */
	public function has_license(): bool;

	/** Licence expiry as a Unix timestamp, or null when there is none (free, lifetime). */
	public function expires_at(): ?int;

	/** Widget pack slugs included in the plan, e.g. "essentials". */
	public function packs(): array;
}
