<?php
define('WP_ADMIN', true);
require getenv('HEXA_WP_LOAD') ?: '/home/claude/wptest/wp/wp-load.php';
use HexaBuilder\Core\{Settings,Site_Health};
wp_set_current_user(1);
function chk($n,$c){ echo ($c?'ok    ':'FAIL  ').$n."\n"; }
// Site Health
$info = Site_Health::debug_information(array());
chk('debug info section', isset($info['hexabuilder']['fields']['version']) && $info['hexabuilder']['fields']['version']['value']===HEXA_VERSION);
chk('debug info has no secrets', !str_contains(json_encode($info), ABSPATH));
$t = apply_filters('site_status_tests', array());
chk('direct test registered', isset($t['direct']['hexabuilder_css']));
$r = Site_Health::test_css_dir(); chk('css test result', in_array($r['status'],array('good','recommended'),true) && $r['test']==='hexabuilder_css');
// Settings: widgets screen save
$_POST = array('action'=>'hexa_save_widgets','_wpnonce'=>wp_create_nonce('hexa_save_widgets'),'hexa_enabled'=>array_values(array_diff(array_map(fn($w)=>$w->id(),\HexaBuilder\Widgets\Registry::all()),array('hxb/divider'))));
$_REQUEST = $_POST;
add_filter('wp_redirect', function(){ throw new Exception('redirect'); });
try { \HexaBuilder\Admin\Widgets_Screen::handle_save(); } catch (Exception $e) {}
Settings::reset_cache();
chk('divider disabled', Settings::stored()['disabled_widgets']===array('hxb/divider'));
// saving the main settings form must keep disabled widgets
update_option('hexa_settings', Settings::sanitize(array('post_types'=>array('page'),'container_width'=>'1140px')));
chk('settings save keeps disabled widgets', Settings::stored()['disabled_widgets']===array('hxb/divider'));
// non-admin cannot save
$u = wp_insert_user(array('user_login'=>'ed_'.wp_rand(),'user_pass'=>'x','role'=>'editor'));
wp_set_current_user($u);
$_POST['_wpnonce']=wp_create_nonce('hexa_save_widgets'); $_POST['hexa_enabled']=array();
add_filter('wp_die_handler', fn()=>function($m){ throw new Exception('die'); });
$denied=false; try { \HexaBuilder\Admin\Widgets_Screen::handle_save(); } catch (Exception $e) { $denied = $e->getMessage()==='die'; }
chk('editor role denied', $denied && Settings::stored()['disabled_widgets']===array('hxb/divider'));
require_once ABSPATH.'wp-admin/includes/user.php'; wp_delete_user($u);
// renders screen
require_once ABSPATH.'wp-admin/includes/template.php'; wp_set_current_user(1); ob_start(); \HexaBuilder\Admin\Widgets_Screen::render(); $h=ob_get_clean();
chk('screen lists widgets and marks PRO ones', str_contains($h,'hxb/divider') && !str_contains($h,'Essentials') && str_contains($h,'>PRO<') && !str_contains($h,'WooCommerce') && !preg_match('~href="https?://(?!'.preg_quote(wp_parse_url(home_url(),PHP_URL_HOST),'~').'[:/])~',$h));
// uninstall cleanup: runs the real uninstall.php; DELETES ALL HexaBuilder data (layouts, settings) of this site.
if ( '1' !== getenv( 'HEXA_TEST_DESTRUCTIVE' ) ) {
	echo "skip  uninstall cleanup (destructive: run with HEXA_TEST_DESTRUCTIVE=1 on a throw-away site)\n";
	exit( 0 );
}
update_post_meta(1,'_hexa_template','canvas'); update_post_meta(1,'_hexa_css_stamp','x'); update_option('hexa_css_epoch','5'); set_transient('hexa_css_lock_9',1,60);
$s=get_option('hexa_settings'); $s['delete_data']=1; update_option('hexa_settings',$s);
define( 'WP_UNINSTALL_PLUGIN', plugin_basename( HEXA_FILE ) );
include HEXA_DIR . 'uninstall.php';
wp_cache_flush();
global $wpdb;
chk('uninstall removed template/stamp meta', 0===(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key IN ('_hexa_template','_hexa_css_stamp')"));
chk('uninstall removed epoch+lock+settings', false===get_option('hexa_css_epoch') && false===get_transient('hexa_css_lock_9') && false===get_option('hexa_settings'));
