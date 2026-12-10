<?php
define('WP_ADMIN', true); require getenv('HEXA_WP_LOAD') ?: '/home/claude/wptest/wp/wp-load.php'; wp_set_current_user(1);
use HexaBuilder\Builder\Storage;
update_option('hexa_settings', \HexaBuilder\Core\Settings::sanitize(array('post_types'=>array('page','post'),'disabled_widgets'=>array('hxb/divider'))));
$id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'S4','post_content'=>'x']);
Storage::save($id,['version'=>2,'root'=>[['id'=>'c1','type'=>'container','props'=>['display'=>'flex'],'children'=>[['id'=>'d1','type'=>'widget','widget'=>'hxb/divider','data'=>[]]]]]],'default');
echo $id;
