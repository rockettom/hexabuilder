<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Output of shortcodes from other plugins (contact forms, newsletters, ...).
 * Dynamic: the shortcode runs when the page is viewed, so its output is always current.
 * Only registered shortcodes are run; any other text is printed as plain, escaped text.
 */
final class Shortcode extends Widget_Base {

	private const MAX = 2000;

	public function id(): string {
		return 'hxb/shortcode';
	}

	public function title(): string {
		return __( 'Shortcode', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'shortcode.css' );
	}

	public function is_dynamic(): bool {
		return true;
	}

	public function fields(): array {
		return array(
			'code' => array(
				'type'    => 'textarea',
				'label'   => __( 'Shortcode, e.g. [contact-form-7 id="123"]', 'hexabuilder' ),
				'default' => '',
			),
		);
	}

	public function sanitize( array $data ): array {
		$clean         = parent::sanitize( $data );
		$clean['code'] = mb_substr( trim( (string) $clean['code'] ), 0, self::MAX );
		return $clean;
	}

	public function render( array $data, string $class ): string {
		$code = trim( (string) ( $data['code'] ?? '' ) );
		if ( '' === $code ) {
			return '';
		}
		$preview = 'hxb-preview' === $class;

		$out   = '';
		$found = 0;
		$pos   = 0;
		if ( preg_match_all( '/' . get_shortcode_regex() . '/', $code, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $match ) {
				// $m[1] / $m[6] are the "[[escaped]]" brackets: leave escaped shortcodes as text.
				$out  .= esc_html( substr( $code, $pos, $match[1] - $pos ) );
				$out  .= do_shortcode( $match[0] );
				$pos   = $match[1] + strlen( $match[0] );
				++$found;
			}
		}
		$out .= esc_html( substr( $code, $pos ) );

		if ( ! $found ) {
			if ( ! $preview ) {
				return '';
			}
			$out = '<p class="hxb-shortcode__note">' . esc_html__( 'No active shortcode found. Check the spelling and that the plugin that provides it is active.', 'hexabuilder' ) . '</p>';
		}

		return sprintf(
			'<div class="%s">%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-shortcode', $class ) ),
			$out // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text parts escaped above; shortcode output is the other plugin's responsibility, as in post content.
		);
	}
}
