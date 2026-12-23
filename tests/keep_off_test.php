<?php
/**
 * Widgets and element settings of a switched-off plugin or module stay in the layout (1.10.0 / PRO 2.4.0):
 *   HEXA_WP_LOAD=/path/to/wp/wp-load.php php tests/keep_off_test.php
 */
require getenv( 'HEXA_WP_LOAD' ) ?: exit( "set HEXA_WP_LOAD\n" );

use HexaBuilder\Builder\{Css_Writer, Frontend, Storage};
use HexaBuilder\Widgets\{Registry, Widget_Base};

$fail = 0;
function check( string $name, $cond ): void {
	global $fail;
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
}
class Keep_Off_Widget extends Widget_Base {
	public function id(): string { return 'test/keep'; }
	public function title(): string { return 'Keep'; }
	public function fields(): array { return array( 'text' => array( 'type' => 'text', 'label' => 'T', 'default' => '' ) ); }
	public function render( array $data, string $class ): string { return '<p class="' . esc_attr( $class ) . '">KEEP-' . esc_html( $data['text'] ) . '</p>'; }
}
$widget = static fn( $w ) => array_merge( $w, array( new Keep_Off_Widget() ) );
$extra  = static function ( $e, $raw ) { if ( isset( $raw['keepext'] ) ) { $e['keepext'] = array( 'v' => (int) $raw['keepext']['v'] ); } return $e; };
$on     = static function () use ( $widget, $extra ) { add_filter( 'hexa_register_widgets', $widget ); add_filter( 'hexa_node_extra', $extra, 10, 2 ); Registry::reset(); };
$off    = static function () use ( $widget, $extra ) { remove_filter( 'hexa_register_widgets', $widget ); remove_filter( 'hexa_node_extra', $extra, 10 ); Registry::reset(); };
$w      = static fn( string $id, string $text, string $type = 'test/keep' ) => array( 'id' => $id, 'type' => 'widget', 'widget' => $type, 'data' => array( 'text' => $text ) );
$root   = static fn( array $children, array $more = array() ) => array( 'version' => 2, 'root' => array( array( 'id' => 'box', 'type' => 'container', 'props' => array(), 'children' => $children ) + $more ) );
$view   = static fn( int $id ) => Frontend::view_html( (string) get_post_field( 'post_content', $id, 'raw' ), $id );

wp_set_current_user( 1 );
$on();
$id   = (int) wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'Keep', 'post_status' => 'publish' ) );
Storage::save( $id, $root( array( $w( 'k1', 'one' ), $w( 'h1', 'H', 'hxb/heading' ) ), array( 'keepext' => array( 'v' => 5 ) ) ) );
$tree  = Storage::load( $id );
$stamp = Css_Writer::post_stamp( $id );
check( 'shown while on', str_contains( $view( $id ), 'KEEP-one' ) );

$off();
check( 'CSS is rebuilt when a widget goes off', Css_Writer::post_stamp( $id ) !== $stamp );
wp_update_post( array( 'ID' => $id, 'post_title' => 'Quick edit' ) );
check( 'off: nothing shown', ! str_contains( $view( $id ), 'KEEP' ) && str_contains( $view( $id ), '>H<' ) );
$r = Storage::save( $id, $tree );
check( 'off: saving keeps the widget and the setting', Storage::load( $id ) == $tree && array() === $r['warnings'] );
$forged = $tree;
$forged['root'][0]['children'][0]['data']['text'] = 'forged';
$forged['root'][0]['children'][0]['evil']         = 'x';
$forged['root'][0]['keepext']                     = array( 'v' => 9 );
$forged['root'][0]['children'][]                  = $w( 'k2', 'added' );
$forged['root'][0]['children'][]                  = $w( 'k1', 'same id' );
$forged['root'][0]['children'][]                  = $w( 'h1x', 'other', 'test/none' );
Storage::save( $id, $forged );
$got = Storage::load( $id )['root'][0];
check( 'off: cannot be changed or added', array( 'k1', 'h1' ) === array_column( $got['children'], 'id' ) && $tree['root'][0]['children'][0] == $got['children'][0] );
check( 'off: a changed setting is not accepted', ! isset( $got['keepext'] ) );
Storage::save( $id, $tree );
$moved = $tree;
$moved['root'][0]['children'] = array_reverse( $tree['root'][0]['children'] );
$moved['root'][0]['children'][1]['name'] = 'My <b>name</b>';
Storage::save( $id, $moved );
$got = Storage::load( $id )['root'][0]['children'];
check( 'off: can be moved and renamed', 'k1' === $got[1]['id'] && 'My name' === $got[1]['name'] );

$other = (int) wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'Other', 'post_status' => 'publish' ) );
$r     = Storage::save( $other, $tree );
check( 'off: not accepted on another page', array( 'h1' ) === array_column( Storage::load( $other )['root'][0]['children'], 'id' ) && $r['warnings'] );

$on();
check( 'back on: shown without saving', str_contains( $view( $id ), 'KEEP-one' ) );
$off();
Storage::save( $id, $root( array( $w( 'h1', 'H', 'hxb/heading' ) ) ) );
check( 'off: can be deleted', array( 'h1' ) === array_column( Storage::load( $id )['root'][0]['children'], 'id' ) );
wp_delete_post( $id, true );
wp_delete_post( $other, true );
echo $fail ? "FAILED: $fail\n" : "ALL OK\n";
exit( $fail ? 1 : 0 );
