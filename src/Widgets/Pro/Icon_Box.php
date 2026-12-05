<?php
namespace HexaBuilder\Widgets\Pro;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Feature card: built-in SVG icon, heading and text. */
final class Icon_Box extends Widget_Base {

	/** 24x24 stroke icons (original simple paths). */
	private const ICONS = array(
		'check'  => 'M5 12.5l4.5 4.5L19 7.5',
		'star'   => 'M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.9L12 16.9 6.8 19.7l1-5.9L3.5 9.7l5.9-.8z',
		'heart'  => 'M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.4 4.3 4.3 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10z',
		'bolt'   => 'M13 3L5 13.5h6L10 21l8-10.5h-6z',
		'shield' => 'M12 3l7 3v5.5c0 4.4-3 7.6-7 9.5-4-1.9-7-5.1-7-9.5V6z',
		'clock'  => 'M12 7v5l3.5 2M12 3.5a8.5 8.5 0 1 0 0 17 8.5 8.5 0 0 0 0-17z',
		'mail'   => 'M4 6.5h16v11H4zM4 7l8 6 8-6',
		'phone'  => 'M6 4h3l1.5 4-2 1.3a10 10 0 0 0 5.2 5.2L15 12.5l4 1.5v3a2 2 0 0 1-2 2A13 13 0 0 1 4 6a2 2 0 0 1 2-2z',
		'pin'    => 'M12 21s6.5-5.7 6.5-11A6.5 6.5 0 0 0 5.5 10C5.5 15.3 12 21 12 21zM12 12.2a2.2 2.2 0 1 0 0-4.4 2.2 2.2 0 0 0 0 4.4z',
		'users'  => 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM3.5 19a5.5 5.5 0 0 1 11 0M16 5.3a3 3 0 0 1 0 5.4M17.5 14a5 5 0 0 1 3 5',
		'gift'   => 'M4 10h16v10H4zM3 7h18v3H3zM12 7v13M12 7c-1-3-5-3.5-5-1.2C7 7 9 7 12 7zm0 0c1-3 5-3.5 5-1.2C17 7 15 7 12 7z',
		'chart'  => 'M4 20V4M4 20h16M8 16v-4M12 16V8M16 16v-6',
	);

	public function id(): string {
		return 'hexa/icon-box';
	}

	public function title(): string {
		return __( 'Icon box', 'hexabuilder' );
	}

	public function pack(): string {
		return 'essentials';
	}

	public function assets(): array {
		return array( 'css' => 'icon-box.css' );
	}

	public function fields(): array {
		$icons = array( 'none' => __( 'No icon', 'hexabuilder' ) );
		foreach ( array_keys( self::ICONS ) as $key ) {
			$icons[ $key ] = ucfirst( $key );
		}
		return array(
			'icon'    => array( 'type' => 'select', 'label' => __( 'Icon', 'hexabuilder' ), 'default' => 'star', 'options' => $icons ),
			'title'   => array( 'type' => 'text', 'label' => __( 'Heading', 'hexabuilder' ), 'default' => '' ),
			'text'    => array( 'type' => 'richtext', 'label' => __( 'Text', 'hexabuilder' ), 'default' => '' ),
			'url'     => array( 'type' => 'url', 'label' => __( 'Link (optional)', 'hexabuilder' ), 'default' => '' ),
			'align'   => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'hexabuilder' ),
				'default' => 'left',
				'options' => array(
					'left'   => __( 'Left', 'hexabuilder' ),
					'center' => __( 'Center', 'hexabuilder' ),
				),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$title = (string) ( $data['title'] ?? '' );
		$text  = (string) ( $data['text'] ?? '' );
		if ( '' === $title && '' === $text ) {
			return '';
		}
		$icon = '';
		$key  = (string) ( $data['icon'] ?? 'none' );
		if ( isset( self::ICONS[ $key ] ) ) {
			$icon = '<svg class="hxb-ibox__icon" viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( self::ICONS[ $key ] ) . '"/></svg>';
		}
		$url     = (string) ( $data['url'] ?? '' );
		$heading = '' !== $title ? '<h3 class="hxb-ibox__title">' . ( '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '</h3>' : '';
		$align   = 'center' === ( $data['align'] ?? '' ) ? 'hxb-align-center' : '';

		return sprintf(
			'<div class="%s">%s%s%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-ibox', $align, $class ) ),
			$icon, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup, attribute escaped.
			$heading, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			'' !== $text ? '<div class="hxb-ibox__text">' . wpautop( wp_kses_post( $text ) ) . '</div>' : ''
		);
	}
}
