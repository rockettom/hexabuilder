<?php
define('WP_ADMIN',true); require '/home/claude/wptest/wp/wp-load.php'; wp_set_current_user(1);
use HexaBuilder\Builder\Storage; use HexaBuilder\Licensing\Feature_Gate;
function chk($n,$c){ echo ($c?'ok    ':'FAIL  ').$n."\n"; }
$mk=fn($pro,$id='p1')=>['version'=>2,'root'=>[['id'=>'c1','type'=>'container','props'=>['display'=>'flex'],'children'=>array_filter([['id'=>'h1','type'=>'widget','widget'=>'hxb/heading','data'=>['text'=>'Hi','tag'=>'h2']], $pro!==null?['id'=>$id,'type'=>'widget','widget'=>'hxb/pro-note','data'=>['text'=>$pro]]:null])]]];
$id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'S5','post_content'=>'x']);
$set=function($m){ update_option('hexa_test_lic',$m); Feature_Gate::init(); };
$set('active'); $r=Storage::save($id,$mk('pro one')); chk('active: pro widget saved', !is_wp_error($r) && str_contains(get_post($id)->post_content,'pro one'));
$set('expired'); chk('expired state', Feature_Gate::state()==='expired');
$r=Storage::save($id,$mk('pro one')); chk('expired: unchanged pro widget re-save ok', !is_wp_error($r));
$r=Storage::save($id,$mk('changed')); chk('expired: editing pro widget refused (403)', is_wp_error($r) && $r->get_error_code()==='hexa_license_locked' && ($r->get_error_data()['status']??0)===403);
$r=Storage::save($id,$mk('pro one','p2')); chk('expired: duplicate refused', is_wp_error($r));
$r=Storage::save($id,$mk(null)); chk('expired: removing pro widget ok', !is_wp_error($r) && !str_contains(get_post($id)->post_content,'pro one'));
$r=Storage::save($id,$mk('new')); chk('expired: adding pro refused', is_wp_error($r));
$set('active'); Storage::save($id,$mk('pro one'));
$set('expired'); chk('expired: published page still renders pro widget', str_contains(get_post($id)->post_content,'pro one'));
$set('grace'); chk('grace state', Feature_Gate::state()==='grace'); $r=Storage::save($id,$mk('edited in grace')); chk('grace: editing allowed', !is_wp_error($r));
$set('none'); chk('free state', Feature_Gate::state()==='free'); $r=Storage::save($id,$mk('x3')); chk('free: pro editing refused', is_wp_error($r));
// REST status code
$set('expired'); wp_set_current_user(1);
$req=new WP_REST_Request('POST','/hexa/v1/layout/'.$id); $req->set_header('content-type','application/json'); $req->set_body(wp_json_encode(['tree'=>$mk('hack')]));
$res=rest_do_request($req); chk('REST save returns 403 for locked pro edit', $res->get_status()===403);
// Site Health + widgets screen
$info=HexaBuilder\Core\Site_Health::debug_information([]); chk('site health shows licence state', ($info['hexabuilder']['fields']['license']['value']??'')==='expired');
require_once ABSPATH.'wp-admin/includes/template.php'; ob_start(); HexaBuilder\Admin\Widgets_Screen::render(); $h=ob_get_clean();
chk('widgets screen shows expired notice', str_contains($h,'premium widgets are read-only'));
$set('active'); echo "ID=$id\n"; update_option('hexa_s5_id',$id);
