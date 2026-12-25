<?php
/**
 * HexaBuilder 1.14.0 / PRO 2.8.0: HTML, Image box, Image carousel, icon in Button, elements inside Tabs and Accordion.
 *   HEXA_WP_LOAD=/path/to/wp/wp-load.php HEXA_BASE=http://127.0.0.1:8099 php tests/widgets_1140_test.php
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
$w     = fn( string $id, string $type, array $data, array $more = array() ): array => array( 'id' => $id, 'type' => 'widget', 'widget' => $type, 'data' => $data ) + $more;
$box   = fn( string $id, array $children, array $more = array() ): array => array( 'id' => $id, 'type' => 'container', 'props' => array( 'display' => 'flex' ), 'children' => $children ) + $more;
$tree  = fn( array ...$nodes ): array => array( 'version' => 2, 'root' => $nodes );
$page  = fn( string $title ): int => (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => '' ) );
$front = fn( int $id ): string => (string) wp_remote_retrieve_body( wp_remote_get( rtrim( (string) getenv( 'HEXA_BASE' ), '/' ) . '/?page_id=' . $id, array( 'timeout' => 20 ) ) );
wp_set_current_user( 1 );
$imgs = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 3, 'fields' => 'ids' ) );

// --- HTML -----------------------------------------------------------------------------------------
$code = '<div class="mine"><script>window.hexaMine = 1 < 2 && "x";</script><iframe src="https://example.com/a"></iframe></div>';
$pid  = $page( 'HTML 1140' );
Storage::save( $pid, $tree( $box( 'c1', array( $w( 'h1', 'hxb/html', array( 'code' => $code ) ) ) ) ) );
check( 'html: an administrator saves the code as it is', Storage::load( $pid )['root'][0]['children'][0]['data']['code'] === $code );
check( 'html: the page has the code unchanged', str_contains( $front( $pid ), 'hxb-h1">' . $code . '</div>' ) );
$preview = $render( 'hxb/html', array( 'code' => $code . '<img src="x" onerror="alert(1)">' ), 'hxb-preview' );
check( 'html: the editor preview runs nothing', ! preg_match( '/<script|<iframe|onerror|hexaMine/', $preview ) && str_contains( $preview, 'hxb-html__note' ) );

$author = get_user_by( 'login', 'hexa_author' ) ?: get_user_by( 'id', wp_insert_user( array( 'user_login' => 'hexa_author', 'user_pass' => wp_generate_password(), 'role' => 'author' ) ) );
wp_set_current_user( $author->ID );
check( 'html: the author has no unfiltered_html', ! current_user_can( 'unfiltered_html' ) );
Storage::save( $pid, $tree( $box( 'c1', array( $w( 'h1', 'hxb/html', array( 'code' => $code ) ), $w( 'h2', 'hxb/html', array( 'code' => $code . '<b onclick="x()">B</b><style>p{color:red}</style>' ) ) ) ) ) );
$kids = Storage::load( $pid )['root'][0]['children'];
check( 'html: code of the administrator stays when somebody else saves', $kids[0]['data']['code'] === $code );
check( 'html: new code of an author is filtered, with the content of scripts and styles', '<div class="mine"></div><b>B</b>' === $kids[1]['data']['code'] );
Storage::save( $pid, $tree( $box( 'c1', array( $w( 'h1', 'hxb/html', array( 'code' => $code . '<script>2</script>' ) ) ) ) ) );
check( 'html: an author cannot change it into other code', ! str_contains( Storage::load( $pid )['root'][0]['children'][0]['data']['code'], '<script' ) );
wp_set_current_user( 1 );

// --- Button icon ------------------------------------------------------------------------------------
$plain = $render( 'hxb/button', array( 'text' => 'Go' ) );
check( 'button: no icon, same HTML as before', '<a class="hxb-w hxb-btn hxb-btn--primary hxb-btn--m hxb-x" href="#">Go</a>' === $plain );
check( 'button: icon before the text', (bool) preg_match( '#hxb-btn--icon[^>]*><svg class="hxb-btn__icon".*</svg><span>A &amp; B</span></a>$#', $render( 'hxb/button', array( 'text' => 'A & B', 'icon' => 'lucide:arrow-right' ) ) ) );
check( 'button: icon after the text', (bool) preg_match( '#<span>Go</span><svg.*</svg></a>$#', $render( 'hxb/button', array( 'text' => 'Go', 'icon' => 'arrow', 'icon_pos' => 'after' ) ) ) );
check( 'button: unknown icon is no icon', $plain === $render( 'hxb/button', array( 'text' => 'Go', 'icon' => '"><script>' ) ) );

// --- Image box and carousel ---------------------------------------------------------------------------
$evil = '"><script>alert(1)</script><img src=x onerror=alert(1)>';
$ib   = $render( 'hxb/image-box', array( 'image' => (string) $imgs[0], 'title' => 'T ' . $evil, 'text' => 'X' . $evil, 'alt' => $evil, 'url' => 'https://example.com/', 'position' => 'left', 'width' => '100' ) );
check( 'image box: picture, linked heading, text', 1 === substr_count( $ib, '<h3' ) && 2 === substr_count( $ib, 'href="https://example.com/"' ) && str_contains( $ib, 'hxb-imgbox--left' ) && str_contains( $ib, '--hxb-ibw:33%' ) );
check( 'image box: hostile data escaped', ! preg_match( '/<script|<img[^>]+onerror=alert/i', $ib ) );
check( 'image box: empty shows nothing on the page, a sample in the editor', '' === $render( 'hxb/image-box', array() ) && str_contains( $render( 'hxb/image-box', array(), 'hxb-preview' ), '<svg' ) );
$car = $render( 'hxb/carousel', array( 'images' => implode( ',', $imgs ) . ',999999', 'visible' => '9', 'label' => $evil ) );
check( 'carousel: only real images, safe values', count( $imgs ) === substr_count( $car, '<figure' ) && str_contains( $car, '--hxb-cn:3;' ) && ! str_contains( $car, '<script' ) );
check( 'carousel: empty shows nothing on the page, a sample in the editor', '' === $render( 'hxb/carousel', array() ) && 3 === substr_count( $render( 'hxb/carousel', array(), 'hxb-preview' ), '<svg' ) );

// --- Elements inside Tabs and Accordion ------------------------------------------------------------------
add_shortcode( 'hexa1140', fn() => 'SHORT' );
$tabs = $w(
	't1',
	'hexa/tabs',
	array( 'items' => array( array( 'label' => 'One', 'content' => 'Text one', 'slot' => 's_a' ), array( 'label' => 'Two', 'content' => '' , 'slot' => 's_b' ), array( 'label' => 'Three', 'content' => 'Old' ) ) ),
	array(
		'children' => array(
			$box( 'p2', array( $w( 'sc', 'hxb/shortcode', array( 'code' => '[hexa1140]' ) ), $w( 'ac', 'hexa/accordion', array( 'faq_schema' => true, 'items' => array( array( 'title' => 'Q', 'content' => '', 'slot' => 's_a' ) ) ), array( 'children' => array( $box( 'p3', array( $w( 'he', 'hxb/heading', array( 'text' => 'Deep' ) ) ), array( 'slot' => 's_a' ) ) ) ) ) ), array( 'slot' => 's_b' ) ),
			array( 'props' => array( 'padding' => '7px' ) ) + $box( 'p1', array( $w( 'ca', 'hxb/carousel', array( 'images' => implode( ',', $imgs ) ) ) ), array( 'slot' => 's_a' ) ),
			$box( 'p4', array(), array( 'slot' => 's_a' ) ),
			$box( 'p5', array(), array( 'slot' => 's_zzz' ) ),
			$w( 'xx', 'hxb/heading', array( 'text' => 'Stray' ), array( 'slot' => 's_b' ) ),
		),
	)
);
$pid  = $page( 'Slots 1140' );
$save = Storage::save( $pid, $tree( $box( 'c1', array( $tabs, $w( 'b1', 'hxb/button', array( 'text' => 'B' ), array( 'children' => array( $box( 'p6', array() ) ) ) ) ) ) ) );
$node = Tree::find( $save['tree'], 't1' );
check( 'slots: one container for each item is kept, strays are removed with a warning', array( 's_b', 's_a' ) === array_column( $node['children'], 'slot' ) && 4 === count( $save['warnings'] ) );
check( 'slots: a widget without places has no elements inside', ! isset( Tree::find( $save['tree'], 'b1' )['children'] ) );
$again = Storage::save( $pid, $save['tree'] );
check( 'slots: saving again changes nothing', $again['tree'] === $save['tree'] && ! $again['warnings'] );
$html = $front( $pid );
$two  = strpos( $html, 'id="hxb-tabs-hxb-t1-p1"' );
check( 'slots: elements are in the right tab, after its text', strpos( $html, 'Text one' ) < strpos( $html, 'hxb-car__track' ) && strpos( $html, 'hxb-car__track' ) < $two && $two < strpos( $html, 'Deep' ) );
check( 'slots: dynamic widgets inside are filled when the page is shown', str_contains( $save['html'], '<!--hxb:dyn id="sc"-->' ) && ! str_contains( $html, '<!--hxb:' ) );
check( 'slots: items with text only are as before', str_contains( $html, '<div class="hxb-tabs__body">Old</div>' ) );
check( 'slots: an item without text is not an empty answer in the FAQ data', ! str_contains( $html, 'FAQPage' ) );
foreach ( array( 'tabs.js', 'carousel.js', 'gallery.js' ) as $file ) {
	check( "slots: $file is loaded for a widget inside a tab", str_contains( $html, 'assets/widgets/' . $file ) );
}
$css = (string) file_get_contents( \HexaBuilder\Builder\Css_Writer::post_file( $pid ) );
check( 'slots: styles of the elements inside are in the page stylesheet', str_contains( $css, '.hxb-p1{padding:7px}' ) && str_contains( $css, '.hxb-car__track' ) && str_contains( $css, '.hxb-lb' ) );

$req = new WP_REST_Request( 'POST', '/hexa/v1/render' );
$req->set_header( 'Content-Type', 'application/json' );
$req->set_body( (string) wp_json_encode( array( 'widget' => 'hexa/accordion', 'id' => 'ac', 'data' => array( 'exclusive' => true, 'items' => array( array( 'title' => '', 'content' => '', 'slot' => 's_a' ), array( 'title' => 'T', 'content' => 'x' ) ) ) ) ) );
$prev = (string) rest_do_request( $req )->get_data()['html'];
check( 'slots: the preview marks the place and opens the item', str_contains( $prev, 'data-hxb-slot="s_a"' ) && 1 === substr_count( $prev, '<details class="hxb-acc__item" open>' ) && ! str_contains( $prev, 'name=' ) );

echo $fail ? "FAILED: $fail\n" : "ok: widgets 1.14.0\n";
exit( $fail ? 1 : 0 );
