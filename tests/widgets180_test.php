<?php
// Integration checks for the 1.8.0 / 1.5.0 widgets: empty data, hostile data, previews. Run: php tests/widgets180_test.php /path/to/wp-load.php
require $argv[1] ?? (getenv('HEXA_WP_LOAD') ?: 'wp-load.php');
use HexaBuilder\Widgets\Registry;
$fail = 0;
$ok   = function ( $name, $cond ) use ( &$fail ) {
	if ( ! $cond ) {
		$fail++;
		echo "FAIL: $name\n";
	}
};
$evil = '"><script>alert(1)</script><img src=x onerror=alert(1)>';
foreach ( array( 'hxb/rating', 'hxb/icon', 'hxb/map', 'hexa/slider', 'hexa/price-switch', 'hexa/counter', 'hexa/team', 'hexa/logos' ) as $id ) {
	$w = Registry::get( $id );
	if ( ! $w ) {
		$ok( "$id registered", str_starts_with( $id, 'hxb/' ) ? false : ! class_exists( 'HexaBuilder\\Widgets\\Pro\\Counter' ) );
		continue;
	}
	$clean = $w->sanitize( array() );
	$out   = $w->render( $clean, 'hxb-x' ) . $w->render( $clean, 'hxb-x hxb-preview' );
	$ok( "$id renders with empty data", is_string( $out ) );
	$data = array();
	foreach ( $w->fields() as $k => $f ) {
		$pick       = fn( $ff ) => in_array( $ff['type'], array( 'url', 'link' ), true ) ? 'javascript:alert(1)' : $evil;
		$data[ $k ] = 'repeater' === $f['type'] ? array( array_map( $pick, $f['item_fields'] ) ) : $pick( $f );
	}
	$html = $w->render( $w->sanitize( $data ), 'hxb-x' );
	$ok( "$id escapes hostile data", ! str_contains( $html, '<script' ) && ! preg_match( '/<img[^>]+onerror/i', $html ) && ! str_contains( $html, 'javascript:' ) );
}
echo $fail ? "FAILED: $fail\n" : "ok: widgets 1.8.0\n";
exit( $fail ? 1 : 0 );
