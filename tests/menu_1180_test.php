<?php
/**
 * HexaBuilder 1.18.0 / PRO 2.12.0: data of the site entered once, the HexaApp menu and the descriptions of widgets.
 *   HEXA_WP_LOAD=/path/to/wp/wp-load.php HEXA_BASE=http://127.0.0.1:8099 php tests/menu_1180_test.php
 */
require getenv( 'HEXA_WP_LOAD' ) ?: exit( "set HEXA_WP_LOAD\n" );
require_once ABSPATH . 'wp-admin/includes/admin.php';

use HexaBuilder\Admin\{App_Menu, Help_Page, Licences_Screen, Site_Screen};
use HexaBuilder\Core\{Settings, Site_Data};
use HexaBuilder\Widgets\{Registry, Widget_Help};

$fail = 0;
function check( string $name, $cond ): void {
	global $fail;
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	$fail += $cond ? 0 : 1;
}
$forget = static function (): void { // The menu is put together once per request.
	( new ReflectionProperty( App_Menu::class, 'memo' ) )->setValue( null, null );
};
wp_set_current_user( 1 );
$keep = array( get_option( Site_Data::OPTION ), get_option( Settings::OPTION ), get_option( 'wp_page_for_privacy_policy' ) );
delete_option( Site_Data::OPTION );

// --- Data of the site -------------------------------------------------------------------------------
$page = (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Terms' ) );
Site_Data::save( array( 'company' => ' Acme <b>Ltd</b> ', 'email' => 'not an address', 'phone' => '+48 111', 'address' => "Street 1\nTown", 'terms' => (string) $page, 'privacy' => (string) $page, 'other' => 'x' ) );
check( 'values are cleaned', 'Acme Ltd' === Site_Data::get( 'company' ) && '' === Site_Data::get( 'email' ) && "Street 1\nTown" === Site_Data::get( 'address' ) && ! isset( get_option( Site_Data::OPTION )['other'] ) );
check( 'pages: terms here, privacy in WordPress', (string) $page === Site_Data::get( 'terms' ) && (int) get_option( 'wp_page_for_privacy_policy' ) === $page && ! isset( get_option( Site_Data::OPTION )['privacy'] ) );
Site_Data::save( array( 'phone' => '+48 222', 'terms' => '999999' ) );
check( 'fields that were not sent stay, a page that does not exist is refused', 'Acme Ltd' === Site_Data::get( 'company' ) && '+48 222' === Site_Data::get( 'phone' ) && '' === Site_Data::get( 'terms' ) );
$tokens = Settings::defaults()['tokens'];
Site_Data::save( array( 'tokens' => array( 'color-primary' => $tokens['color-primary'], 'color-secondary' => $tokens['color-secondary'] ) ) );
check( 'colours HexaBuilder starts with do not count as chosen', '' === Site_Data::get( 'primary' ) && '' === Site_Data::get( 'on_primary' ) );
Site_Data::save( array( 'tokens' => array( 'color-primary' => '#ffcc00', 'color-secondary' => 'red;}', 'spacing-md' => '99px' ) ) );
check( 'a chosen colour is used, with a readable text colour', '#ffcc00' === Site_Data::get( 'primary' ) && '#111827' === Site_Data::get( 'on_primary' ) && '#ffffff' === Site_Data::readable_on( '#1e3a8a' ) );
check( 'only colours can be changed here, and only to colours', ! str_contains( (string) wp_json_encode( Settings::stored() ), 'red;' ) && '99px' !== ( Settings::stored()['tokens']['spacing-md'] ?? '' ) );
$skin = static fn( $d ) => array( 'phone' => '+1 555', 'bad' => array( 1 ) ) + $d;
add_filter( 'hexa_site_data', $skin );
Site_Data::reset();
check( 'a skin can give its own values', '+1 555' === Site_Data::get( 'phone' ) && 'Acme Ltd' === Site_Data::get( 'company' ) && '+48 222' === Site_Data::stored()['phone'] );
remove_filter( 'hexa_site_data', $skin );
Site_Data::reset();

// --- Menu -------------------------------------------------------------------------------------------
$forget();
$items = App_Menu::columns()['hexabuilder']['sections']['']['items'];
check( 'HexaBuilder: eight items in order', array( 'start', 'widgets', 'brand', 'fonts', 'header', 'footer', 'contact', 'settings' ) === array_keys( $items ) );
check( 'three of them are also on the left', array( 'start', 'widgets', 'settings' ) === array_keys( array_filter( $items, static fn( $i ) => $i['left'] ) ) );
$more = static function ( $c ) {
	$c['hexaaddons']['sections']['shop']['items'] = array(
		'a' => array( 'label' => 'Orders <i>', 'url' => admin_url( 'edit.php' ), 'cap' => 'edit_posts', 'badge' => 3, 'left' => true ),
		'b' => array( 'label' => 'No address' ),
	);
	return $c;
};
add_filter( 'hexa_app_menu', $more );
$forget();
check( 'an item without an address is left out', array( 'a' ) === array_keys( App_Menu::columns()['hexaaddons']['sections']['shop']['items'] ) );
$editor = (int) wp_insert_user( array( 'user_login' => 'menu_' . wp_rand(), 'user_pass' => 'x', 'role' => 'editor' ) );
wp_set_current_user( $editor );
$forget();
check( 'an editor sees only what they may open', array( 'a' ) === array_keys( App_Menu::columns()['hexaaddons']['sections']['shop']['items'] ) && ! isset( App_Menu::columns()['hexabuilder'] ) );
wp_set_current_user( 0 );
$forget();
check( 'a visitor sees nothing', array() === App_Menu::columns() );
wp_set_current_user( 1 );
$forget();
show_admin_bar( true );
ob_start();
App_Menu::panel();
$html = (string) ob_get_clean();
check( 'the menu is escaped and shows the number of new items', str_contains( $html, 'Orders &lt;i&gt;' ) && str_contains( $html, '<b>3<span' ) );

// The left menu: separate items of the plugins become one.
$GLOBALS['plugin_page'] = 'hexa-widgets';
$GLOBALS['pagenow']     = 'admin.php';
$GLOBALS['typenow']     = '';
$GLOBALS['menu']        = array(
	3  => array( 'Posts', 'edit_posts', 'edit.php', '', 'menu-top', 'menu-posts', '' ),
	58 => array( 'HexaBuilder', 'manage_options', 'hexa-settings', '', 'menu-top', 'toplevel_page_hexa-settings', '' ),
	59 => array( 'HexaAddOns', 'manage_options', 'hexa-addons', '', 'menu-top', 'toplevel_page_hexa-addons', '' ),
);
$GLOBALS['submenu']     = array( 'hexa-settings' => array( array( 'Widgets', 'manage_options', 'hexa-widgets' ) ), 'hexa-addons' => array( array( 'Modules', 'manage_options', 'hexa-addons' ) ) );
$parent = App_Menu::left( 'hexa-settings' );
$left   = array_column( $GLOBALS['submenu']['hexa-settings'], 0 );
check( 'left menu: one HexaApp, licences first, a heading for each plugin', array( 3, 58 ) === array_keys( $GLOBALS['menu'] ) && 'HexaApp' === $GLOBALS['menu'][58][0] && array( 'Licences', 'HexaBuilder', 'Start', 'Widgets', 'Settings', 'HexaAddOns', 'Orders <i>' ) === $left );
check( 'the open screen is marked', 'hexa-settings' === $parent && str_contains( (string) App_Menu::left_current( '', 'hexa-settings' ), 'page=hexa-widgets' ) && 'x' === App_Menu::left_current( 'x', 'edit.php' ) );
$GLOBALS['menu'] = array( 5 => array( 'Users', 'list_users', 'users.php', '', '', 'menu-users' ), 59 => array( 'HexaAddOns', 'manage_options', 'edit.php?post_type=hexa_quiz', '', '', 'toplevel_page_hexa-addons' ) );
App_Menu::let_in( false );
$screen = $GLOBALS['menu'][59][1];
unset( $GLOBALS['plugin_page'] );
$GLOBALS['pagenow'] = 'edit.php';
App_Menu::let_in( false );
check( 'an editor may open lists below our item, but not its screens', 'manage_options' === $screen && 'read' === $GLOBALS['menu'][59][1] && 'list_users' === $GLOBALS['menu'][5][1] );
remove_filter( 'hexa_app_menu', $more );
$forget();
$GLOBALS['menu']    = array( 58 => array( 'HexaBuilder', 'manage_options', 'hexa-settings', '', 'menu-top', 'toplevel_page_hexa-settings', '' ), 60 => array( 'HexaThemes', 'manage_options', 'hexathemes', '', 'menu-top', 'toplevel_page_hexathemes', '' ) );
$GLOBALS['submenu'] = array( 'hexathemes' => array( array( 'Skins', 'manage_options', 'hexathemes' ), array( 'Licence', 'manage_options', 'hexathemes-license' ) ) );
App_Menu::left( 'edit.php' );
check( 'an older HexaThemes keeps all its screens', in_array( 'Licence', array_column( $GLOBALS['submenu']['hexa-settings'], 0 ), true ) );

// --- Descriptions and screens -----------------------------------------------------------------------
$none = array();
foreach ( Registry::all() as $widget ) {
	if ( str_starts_with( $widget::class, 'HexaBuilder\\' ) && 'hxb/pro-note' !== $widget->id() ) { // That one exists only in the tests.
		ob_start();
		Help_Page::widget( $widget->id() );
		$out = (string) ob_get_clean();
		if ( '' === Widget_Help::text( $widget ) || ! str_contains( $out, esc_html( $widget->title() ) ) ) {
			$none[] = $widget->id();
		}
	}
}
check( 'every widget says what it is for ' . implode( ', ', $none ), ! $none );
ob_start();
Licences_Screen::render();
$out = (string) ob_get_clean();
check( 'licences: the plugins of this site', str_contains( $out, 'HexaBuilder' ) && str_contains( $out, HEXA_VERSION ) );
ob_start();
Site_Screen::rows( 'contact' );
$out = (string) ob_get_clean();
check( 'texts and contact: every field', ! array_filter( array_keys( Site_Data::fields() ), static fn( $k ) => ! str_contains( $out, 'hexa_site[' . $k . ']' ) ) );

wp_delete_user( $editor );
wp_delete_post( $page, true );
foreach ( array( Site_Data::OPTION, Settings::OPTION, 'wp_page_for_privacy_policy' ) as $i => $name ) {
	false === $keep[ $i ] ? delete_option( $name ) : update_option( $name, $keep[ $i ] );
}
echo $fail ? "FAILED: $fail\n" : "ok: menu 1.18.0\n";
exit( $fail > 0 ? 1 : 0 );
