<?php
// Widgets moved from PRO to Free in 1.9.0 (PRO 2.3.0): a page saved earlier with them keeps its content,
// the widgets are editable without a licence and their CSS / JS are loaded on the page.
// Run: php tests/moved_widgets_test.php <path-to-wp-load.php>   (needs HEXA_BASE for the front-end check)
require $argv[1] ?? (getenv('HEXA_WP_LOAD') ?: 'wp-load.php');
wp_set_current_user( 1 );
use HexaBuilder\Builder\Storage;
use HexaBuilder\Licensing\Feature_Gate;
use HexaBuilder\Widgets\Registry;
$f  = 0;
$ok = function ( $name, $cond ) use ( &$f ) { if ( ! $cond ) { $f++; echo "FAIL: $name\n"; } };

$moved = array( 'hexa/accordion', 'hexa/tabs', 'hexa/testimonial', 'hexa/icon-box', 'hexa/slider', 'hexa/progress', 'hexa/counter' );
Feature_Gate::set_provider( null );
foreach ( $moved as $id ) {
	$w = Registry::get( $id );
	$ok( "$id registered", (bool) $w );
	$ok( "$id editable without a licence", $w && Feature_Gate::can_edit_pack( $w->pack() ) );
}

// The same data as a page built with these widgets in HexaBuilder PRO 2.2.x.
$imgs = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 2, 'fields' => 'ids' ) );
$w    = fn( $id, $type, $data ) => array( 'id' => $id, 'type' => 'widget', 'widget' => $type, 'data' => $data );
$tree = array( 'version' => 2, 'root' => array( array( 'id' => 'c1', 'type' => 'container', 'props' => array( 'display' => 'flex', 'direction' => 'column' ), 'children' => array(
	$w( 'a1', 'hexa/accordion', array( 'items' => array( array( 'title' => 'Q one', 'content' => '<p>Answer one</p>' ), array( 'title' => 'Q two', 'content' => 'Answer two' ) ), 'faq_schema' => true ) ),
	$w( 't1', 'hexa/tabs', array( 'items' => array( array( 'label' => 'First', 'content' => 'Panel one' ), array( 'label' => 'Second', 'content' => 'Panel two' ) ) ) ),
	$w( 'r1', 'hexa/testimonial', array( 'quote' => 'Fantastic builder', 'name' => 'Ann', 'role' => 'CEO', 'rating' => '5' ) ),
	$w( 'i1', 'hexa/icon-box', array( 'icon' => 'bolt', 'title' => 'Fast box', 'text' => 'Very fast' ) ),
	$w( 's1', 'hexa/slider', array( 'slides' => array_map( fn( $i ) => array( 'image' => (string) $i, 'title' => 'Slide ' . $i ), $imgs ) ) ),
	$w( 'p1', 'hexa/progress', array( 'items' => array( array( 'label' => 'Design', 'value' => '80' ) ) ) ),
	$w( 'n1', 'hexa/counter', array( 'items' => array( array( 'number' => '250', 'suffix' => '+', 'label' => 'Projects' ) ) ) ),
) ) ) );
foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1, 'title' => 'Moved widgets 190' ) ) as $old ) {
	wp_delete_post( $old->ID, true );
}
$pid = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Moved widgets 190', 'post_content' => 'x' ) );
$r   = Storage::save( $pid, $tree );
$ok( 'page with the moved widgets saves', ! is_wp_error( $r ) );
$saved = wp_json_encode( Storage::load( $pid ) );
foreach ( $moved as $id ) {
	$ok( "$id kept in the saved layout", str_contains( $saved, wp_json_encode( $id ) ) );
}

$base = getenv( 'HEXA_BASE' );
if ( $base ) {
	$res  = wp_remote_get( rtrim( $base, '/' ) . '/?page_id=' . $pid, array( 'timeout' => 20 ) );
	$html = is_wp_error( $res ) ? '' : wp_remote_retrieve_body( $res );
	$ok( 'front end: page loads', '' !== $html );
	$ok( 'front end: accordion + FAQ schema', str_contains( $html, '<details' ) && str_contains( $html, 'Q one' ) && str_contains( $html, 'FAQPage' ) );
	$ok( 'front end: tabs', str_contains( $html, 'role="tablist"' ) && str_contains( $html, 'Panel two' ) );
	$ok( 'front end: testimonial', str_contains( $html, 'Fantastic builder' ) );
	$ok( 'front end: icon box', str_contains( $html, 'Fast box' ) );
	$ok( 'front end: progress', str_contains( $html, 'Design' ) && str_contains( $html, 'hxb-progress' ) );
	$ok( 'front end: counter', str_contains( $html, 'Projects' ) );
	if ( $imgs ) {
		$ok( 'front end: slider', str_contains( $html, 'hxb-slider' ) );
	}
	foreach ( array( 'tabs.js', 'slider.js', 'progress.js', 'counter.js' ) as $a ) {
		$ok( "front end: script $a loaded", ( ! $imgs && 'slider.js' === $a ) || str_contains( $html, 'assets/widgets/' . $a ) );
	}
	// Widget CSS goes into the page's own static CSS file.
	$css = preg_match( '#https?://[^"\']+/uploads/hxb/css/post-' . $pid . '\.css[^"\']*#', $html, $m ) ? wp_remote_retrieve_body( wp_remote_get( html_entity_decode( $m[0] ) ) ) : '';
	foreach ( array( '.hxb-acc', '.hxb-tabs', '.hxb-testi', '.hxb-ibox', '.hxb-progress', '.hxb-counter' ) as $c ) {
		$ok( "front end: page CSS has $c", str_contains( $css, $c ) );
	}
}
echo $f ? "FAILED: $f\n" : "ok: moved widgets\n";
exit( $f ? 1 : 0 );
