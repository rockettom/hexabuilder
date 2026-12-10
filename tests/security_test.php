<?php
// Security regression test (run inside a WP install): php tests/security_test.php <path-to-wp-load.php>
require $argv[1] ?? (getenv('HEXA_WP_LOAD') ?: 'wp-load.php'); wp_set_current_user(1);
$id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'SEC','post_content'=>'x']);
$evil=['css_class'=>'ok a;}body{display:none} x"onmouseover=alert(1)','html_id'=>'x"><script>alert(1)</script>','bg_color'=>'red;}body{background:url(javascript:alert(1))','radius'=>'1px;}*{','font_size'=>'expression(alert(1))'];
$tree=['root'=>[['id'=>'c1','type'=>'container','props'=>$evil,'responsive'=>['mobile'=>$evil],'children'=>[
 ['id'=>'t1','type'=>'widget','widget'=>'hxb/text','props'=>$evil,'data'=>['content'=>'<p>ok</p><script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">l</a><p style="background:url(javascript:alert(1))">s</p>']],
 ['id'=>'q1','type'=>'widget','widget'=>'hxb/quote','data'=>['text'=>'<b>q</b><iframe src=//evil></iframe><svg onload=alert(1)>']],
 ['id'=>'b"1','type'=>'widget','widget'=>'hxb/heading','data'=>['text'=>'<script>h</script>']],
]]]];
$r=new WP_REST_Request('POST',"/hexa/v1/layout/$id"); $r->set_header('content-type','application/json'); $r->set_body(json_encode(['tree'=>$tree]));
$res=rest_do_request($r); echo "status ",$res->get_status(),"\n"; $d=$res->get_data();
echo "warnings: ",count($d['warnings']),"\n";
echo "stored props: ",json_encode($d['tree']['root'][0]['props']),"\n";
$html=get_post_field('post_content',$id); echo $html,"\n---\n";
$css=file_get_contents(WP_CONTENT_DIR.'/uploads/hxb/css/post-'.$id.'.css'); echo "CSS: [",$css,"]\n";
foreach(['<script','onerror','onmouseover','javascript:','<iframe','onload','body{','expression('] as $bad) echo str_pad($bad,14), (stripos($html.$css,$bad)!==false?'FOUND':'absent'),"\n";
// contributor can't save others' page
wp_set_current_user(wp_insert_user(['user_login'=>'contrib'.rand(),'user_pass'=>'x','role'=>'contributor']));
$res2=rest_do_request($r); echo "contributor on admin page: ",$res2->get_status(),"\n";
