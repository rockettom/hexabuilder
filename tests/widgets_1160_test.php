<?php
/**
 * HexaBuilder 1.16.0 / PRO 2.10.0: brace, winding path, photo in parts, paper photo, trait scale, torn paper edge.
 *   HEXA_WP_LOAD=/path/to/wp/wp-load.php HEXA_BASE=http://127.0.0.1:8099 php tests/widgets_1160_test.php
 * Also makes the pages for e2e-blocks2.mjs (IDs in blocks2_id.txt).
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
$w   = fn( string $id, string $type, array $data ): array => array( 'id' => $id, 'type' => 'widget', 'widget' => $type, 'data' => $data );
$box = fn( string $id, array $props, array $children, array $more = array() ): array => array( 'id' => $id, 'type' => 'container', 'props' => $props, 'children' => $children ) + $more;
wp_set_current_user( 1 );
$imgs = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) );
$img  = (string) ( $imgs[0] ?? '' );

// --- Brace ------------------------------------------------------------------------------------------
$html = $render( 'hxb/brace', array( 'text' => '<b>A</b> & B', 'note' => "one\ntwo <script>x</script>", 'side' => 'top', 'shape' => 'square', 'width' => '6' ) );
check( 'brace: place, shape and plain texts', str_contains( $html, 'hxb-brace--h hxb-brace--top hxb-brace--square' ) && str_contains( $html, '--hxb-bt:6px' ) && str_contains( $html, '>A &amp; B</p>' ) && str_contains( $html, 'one<br' ) && ! str_contains( $html, '<script' ) );
check( 'brace: without texts only the sign, hidden from screen readers', ! str_contains( $render( 'hxb/brace', array( 'text' => '' ) ), '<p' ) && str_contains( $html, 'aria-hidden="true"' ) );

// --- Winding path -----------------------------------------------------------------------------------
$html = $render( 'hxb/path', array( 'items' => array( array( 'title' => 'A "1"' ), array( 'title' => '', 'text' => '' ), array( 'title' => 'B', 'text' => 'x<i>y</i>', 'icon' => 'star' ), array( 'title' => 'C' ) ) ) );
check( 'path: empty stages are left out, numbers go on', 3 === substr_count( $html, '<li ' ) && str_contains( $html, '__dot">1<' ) && str_contains( $html, '__dot">3<' ) );
check( 'path: icon instead of a number, plain texts', str_contains( $html, '__dot"><svg' ) && str_contains( $html, '>A &quot;1&quot;</h3>' ) && str_contains( $html, '>xy</p>' ) );
preg_match_all( '/__mid" d="(M\d+ 50)C/', $html, $m );
check( 'path: the road leads from every stage to the next one', array( 'M85 50', 'M15 50' ) === $m[1] );
check( 'path: nothing without stages', '' === $render( 'hxb/path', array( 'items' => array() ) ) );

// --- Photo in parts ---------------------------------------------------------------------------------
$split = fn( array $data ): string => $render( 'hxb/split-image', $data, 'hxb-preview' );
check( 'photo in parts: nothing without a photo, a sample in the editor', '' === $render( 'hxb/split-image', array() ) && 3 === substr_count( $split( array() ), 'hxb-split__part' ) );
$ok = true;
foreach ( array( 'c3', 'c4', 'c5', 'g4', 'g6', 'mo' ) as $layout ) {
	foreach ( array( 'even', 'middle', 'zigzag' ) as $edge ) {
		preg_match_all( '/--x:([\d.-]+);--y:([\d.-]+);--w:([\d.-]+);--h:([\d.-]+)/', $split( array( 'layout' => $layout, 'edge' => $edge ) ), $m, PREG_SET_ORDER );
		$area = 0;
		foreach ( $m as $p ) {
			$ok    = $ok && $p[1] >= 0 && $p[2] >= 0 && $p[1] + $p[3] < 1.0001 && $p[2] + $p[4] < 1.0001;
			$area += $p[3] * $p[4];
		}
		$ok = $ok && ( 'even' !== $edge && 'c' === $layout[0] ? $area > .7 && $area < .95 : abs( $area - 1 ) < .001 );
	}
}
check( 'photo in parts: the parts never leave the photo and even ones cover all of it', $ok );
if ( '' !== $img ) {
	$html = $render( 'hxb/split-image', array( 'image' => $img, 'alt' => 'Our "team"', 'ratio' => '16x9', 'gap' => '999' ) );
	check( 'photo in parts: described once for screen readers', 1 === substr_count( $html, 'alt="Our &quot;team&quot;"' ) && 2 === substr_count( $html, 'alt=""' ) );
	check( 'photo in parts: shape and limited gap', str_contains( $html, 'aspect-ratio:16/9' ) && str_contains( $html, '--hxb-sg:40px' ) );
	$html = $render( 'hxb/paper-photo', array( 'image' => $img, 'look' => 'torn', 'text' => '<b>Hi</b>', 'turn' => '-99', 'tape' => 'none', 'url' => 'javascript:alert(1)' ) );
	check( 'paper photo: look, caption, limited rotation, no bad link', str_contains( $html, 'hxb-paper--torn' ) && str_contains( $html, '>Hi</figcaption>' ) && str_contains( $html, 'rotate(-15deg)' ) && ! str_contains( $html, '<a ' ) && ! str_contains( $html, '__tape' ) );
}
check( 'paper photo: nothing without a photo', '' === $render( 'hxb/paper-photo', array( 'text' => 'x' ) ) );

// --- Trait scale ------------------------------------------------------------------------------------
$items = array( array( 'left' => 'Soft', 'right' => '<i>Hard</i>', 'value' => '75' ), array( 'left' => '', 'right' => '', 'value' => '5' ), array( 'left' => 'A', 'right' => 'B', 'value' => '500' ) );
$html  = $render( 'hxb/trait-scale', array( 'items' => $items ) );
check( 'scale: empty rows are left out, the marker stays on the scale', 2 === substr_count( $html, '<li ' ) && str_contains( $html, 'left:75%' ) && str_contains( $html, 'left:100%' ) && str_contains( $html, '>Hard</span>' ) );
check( 'scale: the place is read out', str_contains( $html, 'hxb-scale__sr">75 ' ) );
check( 'scale: dots', str_contains( $render( 'hxb/trait-scale', array( 'look' => 'dots', 'items' => $items ) ), '<i></i><i></i><i></i><i class="is-on"></i><i></i>' ) );

// --- Torn edge --------------------------------------------------------------------------------------
$warn = array();
check( 'torn edge: only known values, only for containers', array( 'torn' => 'all' ) === Css_Compiler::sanitize_props( array( 'torn' => 'all' ), $warn, 'x' ) && array() === Css_Compiler::sanitize_props( array( 'torn' => 'url(x)' ), $warn, 'x' ) && ! in_array( 'torn', Css_Compiler::WIDGET_KEYS, true ) );
check( 'torn edge: straight sides stay straight', str_ends_with( Css_Compiler::declarations( array( 'torn' => 'top' ) ), ',100% 100%,0 100%)' ) && 'clip-path:none' === Css_Compiler::declarations( array( 'torn' => 'none' ) ) );

// --- Page for the browser test ----------------------------------------------------------------------
$h    = fn( string $id, string $text ): array => $w( $id, 'hxb/heading', array( 'text' => $text, 'tag' => 'h3' ) );
$row  = array( 'display' => 'flex', 'direction' => 'row', 'gap' => '20px' );
$col  = array( 'display' => 'flex', 'direction' => 'column', 'gap' => '12px' );
$tree = array(
	'version' => 2,
	'root'    => array(
		$box(
			'root2',
			array( 'gap' => '40px', 'padding' => '20px', 'max_width' => '1000px' ) + $col,
			array(
				$box( 'br', $row + array( 'align' => 'center' ), array( $box( 'brc', $col + array( 'grow' => 1, 'basis' => '0%' ), array( $h( 'h1', 'One' ), $h( 'h2', 'Two' ), $h( 'h3', 'Three' ) ) ), $w( 'b1', 'hxb/brace', array( 'text' => 'Everything together' ) ) ) ),
				$box( 'bc', $col, array( $h( 'h4', 'Wide' ), $w( 'b2', 'hxb/brace', array( 'side' => 'bottom' ) ) ) ),
				$w( 'p1', 'hxb/path', array( 'items' => array( array( 'title' => 'A', 'text' => str_repeat( 'Long text. ', 30 ) ), array( 'title' => 'B' ), array( 'title' => 'C' ) ) ) ),
				$w( 's1', 'hxb/split-image', array( 'image' => $img, 'layout' => 'mo', 'ratio' => '3x2' ) ),
				$w( 'f1', 'hxb/paper-photo', array( 'image' => $img, 'look' => 'torn', 'width' => '900' ) ),
				$box( 't1', $col + array( 'torn' => 'both', 'bg_color' => '#fef3c7', 'padding' => '40px' ), array( $h( 'h5', 'Torn' ) ), array( 'responsive' => array( 'mobile' => array( 'torn' => 'none' ) ) ) ),
				$w( 'q1', 'hxb/trait-scale', array( 'items' => array( array( 'name' => 'Taste', 'left' => 'Mild', 'right' => 'Sharp', 'value' => '50' ) ) ) ),
			)
		),
	),
);
$page = fn( string $title ): int => (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => '' ) );
$pid  = $page( 'Blocks 1160' );
file_put_contents( __DIR__ . '/blocks2_id.txt', $pid . "\n" . $page( 'Blocks editor 1160' ) );
$save = Storage::save( $pid, $tree );
check( 'page: saved without warnings', ! $save['warnings'] );
$again = Storage::save( $pid, $save['tree'] );
check( 'page: saving again changes nothing', $again['tree'] === $save['tree'] && ! $again['warnings'] );

echo $fail ? "FAILED: $fail\n" : "ok: blocks 1.16.0\n";
exit( $fail ? 1 : 0 );
