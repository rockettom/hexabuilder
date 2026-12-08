<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Map from Google Maps or OpenStreetMap behind a click: until the visitor clicks "Show map"
 * the page makes no request to the map service. A plain link opens the place on the service.
 */
final class Map extends Widget_Base {

	public function id(): string {
		return 'hxb/map';
	}

	public function title(): string {
		return __( 'Map', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'map.css', 'js' => 'map.js' );
	}

	public function fields(): array {
		$zoom = array();
		for ( $z = 8; $z <= 19; $z++ ) {
			$zoom[ (string) $z ] = (string) $z;
		}
		return array(
			'provider' => array(
				'type'    => 'select',
				'label'   => __( 'Map service', 'hexabuilder' ),
				'default' => 'osm',
				'options' => array( 'osm' => 'OpenStreetMap', 'google' => 'Google Maps' ),
			),
			'address'  => array( 'type' => 'text', 'label' => __( 'Address or place', 'hexabuilder' ), 'default' => '', 'show_if' => array( 'provider' => 'google' ) ),
			'lat'      => array( 'type' => 'text', 'label' => __( 'Latitude (e.g. 52.2297)', 'hexabuilder' ), 'default' => '', 'show_if' => array( 'provider' => 'osm' ) ),
			'lon'      => array( 'type' => 'text', 'label' => __( 'Longitude (e.g. 21.0122)', 'hexabuilder' ), 'default' => '', 'show_if' => array( 'provider' => 'osm' ) ),
			'zoom'     => array( 'type' => 'select', 'label' => __( 'Zoom', 'hexabuilder' ), 'default' => '15', 'options' => $zoom ),
			'height'   => array(
				'type'    => 'select',
				'label'   => __( 'Height', 'hexabuilder' ),
				'default' => 'm',
				'options' => array( 's' => '280 px', 'm' => '400 px', 'l' => '520 px' ),
			),
			'title'    => array( 'type' => 'text', 'label' => __( 'Map title (for screen readers)', 'hexabuilder' ), 'default' => '' ),
		);
	}

	/** @return array{embed:string,page:string,name:string}|null */
	public static function urls( array $data ): ?array {
		$zoom = min( 19, max( 8, (int) ( $data['zoom'] ?? 15 ) ) );
		if ( 'google' === ( $data['provider'] ?? 'osm' ) ) {
			$q = trim( (string) ( $data['address'] ?? '' ) );
			if ( '' === $q ) {
				return null;
			}
			return array(
				'embed' => 'https://www.google.com/maps?q=' . rawurlencode( $q ) . '&z=' . $zoom . '&output=embed',
				'page'  => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $q ),
				'name'  => 'Google Maps',
			);
		}
		$lat = str_replace( ',', '.', trim( (string) ( $data['lat'] ?? '' ) ) );
		$lon = str_replace( ',', '.', trim( (string) ( $data['lon'] ?? '' ) ) );
		if ( ! is_numeric( $lat ) || ! is_numeric( $lon ) || abs( (float) $lat ) > 85 || abs( (float) $lon ) > 180 ) {
			return null;
		}
		$lat = (float) $lat;
		$lon = (float) $lon;
		$dx  = 360 / pow( 2, $zoom );
		$dy  = $dx * 0.55;
		$f   = static fn( float $v ): string => rtrim( rtrim( number_format( $v, 6, '.', '' ), '0' ), '.' );
		return array(
			'embed' => 'https://www.openstreetmap.org/export/embed.html?bbox=' . $f( $lon - $dx ) . '%2C' . $f( $lat - $dy ) . '%2C' . $f( $lon + $dx ) . '%2C' . $f( $lat + $dy ) . '&layer=mapnik&marker=' . $f( $lat ) . '%2C' . $f( $lon ),
			'page'  => 'https://www.openstreetmap.org/?mlat=' . $f( $lat ) . '&mlon=' . $f( $lon ) . '#map=' . $zoom . '/' . $f( $lat ) . '/' . $f( $lon ),
			'name'  => 'OpenStreetMap',
		);
	}

	public function render( array $data, string $class ): string {
		$u      = self::urls( $data );
		$height = in_array( $data['height'] ?? 'm', array( 's', 'm', 'l' ), true ) ? $data['height'] : 'm';
		if ( null === $u ) {
			return 'hxb-preview' === $class ? '<div class="hxb-w hxb-map hxb-map--m"><div class="hxb-map__gate"><p>' . esc_html__( 'Enter an address (Google Maps) or coordinates (OpenStreetMap).', 'hexabuilder' ) . '</p></div></div>' : '';
		}
		$title = trim( (string) ( $data['title'] ?? '' ) );
		return sprintf(
			'<div class="%1$s" data-hxb-map="%2$s" data-hxb-title="%3$s"><div class="hxb-map__gate"><p>%4$s</p><button type="button" class="hxb-map__load">%5$s</button><a class="hxb-map__link" href="%6$s" target="_blank" rel="noopener noreferrer">%7$s</a></div></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-map', 'hxb-map--' . $height, $class ) ),
			esc_url( $u['embed'] ),
			esc_attr( '' !== $title ? $title : $u['name'] ),
			/* translators: %s: map service name */
			esc_html( sprintf( __( 'The map is loaded from %s only after you click. The service then receives your IP address.', 'hexabuilder' ), $u['name'] ) ),
			esc_html__( 'Show map', 'hexabuilder' ),
			esc_url( $u['page'] ),
			/* translators: %s: map service name */
			esc_html( sprintf( __( 'Open in %s', 'hexabuilder' ), $u['name'] ) )
		);
	}
}
