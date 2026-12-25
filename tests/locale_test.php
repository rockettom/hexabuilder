<?php
/**
 * post_content is generated in the language of the site, not of the person who saves (1.11.2 / PRO 2.5.2):
 *   HEXA_WP_LOAD=/path/to/wp/wp-load.php php tests/locale_test.php
 */
require getenv( 'HEXA_WP_LOAD' ) ?: exit( "set HEXA_WP_LOAD\n" );

use HexaBuilder\Builder\Storage;
use HexaBuilder\Widgets\{Registry, Widget_Base};

$fail = 0;
function check( string $name, $cond, $info = '' ): void {
	global $fail;
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . ( $cond ? '' : ' - ' . $info ) . "\n";
	$fail += $cond ? 0 : 1;
}
class Locale_Widget extends Widget_Base {
	public function id(): string { return 'test/locale'; }
	public function title(): string { return 'Locale'; }
	public function fields(): array { return array(); }
	public function render( array $data, string $class ): string { return '<p>LANG-' . esc_html( determine_locale() ) . '</p>'; }
}
add_filter( 'hexa_register_widgets', static fn( $w ) => array_merge( $w, array( new Locale_Widget() ) ) );
Registry::reset();

$available = static function ( string $locale ): bool {
	$switched = switch_to_locale( $locale );
	if ( $switched ) {
		restore_previous_locale();
	}
	return $switched;
};
$site  = get_locale();
$other = 'en_US' === $site ? 'pl_PL' : 'en_US';
if ( ! $available( $other ) ) {
	exit( "ok   skipped: install the language $other on the test site to run this test\n" );
}

$id   = (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Locale' ) );
$tree = array( 'version' => 2, 'root' => array( array( 'id' => 'box', 'type' => 'container', 'props' => array(), 'children' => array( array( 'id' => 'wloc', 'type' => 'widget', 'widget' => 'test/locale', 'data' => array() ) ) ) ) );
$html = static fn(): string => (string) get_post_field( 'post_content', $id, 'raw' );

// The person who saves uses the admin in another language.
$user = static fn(): string => $other;
add_filter( 'determine_locale', $user, 5 );
check( 'the test user has another language', determine_locale() === $other, determine_locale() );
Storage::save( $id, $tree );
check( 'saved in the language of the site', str_contains( $html(), 'LANG-' . $site ), $html() );
wp_update_post( array( 'ID' => $id, 'post_title' => 'Locale 2' ) );
check( 'Quick Edit keeps the language of the site', str_contains( $html(), 'LANG-' . $site ), $html() );
check( 'the language of the user is back afterwards', determine_locale() === $other, determine_locale() );
remove_filter( 'determine_locale', $user, 5 );

add_filter( 'hexa_content_locale', $user );
Storage::save( $id, $tree );
check( 'a multilingual plugin can set the language of the page', str_contains( $html(), 'LANG-' . $other ), $html() );
remove_filter( 'hexa_content_locale', $user );
Storage::save( $id, $tree );
check( 'back to the language of the site', str_contains( $html(), 'LANG-' . $site ), $html() );

wp_delete_post( $id, true );
echo $fail ? "FAILED: $fail\n" : "All checks passed\n";
exit( $fail ? 1 : 0 );
