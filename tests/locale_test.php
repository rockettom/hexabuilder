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
	public function fields(): array {
		$text = 'DEF-' . determine_locale();
		return array(
			'label' => array( 'type' => 'text', 'label' => 'LABEL-' . determine_locale(), 'default' => $text ),
			'items' => array(
				'type'        => 'repeater',
				'label'       => 'Items',
				'item_fields' => array( 'name' => array( 'type' => 'text', 'label' => 'LABEL-' . determine_locale(), 'default' => $text ) ),
				'default'     => array( array( 'name' => $text ) ),
			),
		);
	}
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
$data = Storage::load( $id )['root'][0]['children'][0]['data'] ?? array();
check( 'missing values are filled in the language of the site', 'DEF-' . $site === ( $data['label'] ?? '' ), wp_json_encode( $data ) );

// The editor: labels in the language of the user, texts that go into the page in the language of the site.
$make   = new ReflectionMethod( \HexaBuilder\Builder\Editor_Screen::class, 'config' );
$config = $make->invoke( null, get_post( $id ) );
$fields = array_column( $config['widgets'], 'fields', 'id' );
$mine   = $fields['test/locale'];
check( 'default text of a new widget: language of the site', 'DEF-' . $site === $mine['label']['default'], wp_json_encode( $mine ) );
check( 'label in the editor: language of the user', 'LABEL-' . $other === $mine['label']['label'], wp_json_encode( $mine ) );
check( 'default list: language of the site', 'DEF-' . $site === $mine['items']['default'][0]['name'], wp_json_encode( $mine ) );
check( 'new item of a list: language of the site', 'DEF-' . $site === $mine['items']['item_fields']['name']['default'], wp_json_encode( $mine ) );
check( 'label in a list: language of the user', 'LABEL-' . $other === $mine['items']['item_fields']['name']['label'], wp_json_encode( $mine ) );
$defaults = static function ( array $fields ) use ( &$defaults ): array {
	return array_map( static fn( $f ) => array( $f['default'] ?? null, $defaults( (array) ( $f['item_fields'] ?? array() ) ) ), $fields );
};
$expected = Storage::in_content_locale( 0, static fn(): array => array_map( static fn( $w ): array => $defaults( $w->fields() ), Registry::all() ) );
$wrong    = array_keys( array_filter( $expected, static fn( $want, $key ): bool => $want !== $defaults( $fields[ $key ] ?? array() ), ARRAY_FILTER_USE_BOTH ) );
check( 'default texts of all ' . count( $expected ) . ' widgets: language of the site', array() === $wrong, implode( ', ', $wrong ) );
$sample = array( 'en_US' => 'Get in touch', 'pl_PL' => 'Skontaktuj się' );
check( 'ready-made sections: language of the site', ( $sample[ $site ] ?? '' ) === $config['samples']['get_in_touch'], $config['samples']['get_in_touch'] );
if ( isset( $fields['hxb/stats'] ) ) {
	$word = array( 'en_US' => 'Projects', 'pl_PL' => 'Projekty' );
	check( 'the Stats widget: language of the site', str_contains( (string) wp_json_encode( $fields['hxb/stats'] ), $word[ $site ] ?? '' ), wp_json_encode( $fields['hxb/stats'] ) );
}
wp_set_current_user( (int) ( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] ?? 0 ) );
$request = new WP_REST_Request( 'POST' );
$request->set_header( 'content-type', 'application/json' );
$request->set_body( wp_json_encode( array( 'widget' => 'test/locale', 'data' => array(), 'post_id' => $id ) ) );
$preview = \HexaBuilder\Rest\Rest::render( $request );
check( 'preview in the editor: language of the site', str_contains( (string) ( $preview->get_data()['html'] ?? '' ), 'LANG-' . $site ), wp_json_encode( $preview->get_data() ) );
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
