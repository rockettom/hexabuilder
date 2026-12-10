<?php
// 2.0.0 / 1.6.0: table of contents, breadcrumbs (Free) + dynamic fields, templates, global elements (PRO).
// Run: php tests/p4_test.php /path/to/wp-load.php
require $argv[1] ?? (getenv('HEXA_WP_LOAD') ?: 'wp-load.php');
require_once ABSPATH . 'wp-admin/includes/taxonomy.php';
use HexaBuilder\Widgets\Free\Toc;
use HexaBuilder\Widgets\Free\Breadcrumbs;
$fail = 0;
$ok   = function ( $name, $cond ) use ( &$fail ) {
	if ( ! $cond ) {
		$fail++;
		echo "FAIL: $name\n";
	}
};
wp_set_current_user( 1 );
$html = '<!--hxb:toc:23:ol--><h2 class="hxb-w hxb-heading">Intro &amp; more</h2><h3>Typed <em>sub</em></h3><h2 class="hxb-w hxb-heading" id="own">Own id</h2><h2 class="hxb-w hxb-heading">Intro &amp; more</h2><h3 class="hxb-posts__title">Post title</h3><h4>Deep</h4>';
$out  = Toc::process( $html );
$ok( 'toc: ids added and de-duplicated, own id kept', str_contains( $out, 'id="intro-more"' ) && str_contains( $out, 'id="intro-more-2"' ) && str_contains( $out, 'href="#own"' ) && 1 === substr_count( $out, 'id="own"' ) );
$ok( 'toc: list of content headings only, levels respected', str_contains( $out, '<ol class="hxb-toc__list"><li class="hxb-toc__l2"><a href="#intro-more">Intro &amp; more</a>' ) && str_contains( $out, 'class="hxb-toc__l3"><a href="#typed-sub">Typed sub</a>' ) && ! str_contains( $out, 'Post title</a>' ) && ! str_contains( $out, '>Deep</a>' ) );
$ok( 'toc: no headings -> marker removed', '<p>x</p>' === Toc::process( '<!--hxb:toc:2:ul--><p>x</p>' ) );
$parent = wp_create_category( 'P4 parent' );
$child  = wp_create_category( 'P4 child', $parent );
$pid    = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Crumb post', 'post_category' => array( $child ) ) );
$names  = array_column( Breadcrumbs::trail( $pid, 'Start' ), 0 );
$ok( 'breadcrumbs: home, parent and child category, post', array( 'Start', 'P4 parent', 'P4 child', 'Crumb post' ) === array_slice( $names, -4 ) || array( 'Start', 'P4 parent', 'P4 child', 'Crumb post' ) === $names );
$page_a = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Crumb parent' ) );
$page_b = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Crumb child', 'post_parent' => $page_a ) );
$ok( 'breadcrumbs: page ancestors', array( 'Home', 'Crumb parent', 'Crumb child' ) === array_column( Breadcrumbs::trail( $page_b, 'Home' ), 0 ) );
$ok( 'builder post types filterable', in_array( 'page', \HexaBuilder\Core\Settings::builder_post_types(), true ) );

if ( class_exists( 'HexaBuilder\\Pro\\Dynamic' ) ) {
	$D = 'HexaBuilder\\Pro\\Dynamic';
	$s = $D::sanitize( array(), array( 'type' => 'widget', 'widget' => 'hxb/heading', 'dyn' => array( 'f1' => 'text', 's1' => 'image', 'f2' => 'text', 's2' => 'meta', 'k2' => '_secret' ) ), array( 'type' => 'widget', 'widget' => 'hxb/heading' ) );
	$ok( 'dyn: source must fit the field type, private meta name refused', ! isset( $s['dyn'] ) );
	$s = $D::sanitize( array(), array( 'type' => 'widget', 'widget' => 'hxb/image', 'dyn' => array( 'f1' => 'image', 's1' => 'image', 'f2' => 'url', 's2' => 'link' ) ), array( 'type' => 'widget', 'widget' => 'hxb/image' ) );
	$ok( 'dyn: image and link accepted', array( 'f1' => 'image', 's1' => 'image' ) === array_intersect_key( $s['dyn'] ?? array(), array( 'f1' => 1, 's1' => 1 ) ) );
	update_post_meta( $pid, 'price', '<b>$9</b>' );
	update_post_meta( $pid, '_hidden', 'SECRET' );
	$post = get_post( $pid );
	$ok( 'dyn: values', 'Crumb post' === $D::value( 'title', 'text', $post ) && '$9' === $D::value( 'meta', 'text', $post, 'price' ) && '' === $D::value( 'meta', 'text', $post, '_hidden' ) && get_permalink( $pid ) === $D::value( 'link', 'url', $post ) );
	wp_update_post( array( 'ID' => $pid, 'post_status' => 'private' ) );
	wp_set_current_user( 0 );
	$ok( 'dyn: private post gives nothing to visitors', '' === $D::value( 'title', 'text', get_post( $pid ) ) );
	wp_set_current_user( 1 );
	wp_update_post( array( 'ID' => $pid, 'post_status' => 'publish' ) );
	$ph = $D::placeholder( '<h2>x</h2>', array( 'id' => 'n_9', 'type' => 'widget', 'dyn' => array( 'f1' => 'text' ) ), false );
	$ok( 'dyn: saved as placeholder, rendered on view', '<!--hxb:dyn id="n_9"-->' === $ph && '<h2>x</h2>' === $D::placeholder( '<h2>x</h2>', array( 'id' => 'n_9', 'type' => 'widget', 'dyn' => array( 'f1' => 'text' ) ), true ) );

	$T  = 'HexaBuilder\\Pro\\Templates';
	$t1 = wp_insert_post( array( 'post_type' => 'hexa_template', 'post_status' => 'publish', 'post_title' => 'All posts' ) );
	$t2 = wp_insert_post( array( 'post_type' => 'hexa_template', 'post_status' => 'publish', 'post_title' => 'Child cat' ) );
	foreach ( array( $t1 => 0, $t2 => $child ) as $t => $term ) {
		update_post_meta( $t, '_hexa_tpl_type', 'post' );
		update_post_meta( $t, '_hexa_tpl_term', $term );
		\HexaBuilder\Builder\Storage::save( $t, array( 'version' => 2, 'root' => array( array( 'id' => 'c', 'type' => 'container', 'children' => array( array( 'id' => 'pc', 'type' => 'widget', 'widget' => 'hexa/post-content', 'data' => array() ) ) ) ) ), 'default' );
	}
	$other = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Other', 'post_category' => array( $parent ) ) );
	$ok( 'templates: category template wins, otherwise the general one', $t2 === $T::for_post( get_post( $pid ) ) && $t1 === $T::for_post( get_post( $other ) ) );
	$ok( 'templates: editor previews a real post', in_array( $T::preview_context( $t2 ), array( $pid ), true ) );
	$ok( 'templates: builder can edit templates and global elements', in_array( 'hexa_template', \HexaBuilder\Core\Settings::builder_post_types(), true ) && in_array( 'hexa_section', \HexaBuilder\Core\Settings::builder_post_types(), true ) );
	wp_delete_post( $t1, true );
	wp_delete_post( $t2, true );

	$G   = 'HexaBuilder\\Pro\\Globals';
	$gid = wp_insert_post( array( 'post_type' => 'hexa_section', 'post_status' => 'publish', 'post_title' => 'G' ) );
	update_post_meta( $gid, '_hexa_global', 1 );
	$gtree = fn( $t ) => array( 'version' => 2, 'root' => array( array( 'id' => 'g', 'type' => 'container', 'props' => array( 'padding' => '9px' ), 'children' => array( array( 'id' => 'gh', 'type' => 'widget', 'widget' => 'hxb/heading', 'data' => array( 'text' => $t ) ) ) ) ) );
	\HexaBuilder\Builder\Storage::save( $gid, $gtree( 'One' ), 'default' );
	$page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Uses global' ) );
	\HexaBuilder\Builder\Storage::save( $page, array( 'version' => 2, 'root' => array( array( 'id' => 'p', 'type' => 'container', 'children' => array( array( 'id' => 'gw', 'type' => 'widget', 'widget' => 'hexa/global', 'data' => array( 'ref' => (string) $gid ) ) ) ) ) ), 'default' );
	$st1 = \HexaBuilder\Builder\Css_Writer::post_stamp( $page );
	\HexaBuilder\Builder\Storage::save( $gid, $gtree( 'Two' ), 'default' );
	$ok( 'globals: page stylesheet stamp changes when the element changes', $st1 !== \HexaBuilder\Builder\Css_Writer::post_stamp( $page ) );
	$ok( 'globals: renders the current version, css included', str_contains( $G::render( $gid, false ), '>Two<' ) && str_contains( implode( '', apply_filters( 'hexa_page_css', array(), $page ) ), '.hxb-g{' ) );
	$ok( 'globals: only global sections can be referenced', '' === ( new \HexaBuilder\Widgets\Pro\Global_Element() )->sanitize( array( 'ref' => (string) $page ) )['ref'] );
	$ok( 'globals: used widgets include the content', in_array( 'hxb/heading', \HexaBuilder\Builder\Storage::used_widgets( $page ), true ) );
	wp_delete_post( $gid, true );
	wp_delete_post( $page, true );
	wp_delete_post( $other, true );
}
wp_delete_post( $pid, true );
wp_delete_post( $page_b, true );
wp_delete_post( $page_a, true );
echo $fail ? "FAILED: $fail\n" : "ok: p4\n";
exit( $fail ? 1 : 0 );
