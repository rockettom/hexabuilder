<?php
// Widgets moved from PRO to Free in HexaBuilder 1.9.0 / PRO 2.3.0: Accordion / FAQ, Tabs, Testimonial,
// Icon box, Slider, Progress bars, Counter. Included by tests/run.php in both builds.
use HexaBuilder\Widgets\Registry;
use HexaBuilder\Widgets\Free\Counter;
use HexaBuilder\Widgets\Free\Progress;

foreach ( array( 'hexa/accordion', 'hexa/tabs', 'hexa/testimonial', 'hexa/icon-box', 'hexa/slider', 'hexa/progress', 'hexa/counter' ) as $hexa_id ) {
	$hexa_w = Registry::get( $hexa_id );
	check( "moved widget $hexa_id: registered as free, same ID", $hexa_w && 'free' === $hexa_w->pack() && $hexa_id === $hexa_w->id() );
	foreach ( array_filter( (array) ( $hexa_w ? $hexa_w->assets() : array() ) ) as $hexa_f ) {
		check( "moved widget $hexa_id: asset $hexa_f exists", is_file( __DIR__ . '/../assets/widgets/' . $hexa_f ) );
	}
}
$acc = Registry::get( 'hexa/accordion' );
$d = $acc->sanitize( array( 'items' => array( array( 'title' => '<b>Q1</b>', 'content' => '<p>A</p><script>x()</script>', 'evil' => 'drop' ), 'notarray', array( 'title' => 'Q2' ) ), 'faq_schema' => '1' ) );
check( 'repeater: drops non-array items and unknown keys', count( $d['items'] ) === 2 && ! isset( $d['items'][0]['evil'] ) );
check( 'repeater: richtext is kses-sanitized', strpos( $d['items'][0]['content'], '<script' ) === false );
$big = array(); for ( $i = 0; $i < 80; $i++ ) { $big[] = array( 'title' => 'T' . $i ); }
check( 'repeater: max items enforced', count( $acc->sanitize( array( 'items' => $big ) )['items'] ) === 30 );
check( 'repeater: non-array value falls back to default', count( $acc->sanitize( array( 'items' => 'x' ) )['items'] ) === 2 );
$h = $acc->render( $d, 'hxb-n1' );
check( 'accordion: details/summary markup', strpos( $h, '<details' ) !== false && strpos( $h, '<summary' ) !== false && strpos( $h, 'Q1' ) !== false );
check( 'accordion: JSON-LD present and script-safe', strpos( $h, 'application/ld+json' ) !== false && substr_count( $h, '<script' ) === 1 );
$xss = $acc->render( $acc->sanitize( array( 'items' => array( array( 'title' => 'Tom & "Jerry" </script>', 'content' => 'a' ) ), 'faq_schema' => true ) ), 'hxb-n1' );
check( 'accordion: title escaped in html and schema', strpos( $xss, '&amp;' ) !== false && strpos( $xss, '\\u0026' ) !== false && substr_count( $xss, '</script>' ) === 1 );
check( 'accordion: empty renders nothing', $acc->render( $acc->sanitize( array( 'items' => array() ) ), 'x' ) === '' );
$tabs = Registry::get( 'hexa/tabs' )->render( Registry::get( 'hexa/tabs' )->sanitize( array() ), 'hxb-n2' );
check( 'tabs: ARIA roles wired', strpos( $tabs, 'role="tablist"' ) !== false && substr_count( $tabs, 'role="tab"' ) === 2 && substr_count( $tabs, 'role="tabpanel"' ) === 2 && strpos( $tabs, 'aria-controls="hxb-tabs-hxb-n2-p0"' ) !== false );
check( 'tabs: has js asset', Registry::get( 'hexa/tabs' )->assets()['js'] === 'tabs.js' && is_file( __DIR__ . '/../assets/widgets/tabs.js' ) );
$ib = Registry::get( 'hexa/icon-box' ); $ih = $ib->render( $ib->sanitize( array( 'icon' => 'bolt', 'title' => 'T', 'text' => 'x' ) ), 'c' );
check( 'icon box: svg icon', strpos( $ih, '<svg' ) !== false && strpos( $ih, 'aria-hidden="true"' ) !== false );
check( 'icon box: unknown icon falls back to default (no raw path injection)', strpos( $ib->render( $ib->sanitize( array( 'icon' => '"><script>', 'title' => 'T' ) ), 'c' ), '<script' ) === false );
$ts = Registry::get( 'hexa/testimonial' ); $th = $ts->render( $ts->sanitize( array( 'quote' => 'Tom & Jerry', 'name' => 'Ann', 'rating' => '4' ) ), 'c' );
check( 'testimonial: quote escaped, rating labelled', strpos( $th, 'Tom &amp; Jerry' ) !== false && strpos( $th, 'role="img"' ) !== false );
check( 'testimonial: no quote renders nothing', $ts->render( $ts->sanitize( array( 'name' => 'x' ) ), 'c' ) === '' );


check( 'counter: parses ints and decimals', Counter::parse( '1 250' ) === array( 1250.0, 0 ) && Counter::parse( '4,8' ) === array( 4.8, 1 ) && Counter::parse( '99.95' ) === array( 99.95, 2 ) );
check( 'counter: rejects text and odd numbers', null === Counter::parse( 'many' ) && null === Counter::parse( '1.234' ) && null === Counter::parse( '-5' ) && null === Counter::parse( '' ) );
check( 'progress: percent clamped and parsed', 75 === Progress::percent( '75%' ) && 100 === Progress::percent( '250' ) && 0 === Progress::percent( '-4' ) && 43 === Progress::percent( '42,6' ) && 0 === Progress::percent( 'abc' ) );
