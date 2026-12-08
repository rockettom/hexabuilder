<?php
define('WP_ADMIN',true); require '/home/claude/wptest/wp/wp-load.php'; wp_set_current_user(1);
require_once ABSPATH.'wp-admin/includes/taxonomy.php'; use HexaBuilder\Builder\Storage;
update_option('hexa_test_lic','active'); HexaBuilder\Licensing\Feature_Gate::init();
$cat=wp_insert_category(['cat_name'=>'S6 News']) ?: (int) get_cat_ID('S6 News');
foreach(get_posts(["post_type"=>["post","page"],"post_status"=>"any","numberposts"=>-1,"s"=>"S6 "]) as $old){ wp_delete_post($old->ID,true); }
foreach([1,2,3] as $n){ $pid=wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>"S6 Post $n",'post_content'=>"Body $n",'post_category'=>[$cat]]); }
wp_insert_post(['post_type'=>'post','post_status'=>'draft','post_title'=>'S6 Draft secret','post_category'=>[$cat]]);
$w=fn($id,$type,$data)=>['id'=>$id,'type'=>'widget','widget'=>$type,'data'=>$data];
$tree=['version'=>2,'root'=>[['id'=>'c1','type'=>'container','props'=>['display'=>'flex','direction'=>'column','gap'=>'16px'],'children'=>[
 $w('a1','hexa/accordion',['items'=>[['title'=>'Q one','content'=>'<p>Answer one</p>'],['title'=>'Q two','content'=>'Answer two']],'faq_schema'=>true,'open_first'=>true]),
 $w('t1','hexa/tabs',['items'=>[['label'=>'First','content'=>'Panel one'],['label'=>'Second','content'=>'Panel two'],['label'=>'Third','content'=>'Panel three']]]),
 $w('p1','hexa/pricing',['name'=>'Pro','price'=>'$49','period'=>'per year','features'=>"One\nTwo",'featured'=>true,'badge'=>'Popular','btn_text'=>'Buy','btn_url'=>'https://example.com/buy']),
 $w('r1','hexa/testimonial',['quote'=>'Fantastic builder','name'=>'Ann','role'=>'CEO','rating'=>'5']),
 $w('i1','hexa/icon-box',['icon'=>'bolt','title'=>'Fast','text'=>'Very fast']),
 $w('g1','hexa/posts-grid',['category'=>(string)$cat,'count'=>'6','columns'=>'3'])]]]];
$id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'S6 Essentials','post_content'=>'x']);
$r=Storage::save($id,$tree); if(is_wp_error($r)){ echo 'ERR '.$r->get_error_message(); exit(1);} echo $id;
