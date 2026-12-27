<?php
/**
 * HexaBuilder 1.17.0 / PRO 2.11.0: free board, stairs, newspaper, cork board, folded leaflet, envelope, metro line,
 * exploded layers, letters with photos, text around a shape.
 *   HEXA_WP_LOAD=/path/to/wp/wp-load.php HEXA_BASE=http://127.0.0.1:8099 php tests/widgets_1170_test.php
 * Also makes the pages for e2e-blocks3.mjs (IDs in blocks3_id.txt).
 */
require getenv( 'HEXA_WP_LOAD' ) ?: exit( "set HEXA_WP_LOAD\n" );

use HexaBuilder\Builder\{Css_Compiler, Storage};
use HexaBuilder\Widgets\Registry;

$fail = 0;
function check( string $name, $cond ): void {
	global $fail;
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
}
$render = function ( string $id, array $data, string $class = 'hxb-x' ): string {
	$w = Registry::get( $id );
	return $w->render( $w->sanitize( $data ), $class );
};
$w   = fn( string $id, string $type, array $data, array $more = array() ): array => array( 'id' => $id, 'type' => 'widget', 'widget' => $type, 'data' => $data ) + $more;
$box = fn( string $id, array $props, array $children, array $more = array() ): array => array( 'id' => $id, 'type' => 'container', 'props' => $props, 'children' => $children ) + $more;
wp_set_current_user( 1 );
$imgs = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) );
$img  = (string) ( $imgs[0] ?? '' );

// --- Settings of the free board ---------------------------------------------------------------------
$warn  = array();
$clean = fn( array $p ): array => Css_Compiler::sanitize_props( $p, $warn, 'x' );
check( 'board: places are numbers with one decimal place', array( 'pos_x' => 12.3, 'pos_y' => -5, 'pos_w' => 40 ) === $clean( array( 'pos_x' => '12.34', 'pos_y' => -5, 'pos_w' => 40.0 ) ) );
check( 'board: other values are refused', array() === $clean( array( 'pos_x' => '10%', 'pos_y' => 900, 'pos_w' => '1;color:red', 'pos_turn' => array( 1 ), 'board_ratio' => '5/7', 'board_width' => 9999 ) ) );
check( 'board: also widgets have a place, only containers a shape', in_array( 'pos_x', Css_Compiler::WIDGET_KEYS, true ) && ! in_array( 'board_ratio', Css_Compiler::WIDGET_KEYS, true ) );

// --- Leaflet and envelope ---------------------------------------------------------------------------
$html = $render( 'hxb/leaflet', array( 'title' => '<b>A</b>', 'open' => '', 'items' => array( array( 'title' => 'One <i>x</i>', 'content' => '<p>a</p><script>x</script>' ), array( 'title' => '' ), array( 'title' => 'Two', 'slot' => 's1' ) ) ) );
check( 'leaflet: empty panels are left out, plain titles, safe contents', 2 === substr_count( $html, '<div class="hxb-leaflet__panel ' ) && str_contains( $html, 'hxb-leaflet--2 ' ) && str_contains( $html, '>One x</h3>' ) && ! str_contains( $html, '<script' ) );
check( 'leaflet: place for elements and a button that always has a name', str_contains( $html, '<!--hxb:slot s1-->' ) && str_contains( $html, 'aria-expanded="false">Unfold</button>' ) );
check( 'leaflet: nothing without panels', '' === $render( 'hxb/leaflet', array( 'items' => array() ) ) );
$html = $render( 'hxb/envelope', array( 'text' => 'A & "B"', 'seal' => '', 'width' => '9999', 'open' => 'Open "it"', 'items' => array( array( 'title' => 'T', 'content' => '<p>c</p>' ) ) ) );
check( 'envelope: text, limited width, no seal', str_contains( $html, '>A &amp; &quot;B&quot;</p>' ) && str_contains( $html, '--hxb-ew:800px' ) && ! str_contains( $html, '__seal' ) && str_contains( $html, 'data-open="Open &quot;it&quot;"' ) );
check( 'envelope: nothing without a card', '' === $render( 'hxb/envelope', array( 'items' => array() ) ) );

// --- Metro line -------------------------------------------------------------------------------------
$stops = array( array( 'title' => 'A', 'change' => 'M1, , <b>S2</b>' ), array( 'title' => '' ), array( 'title' => 'B', 'url' => 'javascript:alert(1)', 'branch' => "x\n\ny <i>z</i>", 'branch_color' => 'nope' ) );
$html  = $render( 'hxb/metro', array( 'items' => $stops, 'layout' => 'across' ) );
check( 'metro: stops, interchange and branch', 2 === substr_count( $html, '<li class="hxb-metro__stop' ) && 2 === substr_count( $html, '<li class="hxb-metro__side">' ) && str_contains( $html, '>S2</span>' ) && str_contains( $html, 'hxb-metro__branch hxb-metro--c-orange' ) && str_contains( $html, '--hxb-mn:2' ) );
check( 'metro: no bad link', ! str_contains( $html, 'javascript' ) );
check( 'metro: a long line always goes down', str_contains( $render( 'hxb/metro', array( 'items' => array_fill( 0, 9, array( 'title' => 'A' ) ), 'layout' => 'across' ) ), 'hxb-metro--down' ) );

// --- Layers -----------------------------------------------------------------------------------------
$html = $render( 'hxb/layers', array( 'items' => array( array( 'title' => 'A' ), array( 'title' => '', 'text' => '' ), array( 'title' => 'B', 'text' => '1<b>2</b>' ), array( 'title' => 'C', 'image' => $img ), array( 'title' => 'D' ) ) ) );
preg_match_all( '/--hxb-lz:(\d+);--hxb-lm:([\d.-]+)/', $html, $m );
check( 'layers: the first one on top, all meet in the middle', array( '4', '3', '2', '1' ) === $m[1] && array( '1.5', '0.5', '-0.5', '-1.5' ) === $m[2] );
check( 'layers: picture instead of a sheet', '' === $img || 1 === substr_count( $html, 'hxb-layers__sheet--img' ) );

// --- Letters with photos ----------------------------------------------------------------------------
$html = $render( 'hxb/photo-letters', array( 'text' => "Zażółć  no\u{0301}w <b>", 'images' => $img . ',x,999999' ) );
check( 'letters: accents stay with their letters, read out once', 9 === substr_count( $html, '__letter"' ) && 2 === substr_count( $html, '__word"' ) && str_contains( $html, "hxb-sr\">ZAŻÓŁĆ NO\u{301}W" ) && str_contains( $html, 'aria-hidden="true"' ) );
check( 'letters: photos of this site', '' === $img || 9 === substr_count( $html, 'background-image:url(&#039;//' ) );
check( 'letters: nothing without a text', '' === $render( 'hxb/photo-letters', array( 'text' => '  ' ) ) );

// --- Text around a shape ----------------------------------------------------------------------------
if ( '' !== $img ) {
	$html = $render( 'hxb/text-wrap', array( 'image' => $img, 'shape' => 'image', 'width' => '500', 'content' => '<p>x</p><script>y</script>' ) );
	check( 'text around: the edge comes from the picture', str_contains( $html, 'shape-outside:url(&#039;//' ) && str_contains( $html, 'width:70%' ) && ! str_contains( $html, '<script' ) );
	check( 'text around: a circle needs no file', ! str_contains( $render( 'hxb/text-wrap', array( 'image' => $img ) ), 'url(' ) );
}
check( 'text around: without a picture only the text', ! str_contains( $render( 'hxb/text-wrap', array( 'content' => 'x' ) ), '__pic' ) && '' === $render( 'hxb/text-wrap', array( 'content' => '' ) ) );

// --- Pages for the browser test ---------------------------------------------------------------------
$h     = fn( string $id, string $text, array $props = array() ): array => $w( $id, 'hxb/heading', array( 'text' => $text, 'tag' => 'h3' ), $props ? array( 'props' => $props ) : array() );
$t     = fn( string $id, int $n ): array => $w( $id, 'hxb/text', array( 'content' => '<p>' . str_repeat( 'Some words for the columns. ', $n ) . '</p>' ) );
$col   = array( 'display' => 'flex', 'direction' => 'column', 'gap' => '12px' );
$phone = array( 'responsive' => array( 'mobile' => array( 'columns' => 1 ) ) );
$leaf  = $w( 'lf', 'hxb/leaflet', array( 'items' => array( array( 'title' => 'P1', 'content' => '<p>a</p>' ), array( 'title' => 'P2', 'content' => '', 'slot' => 'lfs' ), array( 'title' => 'P3', 'content' => '<p>c</p>' ) ) ), array( 'children' => array( $box( 'lfc', $col, array( $w( 'lfb', 'hxb/button', array( 'text' => 'Inside', 'url' => '#x' ) ) ), array( 'slot' => 'lfs' ) ) ) ) );
$tree  = array(
	'version' => 2,
	'root'    => array(
		$box(
			'root3',
			array( 'gap' => '60px', 'padding' => '20px', 'max_width' => '1000px' ) + $col,
			array(
				$box( 'bo', array( 'display' => 'board', 'board_ratio' => '2/1', 'board_width' => 1000, 'bg_color' => '#eeeeee' ), array( $box( 'bo1', $col + array( 'bg_color' => '#ffffff', 'pos_x' => 10, 'pos_y' => 10, 'pos_w' => 50 ), array( $h( 'bo2', 'On the board', array( 'font_size' => '28px' ) ) ) ), $h( 'bo3', 'Over it', array( 'bg_color' => '#fde047', 'pos_x' => 40, 'pos_y' => 15, 'pos_w' => 30 ) ) ) ),
				$box( 'st', array( 'display' => 'stairs', 'columns' => 3, 'gap' => '10px' ), array( $h( 'st1', 'One' ), $h( 'st2', 'Two' ), $h( 'st3', 'Three' ) ), $phone ),
				$box( 'np', array( 'display' => 'newspaper', 'columns' => 3, 'gap' => '30px' ), array( $h( 'np1', 'Front page' ), $t( 'np2', 120 ) ), $phone ),
				$box( 'ck', array( 'display' => 'corkboard', 'columns' => 2, 'gap' => '20px' ), array( $h( 'ck1', 'Note' ), $h( 'ck2', 'Own colour', array( 'bg_color' => '#ff0000' ) ), $t( 'ck3', 4 ) ), $phone ),
				$leaf,
				$w( 'en', 'hxb/envelope', array( 'items' => array( array( 'title' => 'Card', 'content' => '<p><a href="#y">Link</a></p>' ) ) ) ),
				$w( 'me', 'hxb/metro', array( 'layout' => 'across', 'items' => array( array( 'title' => 'S1' ), array( 'title' => 'S2', 'text' => 'Longer description', 'change' => 'A' ), array( 'title' => 'S3', 'branch' => "B1\nB2" ), array( 'title' => 'S4' ) ) ) ),
				$w( 'la', 'hxb/layers', array( 'start' => 'click', 'items' => array( array( 'title' => 'L1' ), array( 'title' => 'L2' ), array( 'title' => 'L3' ) ) ) ),
				$w( 'pl', 'hxb/photo-letters', array( 'text' => 'WWW MMM' ) ),
				$w( 'tw', 'hxb/text-wrap', array( 'image' => $img, 'content' => '<p>' . str_repeat( 'Words along the edge. ', 40 ) . '</p>' ) ),
			)
		),
	),
);
$page = fn( string $title ): int => (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => '' ) );
$pid  = $page( 'Blocks 1170' );
file_put_contents( __DIR__ . '/blocks3_id.txt', $pid . "\n" . $page( 'Blocks editor 1170' ) );
$save = Storage::save( $pid, $tree );
check( 'page: saved without warnings', ! $save['warnings'] );
$again = Storage::save( $pid, $save['tree'] );
check( 'page: saving again changes nothing', $again['tree'] === $save['tree'] && ! $again['warnings'] );

echo $fail ? "FAILED: $fail\n" : "ok: blocks 1.17.0\n";
exit( $fail ? 1 : 0 );
