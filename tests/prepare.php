<?php
/**
 * Puts a THROW-AWAY WordPress site into the known state the integration and e2e tests expect.
 *   php tests/prepare.php [/path/to/wp-load.php]      (or set HEXA_WP_LOAD)
 * It resets the plugin settings, makes sure the media library has images and writes the fixture
 * files the e2e tests read (e2e_id.txt, imp_id.txt, media_id.txt). Run it before every e2e run: the
 * tests change the pages they use. NEVER run it on a real site.
 */
define( 'WP_ADMIN', true );
require $argv[1] ?? ( getenv( 'HEXA_WP_LOAD' ) ?: 'wp-load.php' );
wp_set_current_user( 1 );
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

delete_option( 'hexa_settings' );
delete_option( 'hexa_test_lic' );

// At least three images in the media library (small generated PNGs, no downloads).
$have = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 3, 'fields' => 'ids' ) );
for ( $i = count( $have ); $i < 3; $i++ ) {
	$im = imagecreatetruecolor( 640, 480 );
	imagefill( $im, 0, 0, imagecolorallocate( $im, 40 * ( $i + 1 ), 90, 160 ) );
	$tmp = wp_tempnam( 'hexa-test.png' );
	imagepng( $im, $tmp );
	$id = media_handle_sideload( array( 'name' => 'hexa-test-' . ( $i + 1 ) . '.png', 'tmp_name' => $tmp ), 0 );
	if ( ! is_wp_error( $id ) ) {
		$have[] = $id;
	}
}
if ( ! $have ) {
	fwrite( STDERR, "prepare: no images in the media library\n" );
	exit( 1 );
}

$page = function ( string $title, string $content ): int {
	return (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content ) );
};

// e2e.mjs: a page that already has content.
file_put_contents( __DIR__ . '/e2e_id.txt', (string) $page( 'E2E', "<p>Existing content</p>" ) );
// e2e-import.mjs: old-style content the "import" banner turns into widgets.
file_put_contents( __DIR__ . '/imp_id.txt', (string) $page( 'Import', "<p>Cześć!</p>\n<p>Witamy w firmie Firma XYZ.</p>\n<p>Dobrej zabawy z nową stroną.</p>" ) );
// e2e-media.mjs: a page with Image, Spacer and Divider widgets (line 1: page, line 2: attachment).
$media = $page( 'Media', '' );
\HexaBuilder\Builder\Storage::save(
	$media,
	array(
		'version' => 2,
		'root'    => array(
			array(
				'id'       => 'c1',
				'type'     => 'container',
				'props'    => array( 'display' => 'flex' ),
				'children' => array(
					array( 'id' => 'i1', 'type' => 'widget', 'widget' => 'hxb/image', 'data' => array( 'image' => (string) $have[0], 'alt' => 'Test' ) ),
					array( 'id' => 's1', 'type' => 'widget', 'widget' => 'hxb/spacer', 'data' => array() ),
					array( 'id' => 'd1', 'type' => 'widget', 'widget' => 'hxb/divider', 'data' => array() ),
				),
			),
		),
	),
	'default'
);
file_put_contents( __DIR__ . '/media_id.txt', $media . "\n" . $have[0] . "\n" );
echo "prepare: ok\n";
