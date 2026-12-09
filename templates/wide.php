<?php
/**
 * HexaBuilder - Wide template.
 * Full-width content between the theme's own header and footer (no sidebar, no content wrapper).
 *
 * @package HexaBuilder
 */

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Core\Theme_Bridge;

if ( Theme_Bridge::is_block_theme() ) {
	// Render the theme's header, the content and the footer BEFORE wp_head(), like WordPress's own
	// template-canvas.php: blocks register their scripts, script modules (e.g. the navigation's
	// @wordpress/interactivity) and styles while rendering, and wp_head() must print the import map
	// and styles for all of them. Rendering after wp_head() left the mobile menu without its modules.
	$hexabuilder_header = do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' );
	ob_start();
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	$hexabuilder_content = (string) ob_get_clean();
	$hexabuilder_footer  = do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' );
	?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<?php if ( false === has_action( 'wp_head', '_block_template_viewport_meta_tag' ) ) : // Block themes print it in wp_head() (priority 0, so compare with false). ?>
		<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php echo $hexabuilder_header; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks. ?>
	<main class="hxb-wide-main">
		<?php echo $hexabuilder_content; // phpcs:ignore WordPress.Security.EscapeOutput -- post content. ?>
	</main>
	<?php echo $hexabuilder_footer; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered blocks. ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
	<?php
	return;
}

get_header();
?>
<main class="hxb-wide-main" id="hxb-main">
	<?php
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	?>
</main>
<?php
get_footer();
