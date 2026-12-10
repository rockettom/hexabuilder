<?php
// New widgets and container background in a real WordPress: php tests/widgets170_test.php <path-to-wp-load.php>
require $argv[1] ?? (getenv('HEXA_WP_LOAD') ?: 'wp-load.php');
wp_set_current_user( 1 );
use HexaBuilder\Widgets\Registry;
use HexaBuilder\Builder\Storage;
$f = 0;
$ok = function ( $name, $cond ) use ( &$f ) { if ( ! $cond ) { $f++; echo "FAIL: $name\n"; } };

add_shortcode( 'hxbtest', fn( $a ) => '<b class="sc">' . esc_html( $a['x'] ?? 'ok' ) . '</b>' );
$sc = Registry::get( 'hxb/shortcode' );
$h  = $sc->render( $sc->sanitize( array( 'code' => 'Hi <script>x</script> [hxbtest x="1"] & [unknown]' ) ), 'c' );
$ok( 'shortcode runs registered code', str_contains( $h, '<b class="sc">1</b>' ) );
$ok( 'shortcode: text escaped, no script', ! str_contains( $h, '<script' ) && str_contains( $h, '&amp; [unknown]' ) );
$ok( 'shortcode: none found -> nothing on page, note in editor', '' === $sc->render( array( 'code' => '[nope]' ), 'c' ) && str_contains( $sc->render( array( 'code' => '[nope]' ), 'hxb-preview' ), 'hxb-shortcode__note' ) );
$ok( 'shortcode widget is dynamic', $sc->is_dynamic() );

$so = Registry::get( 'hxb/social' );
$ok( 'social: email', 'mailto:jan@example.com' === $so::href( 'email', 'jan@example.com' ) && '' === $so::href( 'email', 'not-an-email' ) );
$ok( 'social: phone', 'tel:+48600100200' === $so::href( 'phone', '+48 600 100 200' ) );
$ok( 'social: whatsapp number', 'https://wa.me/48600100200' === $so::href( 'whatsapp', '+48 600 100 200' ) );
$ok( 'social: bare domain gets https', 'https://facebook.com/x' === $so::href( 'facebook', 'facebook.com/x' ) );
$ok( 'social: javascript refused', '' === $so::href( 'facebook', 'javascript:alert(1)' ) || str_starts_with( $so::href( 'facebook', 'javascript:alert(1)' ), 'https://' ) );
$sh = $so->render( $so->sanitize( array( 'items' => array( array( 'network' => 'facebook', 'link' => 'facebook.com/x' ), array( 'network' => 'instagram', 'link' => '' ), array( 'network' => 'bogus', 'link' => 'x' ) ) ) ), 'c' );
$ok( 'social: empty link skipped on page (unknown service falls back to the default), labelled links', 2 === substr_count( $sh, '<li>' ) && str_contains( $sh, 'aria-label="Facebook"' ) && str_contains( $sh, 'rel="noopener noreferrer"' ) );

$vi = Registry::get( 'hxb/video' );
$vh = $vi->render( $vi->sanitize( array( 'source' => 'youtube', 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'title' => 'Demo "x"' ) ), 'c' );
$ok( 'video: facade link, no iframe, no youtube image', str_contains( $vh, 'data-hxb-embed="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&#038;rel=0"' ) && ! str_contains( $vh, '<iframe' ) && ! str_contains( $vh, 'ytimg' ) && ! str_contains( $vh, 'img.youtube' ) );
$ok( 'video: bad link -> nothing on page, sample in editor', '' === $vi->render( array( 'source' => 'youtube', 'url' => 'https://x.com/1' ), 'c' ) && str_contains( $vi->render( array( 'source' => 'youtube', 'url' => '' ), 'hxb-preview' ), 'hxb-video--empty' ) );

$imgs = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 3, 'fields' => 'ids' ) );
$ga = Registry::get( 'hxb/gallery' );
$gh = $ga->render( $ga->sanitize( array( 'images' => implode( ',', $imgs ) . ',999999', 'columns' => '9' ) ), 'c' );
$ok( 'gallery: only real images, lightbox data, safe columns', count( $imgs ) === substr_count( $gh, 'hxb-gallery__item' ) && str_contains( $gh, 'data-hxb-lightbox' ) && str_contains( $gh, '--hxb-gc:3' ) );

$up = wp_get_upload_dir()['baseurl'];
$w  = array();
$p  = \HexaBuilder\Builder\Css_Compiler::sanitize_props( array( 'bg_image' => $up . '/2026/12/a.jpg' ), $w, 't' );
$ok( 'bg image from this site uploads accepted', isset( $p['bg_image'] ) );
$p = \HexaBuilder\Builder\Css_Compiler::sanitize_props( array( 'bg_image' => 'https://other-site.com/wp-content/uploads/a.jpg' ), $w, 't' );
$ok( 'bg image from another site refused', ! isset( $p['bg_image'] ) );

echo $f ? "FAILED $f\n" : "ok: widgets 1.7.0\n";
