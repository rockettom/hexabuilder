<?php
// Run inside a WordPress install with the plugin active: php tests/rest_render_test.php <path-to-wp-load.php>
// Regression test: the editor's server preview route must render widgets (a missing import once broke it).
require $argv[1] ?? (getenv('HEXA_WP_LOAD') ?: 'wp-load.php');
wp_set_current_user( 1 );
$r = new WP_REST_Request( 'POST', '/hexa/v1/render' );
$r->set_header( 'content-type', 'application/json' );
$r->set_body( wp_json_encode( array( 'widget' => 'hxb/quote', 'data' => array( 'text' => "A\n\nB" ), 'id' => 'q1' ) ) );
$res  = rest_do_request( $r );
$html = (string) ( $res->get_data()['html'] ?? '' );
echo ( 200 === $res->get_status() && str_contains( $html, 'hxb-q1' ) && str_contains( $html, '<p>B</p>' ) ) ? "ok: render route\n" : "FAIL: render route\n";
