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

	public function has_license(): bool {
		return false;
	}

	public function expires_at(): ?int {
		return null;
	}

	public function packs(): array {
		return array();
	}
}
