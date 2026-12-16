<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Core\Settings;
use HexaBuilder\Widgets\Registry;

/**
 * Widgets screen: enable or disable widgets in the editor and preview the PRO packs.
 *
 * Disabling a widget only hides it from the editor's Add panel. Existing instances keep
 * rendering and stay editable, so no content is ever lost by toggling a widget.
 */
final class Widgets_Screen {

	public static function init(): void {
		add_action( 'admin_post_hexa_save_widgets', array( self::class, 'handle_save' ) );
	}

	/**
	 * PRO widget packs that exist (shown for information; no purchase links, no external requests).
	 * Planned packs are never listed here: a pack appears only once its widgets exist.
	 *
	 * @return array<string,array{title:string,desc:string,widgets:string[]}>
	 */
	public static function pro_packs(): array {
		return array(
			'essentials'  => array(
				'title'   => __( 'Essentials', 'hexabuilder' ),
				'desc'    => __( 'Everyday content blocks.', 'hexabuilder' ),
				'widgets' => array( __( 'Pricing plan', 'hexabuilder' ), __( 'Price switch', 'hexabuilder' ), __( 'Posts grid', 'hexabuilder' ), __( 'Comparison table', 'hexabuilder' ), __( 'Team member', 'hexabuilder' ), __( 'Logo strip', 'hexabuilder' ), __( 'Timeline', 'hexabuilder' ), __( 'Steps', 'hexabuilder' ), __( 'Table', 'hexabuilder' ), __( 'Countdown', 'hexabuilder' ), __( 'Before / after', 'hexabuilder' ), __( 'Image hotspots', 'hexabuilder' ), __( 'Content switcher', 'hexabuilder' ), __( 'Show more text', 'hexabuilder' ), __( 'Search box', 'hexabuilder' ) ),
			),
		);
	}

	public static function handle_save(): void {
		if ( ! current_user_can( Menu::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexabuilder' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexa_save_widgets' );

		$known   = array_keys( Registry::all() );
		$enabled = isset( $_POST['hexa_enabled'] ) ? array_map( array( Settings::class, 'clean_widget_id' ), (array) wp_unslash( $_POST['hexa_enabled'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$stored  = (array) ( Settings::stored()['disabled_widgets'] ?? array() );

		// Widgets of inactive add-ons are not on the form: keep their stored state.
		$disabled = array_values( array_diff( $stored, $known ) );
		foreach ( $known as $id ) {
			if ( ! in_array( $id, $enabled, true ) ) {
				$disabled[] = $id;
			}
		}

		$all                     = get_option( Settings::OPTION, array() );
		$all                     = is_array( $all ) ? $all : array();
		$all['disabled_widgets'] = $disabled;
		update_option( Settings::OPTION, Settings::sanitize( array_replace( Settings::stored(), $all ) ) );
		Settings::reset_cache();

		wp_safe_redirect( add_query_arg( array( 'page' => 'hexa-widgets', 'hexa_saved' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** Heading of a widget pack on this screen. */
	public static function pack_label( string $pack ): string {
		$label = 'free' === $pack ? __( 'Free widgets', 'hexabuilder' ) : ( 'essentials' === $pack ? 'Essentials' : ucfirst( str_replace( array( '-', '_' ), ' ', $pack ) ) );
		/**
		 * Filter the heading of a widget pack (add-ons name their packs here).
		 *
		 * @param string $label Heading.
		 * @param string $pack  Pack slug.
		 */
		return (string) apply_filters( 'hexa_pack_label', $label, $pack );
	}

	public static function render(): void {
		if ( ! current_user_can( Menu::CAP ) ) {
			return;
		}
		$disabled = (array) ( Settings::stored()['disabled_widgets'] ?? array() );
		$groups   = array();
		foreach ( Registry::all() as $widget ) {
			$groups[ $widget->pack() ][] = $widget;
		}
		$saved = isset( $_GET['hexa_saved'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'HexaBuilder Widgets', 'hexabuilder' ); ?></h1>
			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Widgets saved.', 'hexabuilder' ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Turn off widgets you do not want in the editor. Disabled widgets are only hidden from the Add panel; existing content that uses them keeps working.', 'hexabuilder' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hexa_save_widgets">
				<?php wp_nonce_field( 'hexa_save_widgets' ); ?>
				<?php foreach ( $groups as $pack => $widgets ) : ?>
					<h2><?php echo esc_html( self::pack_label( (string) $pack ) ); ?></h2>
					<table class="widefat striped" style="max-width:640px">
						<tbody>
						<?php foreach ( $widgets as $widget ) : ?>
							<tr>
								<td>
									<label>
										<input type="checkbox" name="hexa_enabled[]" value="<?php echo esc_attr( $widget->id() ); ?>" <?php checked( ! in_array( $widget->id(), $disabled, true ) ); ?>>
										<?php echo esc_html( $widget->title() ); ?>
									</label>
								</td>
								<td><code><?php echo esc_html( $widget->id() ); ?></code></td>
								<td><?php echo $widget->is_dynamic() ? esc_html__( 'Dynamic', 'hexabuilder' ) : esc_html__( 'Static', 'hexabuilder' ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endforeach; ?>
				<?php submit_button( __( 'Save widgets', 'hexabuilder' ) ); ?>
			</form>

			<h2><?php esc_html_e( 'HexaBuilder PRO widgets', 'hexabuilder' ); ?></h2>
			<p><?php esc_html_e( 'These widgets are part of HexaBuilder PRO and are not included in this free version.', 'hexabuilder' ); ?>
				<?php if ( \HexaBuilder\Admin\Upgrade::visible() ) : ?>
					<a href="<?php echo esc_url( \HexaBuilder\Admin\Upgrade::url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Learn more about HexaBuilder PRO', 'hexabuilder' ); ?></a>
				<?php endif; ?></p>
			<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;max-width:960px">
				<?php foreach ( self::pro_packs() as $pack ) : ?>
					<div class="card" style="opacity:.75;margin:0;padding:12px 16px">
						<h3 style="margin-top:0"><span class="dashicons dashicons-lock" aria-hidden="true"></span> <?php echo esc_html( $pack['title'] ); ?></h3>
						<p><?php echo esc_html( $pack['desc'] ); ?></p>
						<ul style="list-style:disc;margin-left:18px">
							<?php foreach ( $pack['widgets'] as $name ) : ?>
								<li><?php echo esc_html( $name ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
