<?php
// TEST ONLY: fake PRO widget + switchable fake licence (option hexa_test_lic: none|active|grace|expired).
add_action( 'plugins_loaded', function () {
	if ( ! interface_exists( 'HexaBuilder\Licensing\Provider' ) ) { return; }
	add_filter( 'hexa_register_widgets', function ( $w ) {
		$w[] = new class extends HexaBuilder\Widgets\Widget_Base {
			public function id(): string { return 'hxb/pro-note'; }
			public function title(): string { return 'Pro Note'; }
			public function pack(): string { return 'essentials'; }
			public function fields(): array { return array( 'text' => array( 'type' => 'text', 'label' => 'Text', 'default' => '' ) ); }
			public function render( array $data, string $class ): string { return '<p class="' . esc_attr( $class ) . '">' . esc_html( $data['text'] ?? '' ) . '</p>'; }
		};
		return $w;
	} );
	add_filter( 'hexa_license_provider', function () {
		$mode = get_option( 'hexa_test_lic', 'none' );
		return new class( $mode ) implements HexaBuilder\Licensing\Provider {
			public function __construct( private string $m ) {}
			public function plan(): string { return 'none' === $this->m ? 'free' : 'pro'; }
			public function has_license(): bool { return 'none' !== $this->m; }
			public function expires_at(): ?int {
				return match ( $this->m ) { 'grace' => time() - 3 * DAY_IN_SECONDS, 'expired' => time() - 30 * DAY_IN_SECONDS, 'none' => null, default => time() + 90 * DAY_IN_SECONDS };
			}
			public function packs(): array { return 'none' === $this->m ? array() : array( 'essentials' ); }
		};
	} );
}, 11 );
