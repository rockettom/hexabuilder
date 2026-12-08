<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Row of links to social profiles, e-mail and phone. Simple original line icons. */
final class Social_Icons extends Widget_Base {

	/** network => [label, 24x24 stroke path, brand colour] */
	public const NETWORKS = array(
		'facebook'  => array( 'Facebook', 'M14.5 7.8H16V4.8h-2.2C11.4 4.8 10 6.3 10 8.7V11H8v3h2v7h3v-7h2.3l.5-3H13V9.2c0-.9.4-1.4 1.5-1.4z', '#1877f2' ),
		'instagram' => array( 'Instagram', 'M8 3.5h8A4.5 4.5 0 0 1 20.5 8v8a4.5 4.5 0 0 1-4.5 4.5H8A4.5 4.5 0 0 1 3.5 16V8A4.5 4.5 0 0 1 8 3.5zM12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7zM17 6.9v.1', '#e4405f' ),
		'x'         => array( 'X', 'M4.5 4h4L19.5 20h-4zM19 4l-5.9 6.6M10.9 13.4L5 20', '#000000' ),
		'youtube'   => array( 'YouTube', 'M3.6 8.2c.2-1.6 1.2-2.6 2.8-2.8C8.2 5.2 10 5 12 5s3.8.2 5.6.4c1.6.2 2.6 1.2 2.8 2.8.2 1.3.3 2.5.3 3.8s-.1 2.5-.3 3.8c-.2 1.6-1.2 2.6-2.8 2.8-1.8.2-3.6.4-5.6.4s-3.8-.2-5.6-.4c-1.6-.2-2.6-1.2-2.8-2.8C3.4 14.5 3.3 13.3 3.3 12s.1-2.5.3-3.8zM10.2 9.3v5.4l4.6-2.7z', '#ff0000' ),
		'linkedin'  => array( 'LinkedIn', 'M5 3.5h14A1.5 1.5 0 0 1 20.5 5v14a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 19V5A1.5 1.5 0 0 1 5 3.5zM8 10.5V17M8 7.4v.1M11.5 17v-6.5M11.5 13.3c0-1.7 1-2.8 2.4-2.8s2.1 1 2.1 2.6V17', '#0a66c2' ),
		'tiktok'    => array( 'TikTok', 'M14 4c.3 2.3 1.8 3.8 4.5 4v2.8c-1.7 0-3.2-.5-4.5-1.4V15a5 5 0 1 1-5-5v2.9a2.1 2.1 0 1 0 2 2.1V4z', '#000000' ),
		'pinterest' => array( 'Pinterest', 'M12 3.5a8.5 8.5 0 1 0 0 17 8.5 8.5 0 0 0 0-17zM10.6 20l1.9-7.3M10.8 12.8c-.6-2.7 1-4.8 3-4.8 1.8 0 2.8 1.3 2.8 2.9 0 2.2-1.3 4-3 4-.9 0-1.5-.6-1.3-1.5', '#bd081c' ),
		'whatsapp'  => array( 'WhatsApp', 'M4.5 20l1.1-3.9A8.5 8.5 0 1 1 8.6 19zM9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.5-2-1-1 1c-1-.4-2.6-2-3-3l1-1-1-2z', '#25d366' ),
		'telegram'  => array( 'Telegram', 'M20.5 4.5L3.5 11l5.5 2 2 6 3-4 4.5 3.5zM9 13l8-6', '#26a5e4' ),
		'email'     => array( 'E-mail', 'M4 6.5h16v11H4zM4 7l8 6 8-6', '' ),
		'phone'     => array( 'Phone', 'M6 4h3l1.5 4-2 1.3a10 10 0 0 0 5.2 5.2L15 12.5l4 1.5v3a2 2 0 0 1-2 2A13 13 0 0 1 4 6a2 2 0 0 1 2-2z', '' ),
		'website'   => array( 'Website', 'M12 3.5a8.5 8.5 0 1 0 0 17 8.5 8.5 0 0 0 0-17zM3.5 12h17M12 3.5c2.3 2.3 3.5 5.1 3.5 8.5s-1.2 6.2-3.5 8.5c-2.3-2.3-3.5-5.1-3.5-8.5s1.2-6.2 3.5-8.5z', '' ),
	);

	public function id(): string {
		return 'hxb/social';
	}

	public function title(): string {
		return __( 'Social icons', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'social.css' );
	}

	/** @return array<string,string> */
	public static function network_options(): array {
		$out = array();
		foreach ( self::NETWORKS as $key => $n ) {
			$out[ $key ] = 'email' === $key ? __( 'E-mail', 'hexabuilder' ) : ( 'phone' === $key ? __( 'Phone', 'hexabuilder' ) : ( 'website' === $key ? __( 'Website', 'hexabuilder' ) : $n[0] ) );
		}
		return $out;
	}

	public function fields(): array {
		return array(
			'items'   => array(
				'type'        => 'repeater',
				'label'       => __( 'Links', 'hexabuilder' ),
				'max_items'   => 15,
				'default'     => array(
					array( 'network' => 'facebook', 'link' => '' ),
					array( 'network' => 'instagram', 'link' => '' ),
				),
				'item_fields' => array(
					'network' => array( 'type' => 'select', 'label' => __( 'Service', 'hexabuilder' ), 'default' => 'facebook', 'options' => self::network_options() ),
					'link'    => array( 'type' => 'text', 'label' => __( 'Profile address, e-mail or phone number', 'hexabuilder' ), 'default' => '' ),
				),
			),
			'style'   => array(
				'type'    => 'select',
				'label'   => __( 'Style', 'hexabuilder' ),
				'default' => 'circle',
				'options' => array(
					'plain'  => __( 'Icon only', 'hexabuilder' ),
					'circle' => __( 'Circle', 'hexabuilder' ),
					'square' => __( 'Rounded square', 'hexabuilder' ),
				),
			),
			'colors'  => array(
				'type'    => 'select',
				'label'   => __( 'Colours', 'hexabuilder' ),
				'default' => 'brand',
				'options' => array(
					'brand'  => __( 'Brand colours', 'hexabuilder' ),
					'mono'   => __( 'Text colour', 'hexabuilder' ),
					'accent' => __( 'Primary colour', 'hexabuilder' ),
				),
			),
			'size'    => array(
				'type'    => 'select',
				'label'   => __( 'Size', 'hexabuilder' ),
				'default' => 'm',
				'options' => array(
					's' => __( 'Small', 'hexabuilder' ),
					'm' => __( 'Medium', 'hexabuilder' ),
					'l' => __( 'Large', 'hexabuilder' ),
				),
			),
			'align'   => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'hexabuilder' ),
				'default' => 'left',
				'options' => array(
					'left'   => __( 'Left', 'hexabuilder' ),
					'center' => __( 'Center', 'hexabuilder' ),
					'right'  => __( 'Right', 'hexabuilder' ),
				),
			),
			'new_tab' => array(
				'type'    => 'checkbox',
				'label'   => __( 'Open in a new tab', 'hexabuilder' ),
				'default' => true,
			),
		);
	}

	/** Link address for an item, or '' when the value does not fit the service. */
	public static function href( string $network, string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		if ( 'email' === $network ) {
			$email = sanitize_email( preg_replace( '#^mailto:#i', '', $value ) );
			return is_email( $email ) ? 'mailto:' . $email : '';
		}
		if ( 'phone' === $network ) {
			$num = preg_replace( '/[^0-9+]/', '', preg_replace( '#^tel:#i', '', $value ) );
			return strlen( (string) $num ) >= 3 ? 'tel:' . $num : '';
		}
		if ( 'whatsapp' === $network && 1 === preg_match( '/^\+?[0-9 ()-]{6,}$/', $value ) ) {
			return 'https://wa.me/' . preg_replace( '/[^0-9]/', '', $value );
		}
		if ( ! preg_match( '#^https?://#i', $value ) ) {
			$value = 'https://' . ltrim( $value, '/' );
		}
		return (string) esc_url_raw( $value, array( 'http', 'https' ) );
	}

	/** One linked icon (also used by the Team widget). */
	public static function link_html( string $net, string $href, bool $new_tab, string $label ): string {
		if ( ! isset( self::NETWORKS[ $net ] ) ) {
			return '';
		}
		$web    = 0 === strpos( $href, 'http' );
		$target = $web && $new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';
		$brand  = self::NETWORKS[ $net ][2];
		return sprintf(
			'<a class="hxb-social__link hxb-social__link--%1$s" href="%2$s"%3$s%4$s aria-label="%5$s"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="%6$s"/></svg></a>',
			esc_attr( $net ),
			esc_url( '' !== $href ? $href : '#' ),
			$target,
			'' !== $brand ? ' style="--hxb-brand:' . esc_attr( $brand ) . '"' : '',
			esc_attr( $label ),
			esc_attr( self::NETWORKS[ $net ][1] )
		);
	}

	public function render( array $data, string $class ): string {
		$style  = in_array( $data['style'] ?? 'circle', array( 'plain', 'circle', 'square' ), true ) ? $data['style'] : 'circle';
		$colors = in_array( $data['colors'] ?? 'brand', array( 'brand', 'mono', 'accent' ), true ) ? $data['colors'] : 'brand';
		$size   = in_array( $data['size'] ?? 'm', array( 's', 'm', 'l' ), true ) ? $data['size'] : 'm';
		$align  = in_array( $data['align'] ?? 'left', array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left';
		$labels = self::network_options();
		$items  = '';
		$sample = 'hxb-preview' === $class;

		foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
			$net = (string) ( $item['network'] ?? '' );
			if ( ! isset( self::NETWORKS[ $net ] ) ) {
				continue;
			}
			$href = self::href( $net, (string) ( $item['link'] ?? '' ) );
			if ( '' === $href && ! $sample ) {
				continue;
			}
			$items .= '<li>' . self::link_html( $net, $href, ! empty( $data['new_tab'] ), $labels[ $net ] ) . '</li>';
		}
		if ( '' === $items ) {
			return '';
		}
		return sprintf(
			'<ul class="%s">%s</ul>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-social', 'hxb-social--' . $style, 'hxb-social--' . $colors, 'hxb-social--' . $size, 'hxb-social--a-' . $align, $class ) ),
			$items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
