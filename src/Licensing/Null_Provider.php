<?php
namespace HexaBuilder\Licensing;

defined( 'ABSPATH' ) || exit;

/**
 * Free build: no licence, no external calls.
 */
final class Null_Provider implements Provider {

	public function plan(): string {
		return 'free';
	}

	public function is_active(): bool {
		return false;
	}

	public function can( string $feature ): bool {
		return false;
	}

	public function site_limit(): ?int {
		return 1;
	}
}
