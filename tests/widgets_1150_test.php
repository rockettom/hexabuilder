<?php
/**
 * HexaBuilder 1.15.0 / PRO 2.9.0: honeycomb, even cards, connector, dimensions on a photo, stamp.
 *   HEXA_WP_LOAD=/path/to/wp/wp-load.php HEXA_BASE=http://127.0.0.1:8099 php tests/widgets_1150_test.php
 * Also makes the pages for e2e-blocks.mjs (IDs in blocks_id.txt).
 */
require getenv( 'HEXA_WP_LOAD' ) ?: exit( "set HEXA_WP_LOAD\n" );

use HexaBuilder\Builder\{Storage, Tree};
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
$w    = fn( string $id, string $type, array $data, array $more = array() ): array => array( 'id' => $id, 'type' => 'widget', 'widget' => $type, 'data' => $data ) + $more;
$box  = fn( string $id, array $props, array $children, array $more = array() ): array => array( 'id' => $id, 'type' => 'container', 'props' => $props, 'children' => $children ) + $more;
$page = fn( string $title ): int => (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => '' ) );
wp_set_current_user( 1 );
$imgs = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) );
$img  = (string) ( $imgs[0] ?? '' );

// --- Connector --------------------------------------------------------------------------------------
check( 'connector: nothing on the page until both elements are chosen', '' === $render( 'hxb/connector', array( 'from' => 'a' ) ) && '' === $render( 'hxb/connector', array( 'from' => 'a', 'to' => 'a' ) ) );
check( 'connector: the editor says what to do', str_contains( $render( 'hxb/connector', array(), 'hxb-preview' ), 'hxb-conn-empty' ) );
$html = $render( 'hxb/connector', array( 'from' => 'a', 'to' => 'b', 'ends' => 'both', 'line' => 'dashed', 'width' => '4', 'label' => '<b>2</b> & 3' ) );
check( 'connector: elements, look and caption', str_contains( $html, 'data-from="a" data-to="b"' ) && str_contains( $html, 'data-ends="both"' ) && str_contains( $html, 'hxb-conn--dashed' ) && str_contains( $html, '--hxb-cw:4px' ) && str_contains( $html, '>2 &amp; 3</span>' ) );
check( 'connector: a bad element ID is refused', '' === Registry::get( 'hxb/connector' )->sanitize( array( 'from' => '"><script>' ) )['from'] );

// --- Dimensions -------------------------------------------------------------------------------------
$dim = Registry::get( 'hxb/dimensions' );
$one = $dim->sanitize( array( 'lines' => array( array( 'label' => 'x', 'x1' => '-5', 'y1' => '250', 'x2' => 'abc', 'y2' => '33.333' ) ) ) )['lines'][0];
check( 'dimensions: places stay on the photo, with the default for nonsense', array( '0', '100', '80', '33.33' ) === array( $one['x1'], $one['y1'], $one['x2'], $one['y2'] ) );
check( 'dimensions: nothing without a photo, a sample in the editor', '' === $render( 'hxb/dimensions', array() ) && 2 === substr_count( $render( 'hxb/dimensions', array(), 'hxb-preview' ), 'hxb-dim__line"' ) );
if ( '' !== $img ) {
	$src  = wp_get_attachment_image_src( (int) $img, 'large' );
	$html = $render( 'hxb/dimensions', array( 'image' => $img, 'lines' => array( array( 'label' => '90 <i>cm</i>', 'x1' => '50', 'y1' => '20', 'x2' => '50', 'y2' => '70' ), array( 'label' => 'dot', 'x1' => '5', 'y1' => '5', 'x2' => '5', 'y2' => '5' ) ) ) );
	$len  = rtrim( rtrim( number_format( 50 * $src[2] / $src[1], 2, '.', '' ), '0' ), '.' );
	check( 'dimensions: a vertical line has the right length for the shape of the photo', str_contains( $html, 'left:50%;top:20%;width:' . $len . '%;transform:rotate(90deg)' ) );
	check( 'dimensions: a line without length is left out, texts are plain', 1 === substr_count( $html, '<li>' ) && str_contains( $html, '>90 cm</span>' ) );
}

// --- Stamp ------------------------------------------------------------------------------------------
$html = $render( 'hxb/stamp', array( 'top' => 'Żółty "test"', 'bottom' => 'B', 'center' => '5<6', 'worn' => true, 'turn' => '99' ) );
check( 'stamp: texts, name for screen readers, limited rotation', str_contains( $html, 'ŻÓŁTY &quot;TEST&quot;' ) && str_contains( $html, 'role="img" aria-label="Żółty &quot;test&quot;, 5&lt;6, B"' ) && str_contains( $html, 'rotate(45deg)' ) );
check( 'stamp: worn ink only when chosen', str_contains( $html, 'url(#hxb-x-w)' ) && ! str_contains( $render( 'hxb/stamp', array( 'worn' => false ) ), '<filter' ) );
check( 'stamp: nothing when it is empty', '' === $render( 'hxb/stamp', array( 'top' => '', 'bottom' => '', 'center' => '' ) ) );

// --- Page for the browser test ----------------------------------------------------------------------
$h    = fn( string $id, string $text, array $more = array() ): array => $w( $id, 'hxb/heading', array( 'text' => $text, 'tag' => 'h3' ), $more );
$card = fn( string $id, string $title, string $text, array $extra = array() ): array => $box( $id, array( 'display' => 'flex', 'direction' => 'column', 'align' => 'start', 'gap' => '12px', 'padding' => '20px' ), array_merge( array( $h( $id . '_h', $title ), $w( $id . '_t', 'hxb/text', array( 'content' => "<p>$text</p>" ) ) ), $extra, array( $w( $id . '_b', 'hxb/button', array( 'text' => 'Buy' ) ) ) ) );
$tree = array(
	'version' => 2,
	'root'    => array(
		$box(
			'root1',
			array( 'display' => 'flex', 'direction' => 'column', 'gap' => '40px', 'padding' => '20px', 'max_width' => '1000px' ),
			array(
				$box( 'honey', array( 'display' => 'honeycomb', 'columns' => 3, 'gap' => '12px' ), array( $h( 'x1', '1' ), $w( 'x2', 'hxb/image', array( 'image' => $img ) ), $h( 'x3', '3' ), $w( 'xc', 'hxb/connector', array( 'from' => 'x1', 'to' => 'x3' ) ), $h( 'x4', '4', array( 'props' => array( 'hide_mobile' => true ) ) ), $h( 'x5', '5' ), $h( 'x6', '6' ) ), array( 'responsive' => array( 'mobile' => array( 'columns' => 2, 'gap' => '0' ) ) ) ),
				$box( 'cards', array( 'display' => 'cards', 'columns' => 3, 'gap' => '24px' ), array( $card( 'k1', 'Short', 'One.' ), $card( 'k2', 'A much longer title that surely needs more than one line here', str_repeat( 'Longer text. ', 12 ), array( $w( 'k2_p', 'hxb/text', array( 'content' => '<p>Price</p>' ) ) ) ), $card( 'k3', 'Middle', 'Two sentences. Here.' ) ), array( 'responsive' => array( 'mobile' => array( 'columns' => 1 ) ) ) ),
				$w( 'l1', 'hxb/connector', array( 'from' => 'k1', 'to' => 'k2', 'label' => 'then' ) ),
				$w( 'l2', 'hxb/connector', array( 'from' => 'k1', 'to' => 'k3', 'shape' => 'elbow' ) ),
				$w( 'd1', 'hxb/dimensions', array( 'image' => $img ) ),
				$w( 's1', 'hxb/stamp', array() ),
			)
		),
	),
);
$pid  = $page( 'Blocks 1150' );
file_put_contents( __DIR__ . '/blocks_id.txt', $pid . "\n" . $page( 'Blocks editor 1150' ) ); // Before the REST request below: it sets the global $page.
$save = Storage::save( $pid, $tree );
check( 'page: saved without warnings', ! $save['warnings'] );
$again = Storage::save( $pid, $save['tree'] );
check( 'page: saving again changes nothing', $again['tree'] === $save['tree'] && ! $again['warnings'] );
$html = (string) rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/pages/' . $pid ) )->get_data()['content']['rendered'];
check( 'page: the drawings are in the content', str_contains( $html, 'hxb-conn__line' ) && str_contains( $html, 'textPath' ) );

echo $fail ? "FAILED: $fail\n" : "ok: blocks 1.15.0\n";
exit( $fail ? 1 : 0 );
