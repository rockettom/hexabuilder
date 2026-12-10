<?php
/**
 * Creates a published page with "old" content (no builder layout) and prints its ID.
 * Used by e2e-stage3.mjs (run from the tests folder). WP path: HEXA_WP_LOAD or the first argument.
 */
define( 'WP_ADMIN', true );
require $argv[1] ?? ( getenv( 'HEXA_WP_LOAD' ) ?: 'wp-load.php' );
wp_set_current_user( 1 );
echo wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Stage 3',
		'post_content' => "<h2>Old heading</h2>\n<p>Old content that must be backed up</p>",
	)
);
