<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Builder\Css_Compiler;
use HexaBuilder\Builder\Renderer;
use HexaBuilder\Builder\Tree;
use HexaBuilder\Core\Settings;
use HexaBuilder\Widgets\Registry;
use HexaBuilder\Widgets\Widget_Help;

/**
 * The page behind "?": what a widget or a module is for, its settings and a live example. The script of the menu
 * shows the first part in a drawer. Other plugins may print their own pages with show().
 */
final class Help_Page {

	public static function init(): void {
		add_action( 'admin_post_hexa_widget_example', array( self::class, 'example' ) );
	}

	/** The round "?" next to a name. @param string $url Page with the description. */
	public static function button( string $url, string $name ): string {
		/* translators: %s: name of a widget or a module */
		return '<a class="hexa-q" data-hexa-help data-close="' . esc_attr__( 'Close', 'hexabuilder' ) . '" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( 'What is this for: %s', 'hexabuilder' ), $name ) ) . '">?</a>';
	}

	public static function tier( bool $pro ): string {
		return $pro ? '<span class="hexa-tier hexa-tier--pro">PRO</span>' : '<span class="hexa-tier">Free</span>';
	}

	/** Address of the live example of a widget. */
	public static function example_url( string $id ): string {
		return wp_nonce_url( add_query_arg( array( 'action' => 'hexa_widget_example', 'widget' => rawurlencode( $id ) ), admin_url( 'admin-post.php' ) ), 'hexa_widget_example' );
	}

	/**
	 * @param array{title:string,icon:string,pro:bool,text:string,options:string[],note:string,similar:string,similar_label?:string,back:string,back_label:string,url:string,links:array<string,string>,examples:array<string,string>} $d
	 *        icon: inline SVG (bundled); note: shown when there are no options; url: this page; links: address => label;
	 *        examples: widget ID => name.
	 */
	public static function show( array $d ): void {
		?>
		<div class="wrap hxb-adm">
			<p><a href="<?php echo esc_url( $d['back'] ); ?>">&larr; <?php echo esc_html( $d['back_label'] ); ?></a></p>
			<h1 class="screen-reader-text"><?php echo esc_html( $d['title'] ); ?></h1>
			<div class="hexa-help__head"><?php echo $d['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bundled SVG. ?><h2><?php echo esc_html( $d['title'] ); ?></h2><?php echo self::tier( $d['pro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></div>
			<div class="hexa-doc">
				<div class="hexa-doc__text">
					<h3><?php esc_html_e( 'What it is for', 'hexabuilder' ); ?></h3>
					<p><?php echo esc_html( $d['text'] ); ?></p>
					<h3><?php esc_html_e( 'What can be set', 'hexabuilder' ); ?></h3>
					<?php if ( $d['options'] ) : ?>
						<ul>
							<?php foreach ( $d['options'] as $option ) : ?>
								<li><?php echo esc_html( $option ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p><?php echo esc_html( $d['note'] ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $d['similar'] ) : ?>
						<div class="hexa-doc__similar"><strong><?php echo esc_html( ( $d['similar_label'] ?? '' ) ?: __( 'Similar', 'hexabuilder' ) ); ?></strong><p><?php echo esc_html( $d['similar'] ); ?></p></div>
					<?php endif; ?>
					<?php if ( $d['links'] ) : ?>
						<p style="display:flex;flex-wrap:wrap;gap:8px;margin-top:16px">
							<?php foreach ( $d['links'] as $url => $label ) : ?>
								<a class="button" href="<?php echo esc_url( (string) $url ); ?>"><?php echo esc_html( $label ); ?></a>
							<?php endforeach; ?>
						</p>
					<?php endif; ?>
					<?php if ( $d['examples'] ) : ?>
						<p class="hexa-doc__more" style="margin-top:16px"><a class="button button-primary" href="<?php echo esc_url( $d['url'] ); ?>"><?php esc_html_e( 'See examples', 'hexabuilder' ); ?></a></p>
					<?php endif; ?>
				</div>
				<?php if ( $d['examples'] ) : ?>
					<div class="hexa-doc__page">
						<?php foreach ( $d['examples'] as $id => $name ) : ?>
							<?php /* translators: %s: name of a widget */ $label = sprintf( __( 'Example: %s', 'hexabuilder' ), $name ); ?>
							<h3><?php echo esc_html( $label ); ?></h3>
							<iframe loading="lazy" title="<?php echo esc_attr( $label ); ?>" src="<?php echo esc_url( self::example_url( (string) $id ) ); ?>"></iframe>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'This is how it looks right after you add it, in the colours of this site. Elements that need your photos or data are empty until you choose them.', 'hexabuilder' ); ?></p>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/** A bare page with one widget as it is right after adding. */
	public static function example(): void {
		check_admin_referer( 'hexa_widget_example' );
		$widget = Registry::get( Settings::clean_widget_id( rawurldecode( sanitize_text_field( wp_unslash( $_GET['widget'] ?? '' ) ) ) ) );
		if ( ! $widget || ! current_user_can( Menu::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexabuilder' ), '', array( 'response' => 403 ) );
		}
		switch_to_locale( get_locale() ); // The example shows what the visitors get, so it is in the language of the site.
		$warnings = array();
		$tree     = Tree::sanitize(
			array(
				'version' => 2,
				'root'    => array(
					array(
						'id'       => 'demo',
						'type'     => 'container',
						'props'    => array(),
						'children' => array( array( 'id' => 'demow', 'type' => 'widget', 'widget' => $widget->id(), 'data' => $widget->sanitize( array() ), 'props' => array() ) ),
					),
				),
			),
			$warnings
		);
		$assets = $widget->assets();
		$css    = array( HEXA_URL . 'assets/frontend/core.css?ver=' . HEXA_VERSION );
		if ( ! empty( $assets['css'] ) && str_ends_with( (string) $assets['css'], '.css' ) ) {
			$css[] = $widget->asset_url( (string) $assets['css'] ) . '?ver=' . $widget->asset_version();
		}
		$js      = ! empty( $assets['js'] ) && str_ends_with( (string) $assets['js'], '.js' ) ? $widget->asset_url( (string) $assets['js'] ) . '?ver=' . $widget->asset_version() : '';
		$all     = Settings::all();
		$inline  = Css_Compiler::global_css( $all ) . Css_Compiler::compile( $tree, (array) $all['breakpoints'] );
		$content = Renderer::preview_slots( Renderer::render( $tree, true ) );
		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
		header( 'X-Frame-Options: SAMEORIGIN' );
		// phpcs:disable WordPress.WP.EnqueuedResources -- a bare document without wp_head().
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
	<title><?php echo esc_html( $widget->title() ); ?></title>
	<?php foreach ( $css as $href ) : ?>
		<link rel="stylesheet" href="<?php echo esc_url( $href ); ?>">
	<?php endforeach; ?>
	<style>body{margin:0;padding:24px;font:16px/1.6 system-ui,sans-serif}<?php echo str_ireplace( '</style', '', $inline ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- compiled from sanitized settings. ?></style>
</head>
<body>
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered by the widget from its own default values. ?>
		<?php if ( '' !== $js ) : ?>
	<script src="<?php echo esc_url( $js ); ?>"></script>
		<?php endif; ?>
</body>
</html>
		<?php
		// phpcs:enable
		exit;
	}

	/** Page of a widget. Returns false when there is no such widget. */
	public static function widget( string $id ): bool {
		$widget = Registry::get( $id );
		$title  = $widget ? $widget->title() : ( Widgets_Screen::pro_widgets()[ $id ] ?? '' );
		if ( '' === $title ) {
			return false;
		}
		self::show(
			array(
				'title'      => $title,
				'icon'       => \HexaBuilder\Widgets\Widget_Icons::svg( $widget ? \HexaBuilder\Widgets\Widget_Icons::of( $widget ) : \HexaBuilder\Widgets\Widget_Icons::by_id( $id ), 28 ),
				'pro'        => $widget ? \HexaBuilder\Widgets\Widget_Groups::is_pro( $widget ) : true,
				'text'       => $widget ? Widget_Help::text( $widget ) : Widget_Help::by_id( $id ),
				'options'    => $widget ? Widget_Help::options( $widget ) : array(),
				'note'       => $widget ? __( 'It has no settings.', 'hexabuilder' ) : __( 'This widget is part of HexaBuilder PRO.', 'hexabuilder' ),
				'similar'    => Widget_Help::similar_to( $id ),
				'back'       => admin_url( 'admin.php?page=hexa-widgets' ),
				'back_label' => __( 'All widgets', 'hexabuilder' ),
				'url'        => Widgets_Screen::help_url( $id ),
				'links'      => array(),
				'examples'   => $widget ? array( $id => $title ) : array(),
			)
		);
		return true;
	}
}
