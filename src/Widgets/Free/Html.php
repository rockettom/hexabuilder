<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Own HTML code in a chosen place of the page, e.g. a widget of another service.
 * Like the Custom HTML block of WordPress: users without the "unfiltered_html" capability can save only the
 * HTML allowed in posts. Code saved by somebody who has it stays as it is when they save the page.
 */
final class Html extends Widget_Base {

	private const MAX = 100000;

	/** Stand around the code in the saved page, so Frontend can keep content filters away from it. */
	public const START = '<!--hxb:html-->';
	public const END   = '<!--/hxb:html-->';

	public function id(): string {
		return 'hxb/html';
	}

	public function title(): string {
		return __( 'HTML', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'html.css' );
	}

	public function fields(): array {
		return array(
			'code' => array(
				'type'    => 'code',
				'label'   => __( 'HTML code', 'hexabuilder' ),
				'default' => '',
				'hint'    => current_user_can( 'unfiltered_html' )
					? __( 'Scripts and embedded frames run on the page, not in the editor.', 'hexabuilder' )
					: __( 'Your account can add only basic HTML. Scripts, styles and embedded frames are removed when you save.', 'hexabuilder' ),
			),
		);
	}

	public function sanitize( array $data ): array {
		$clean         = parent::sanitize( $data );
		$clean['code'] = mb_substr( trim( (string) $clean['code'] ), 0, self::MAX );
		return $clean;
	}

	public function guard( array $data, array $stored ): array {
		if ( ! current_user_can( 'unfiltered_html' ) && ( $stored['code'] ?? null ) !== $data['code'] ) {
			$data['code'] = self::basic( $data['code'] );
		}
		return $data;
	}

	/** The HTML allowed in posts; scripts and styles go together with their content. */
	private static function basic( string $code ): string {
		return trim( wp_kses_post( (string) preg_replace( '#<(script|style)\b[^>]*>.*?(</\1\s*>|$)#is', '', $code ) ) );
	}

	public function render( array $data, string $class ): string {
		$code = trim( (string) ( $data['code'] ?? '' ) );
		if ( '' === $code ) {
			return '';
		}
		if ( 'hxb-preview' === $class ) {
			// The editor never runs code from the layout: it could come from an imported file.
			$basic = self::basic( $code );
			if ( preg_match( '#<(script|style|iframe|object|embed|link|form|input)\b#i', $code ) || '' === $basic ) {
				$basic .= '<p class="hxb-html__note">' . esc_html__( 'This code has parts that work only on the page. Use Preview to see them.', 'hexabuilder' ) . '</p>';
			}
			$code = $basic;
		} else {
			$code = self::START . $code . self::END;
		}
		return sprintf(
			'<div class="%s">%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-html', $class ) ),
			$code // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- own code of a user with "unfiltered_html", else filtered in guard().
		);
	}
}
