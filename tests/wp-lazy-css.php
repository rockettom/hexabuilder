<?php
define('WP_ADMIN', true);
require getenv( 'WP_LOAD' ); // path to wp-load.php
use HexaBuilder\Builder\{Storage,Css_Writer,Content_Importer};
wp_set_current_user(1);
$mk=fn($t)=>['version'=>2,'root'=>[['id'=>'c1','type'=>'container','props'=>['display'=>'flex','padding'=>'10px'],'responsive'=>['mobile'=>['padding'=>'4px']],'children'=>[['id'=>'h1','type'=>'widget','widget'=>'hxb/heading','data'=>['text'=>$t,'tag'=>'h2']]]]]];
$id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Lazy','post_content'=>'x']); Storage::save($id,$mk('Lazy test'),'default');
$f=Css_Writer::post_file($id); echo "file after save: ".(is_file($f)?'yes':'no')."\n";
// 1. simulate Duplicate Post: new post with copied meta, no css file
$dup=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Lazy copy','post_content'=>get_post($id)->post_content]);
foreach (get_post_meta($id) as $k=>$v) { if(str_starts_with($k,'_hexa_')) update_post_meta($dup,$k,maybe_unserialize($v[0])); }
echo "dup file before view: ".(is_file(Css_Writer::post_file($dup))?'yes':'no')."\n";
$h=wp_remote_retrieve_body(wp_remote_get(get_permalink($dup).'&x=1',['timeout'=>20]));
echo "dup file after view: ".(is_file(Css_Writer::post_file($dup))?'yes':'no')." link in page: ".(int)str_contains($h,"post-$dup.css")."\n";
// 2. token change touches only global.css
$g=Css_Writer::dir().'/global.css'; $pm=filemtime($f); sleep(1);
$st=get_option('hexa_settings'); $st['tokens']['color-primary']='#123456'; update_option('hexa_settings',$st); clearstatcache();
echo "token change: global has new value=".(int)str_contains(file_get_contents($g),'#123456')." post css untouched=".(int)(filemtime($f)===$pm)."\n";
// 3. breakpoint change -> lazy rebuild on view
$st=get_option('hexa_settings'); $st['breakpoints']['mobile']=700; update_option('hexa_settings',$st); clearstatcache();
echo "after breakpoint change post css untouched (lazy)=".(int)(filemtime($f)===$pm)." stamp stale=".(int)(get_post_meta($id,'_hexa_css_stamp',true)!==Css_Writer::stamp())."\n";
wp_remote_get(get_permalink($id).'&x=2',['timeout'=>20]); clearstatcache();
wp_cache_flush(); clearstatcache();
echo "after view: css has 700px=".(int)str_contains(file_get_contents($f),'700px')." stamp fresh=".(int)(get_post_meta($id,'_hexa_css_stamp',true)===Css_Writer::stamp())."\n";
$st['breakpoints']['mobile']=768; update_option('hexa_settings',$st);
// 4. core/image import
$aid=(int)explode("\n",trim(file_get_contents('/home/claude/wptest/media_id.txt')))[1];
$r=Content_Importer::import('<!-- wp:image {"id":'.$aid.',"sizeSlug":"medium","align":"center"} --><figure class="wp-block-image aligncenter size-medium"><a href="https://example.com/x"><img src="x.png" alt="Opis" class="wp-image-'.$aid.'"/></a></figure><!-- /wp:image -->');
echo "image import: ".json_encode($r['tree']['root'][0]['children'][0]['data'])."\n";
