<?php
namespace HexaBuilder\Licensing;

defined( 'ABSPATH' ) || exit;

/**
 * Licensing backend contract. The free build ships Null_Provider; the
 * Premium build supplies a Freemius-backed implementation via the
 * `hexa_license_provider` filter.
 */
interface Provider {

	/** Plan slug: "free", "personal", "business" or "agency". */
	public function plan(): string;

	/** Whether a valid (non-expired) licence is active. */
	public function is_active(): bool;

	/** Whether the plan includes a feature, e.g. "pack:woocommerce". */
	public function can( string $feature ): bool;

	/** Maximum number of sites, or null for unlimited. */
	public function site_limit(): ?int;
}
