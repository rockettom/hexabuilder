<?php
/**
 * HexaBuilder - Canvas template.
 * Full-width page: no theme header/footer, only the builder content.
 *
 * @package HexaBuilder
 */

defined( 'ABSPATH' ) || exit;

// The content is rendered BEFORE wp_head(), like WordPress's own template-canvas.php, so that scripts,
// script modules and styles registered while rendering (e.g. by blocks or shortcodes in the page) are
// printed in the head / import map.
ob_start();
while ( have_posts() ) {
	the_post();
	$hexabuilder_has_main = false !== stripos( (string) get_post_field( 'post_content' ), '<main' );
	if ( ! $hexabuilder_has_main ) {
		echo '<main class="hxb-canvas__main">';
	}
	the_content();
	if ( ! $hexabuilder_has_main ) {
		echo '</main>';
	}
}
$hexabuilder_content = (string) ob_get_clean();
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
		<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'hxb-canvas' ); ?>>
<?php
wp_body_open();
echo $hexabuilder_content; // phpcs:ignore WordPress.Security.EscapeOutput -- post content.
wp_footer();
?>
</body>
</html>
