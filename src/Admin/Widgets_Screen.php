<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Core\Settings;
use HexaBuilder\Widgets\Registry;
use HexaBuilder\Widgets\Widget_Groups;
use HexaBuilder\Widgets\Widget_Icons;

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
	 * Widgets of HexaBuilder PRO (shown for information; no external requests).
	 * Planned widgets are never listed here: a widget appears only once it exists.
	 *
	 * @return array<string,string> Widget ID => name.
	 */
	public static function pro_widgets(): array {
		return array(
			'hexa/pricing'      => __( 'Pricing plan', 'hexabuilder' ),
			'hexa/price-switch' => __( 'Price switch', 'hexabuilder' ),
			'hexa/posts-grid'   => __( 'Posts grid', 'hexabuilder' ),
			'hexa/compare'      => __( 'Comparison table', 'hexabuilder' ),
			'hexa/team'         => __( 'Team member', 'hexabuilder' ),
			'hexa/logos'        => __( 'Logo strip', 'hexabuilder' ),
			'hexa/timeline'     => __( 'Timeline', 'hexabuilder' ),
			'hexa/steps'        => __( 'Steps', 'hexabuilder' ),
			'hexa/table'        => __( 'Table', 'hexabuilder' ),
			'hexa/countdown'    => __( 'Countdown', 'hexabuilder' ),
			'hexa/before-after' => __( 'Before / after', 'hexabuilder' ),
			'hexa/hotspots'     => __( 'Image hotspots', 'hexabuilder' ),
			'hexa/switcher'     => __( 'Content switcher', 'hexabuilder' ),
			'hexa/show-more'    => __( 'Show more text', 'hexabuilder' ),
			'hexa/search'       => __( 'Search box', 'hexabuilder' ),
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

		$tab = isset( $_POST['hexa_tab'] ) ? sanitize_key( (string) wp_unslash( $_POST['hexa_tab'] ) ) : '';
		wp_safe_redirect( add_query_arg( array( 'page' => 'hexa-widgets', 'hexa_saved' => 1 ), admin_url( 'admin.php' ) ) . ( '' !== $tab ? '#' . $tab : '' ) );
		exit;
	}

	/** Page with the description of a widget. */
	public static function help_url( string $id ): string {
		return add_query_arg( array( 'page' => 'hexa-widgets', 'help' => rawurlencode( $id ) ), admin_url( 'admin.php' ) );
	}

	/** One group of widgets with its switches. @param \HexaBuilder\Widgets\Widget_Base[] $widgets Widgets. */
	private static function render_group( string $source, string $label, array $widgets, bool $pro ): void {
		$disabled = (array) ( Settings::stored()['disabled_widgets'] ?? array() );
		?>
		<section class="hxb-adm__group" data-source="<?php echo esc_attr( $source ); ?>" data-tier="<?php echo $pro ? 'pro' : 'free'; ?>">
			<h2 class="hxb-adm__h">
				<?php echo Help_Page::tier( $pro ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?> <?php echo esc_html( $label ); ?> <small><?php echo count( $widgets ); ?></small>
				<button type="button" class="button-link hxb-adm__toggle" data-on="<?php esc_attr_e( 'Turn the group on', 'hexabuilder' ); ?>" data-off="<?php esc_attr_e( 'Turn the group off', 'hexabuilder' ); ?>" hidden></button>
			</h2>
			<div class="hxb-adm__grid">
				<?php foreach ( $widgets as $widget ) : ?>
					<?php $on = ! in_array( $widget->id(), $disabled, true ); ?>
					<div class="hxb-adm__card<?php echo $on ? '' : ' is-off'; ?>" data-search="<?php echo esc_attr( $widget->title() . ' ' . $widget->id() . ' ' . $label ); ?>">
						<?php echo Widget_Icons::svg( Widget_Icons::of( $widget ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bundled SVG; shapes from add-ons pass wp_kses() in Widget_Icons::of(). ?>
						<label class="hxb-adm__name" for="<?php echo esc_attr( 'w-' . $widget->id() ); ?>"><?php echo esc_html( $widget->title() ); ?></label>
						<?php echo Help_Page::button( self::help_url( $widget->id() ), $widget->title() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
						<input type="checkbox" class="hxb-adm__switch" id="<?php echo esc_attr( 'w-' . $widget->id() ); ?>" name="hexa_enabled[]" value="<?php echo esc_attr( $widget->id() ); ?>" <?php checked( $on ); ?>>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}

	/** @return array<string,array<string,\HexaBuilder\Widgets\Widget_Base[]>> Plugin => tier and group ("free basic") => widgets, in display order. */
	private static function sorted(): array {
		$out = array();
		foreach ( array_keys( Widget_Groups::sources() ) as $source ) {
			$out[ $source ] = array();
			foreach ( array( 'free', 'pro' ) as $tier ) {
				foreach ( array_keys( Widget_Groups::labels() ) as $group ) {
					$out[ $source ][ $tier . ' ' . $group ] = array();
				}
			}
		}
		foreach ( Registry::all() as $widget ) {
			$out[ Widget_Groups::source( $widget ) ][ ( Widget_Groups::is_pro( $widget ) ? 'pro ' : 'free ' ) . Widget_Groups::of( $widget ) ][] = $widget;
		}
		return array_filter( array_map( 'array_filter', $out ) );
	}

	public static function render(): void {
		if ( ! current_user_can( Menu::CAP ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which description to show.
		$help = isset( $_GET['help'] ) ? Settings::clean_widget_id( rawurldecode( sanitize_text_field( wp_unslash( $_GET['help'] ) ) ) ) : '';
		if ( '' !== $help && Help_Page::widget( $help ) ) {
			return;
		}
		$sorted  = self::sorted();
		$sources = Widget_Groups::sources();
		$groups  = Widget_Groups::labels();
		$missing = array_diff_key( self::pro_widgets(), Registry::all() );
		$saved   = isset( $_GET['hexa_saved'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap hxb-adm">
			<h1><?php esc_html_e( 'Widgets', 'hexabuilder' ); ?></h1>
			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Widgets saved.', 'hexabuilder' ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'A widget that is switched off only disappears from the "Add" panel. Pages that use it keep working.', 'hexabuilder' ); ?></p>

			<div class="hxb-adm__bar" hidden>
				<?php if ( count( $sorted ) > 1 ) : ?>
					<div class="hxb-adm__tabs" role="group" aria-label="<?php esc_attr_e( 'Plugin', 'hexabuilder' ); ?>">
						<?php foreach ( $sorted as $source => $list ) : ?>
							<button type="button" data-source="<?php echo esc_attr( $source ); ?>" aria-pressed="false"><?php echo esc_html( $sources[ $source ] ); ?> <small><?php echo (int) array_sum( array_map( 'count', $list ) ); ?></small></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<div class="hxb-adm__tabs hxb-adm__tiers" role="group" aria-label="<?php esc_attr_e( 'Version', 'hexabuilder' ); ?>">
					<button type="button" data-tier="" aria-pressed="true"><?php esc_html_e( 'All', 'hexabuilder' ); ?></button>
					<button type="button" data-tier="free" aria-pressed="false">Free</button>
					<button type="button" data-tier="pro" aria-pressed="false">PRO</button>
				</div>
				<input type="search" placeholder="<?php esc_attr_e( 'Search widgets', 'hexabuilder' ); ?>" aria-label="<?php esc_attr_e( 'Search widgets', 'hexabuilder' ); ?>">
			</div>

			<form method="post" class="hxb-adm__widgets" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hexa_save_widgets">
				<input type="hidden" name="hexa_tab" value="">
				<?php wp_nonce_field( 'hexa_save_widgets' ); ?>
				<?php
				foreach ( $sorted as $source => $list ) {
					foreach ( $list as $group => $widgets ) {
						list( $tier, $name ) = explode( ' ', $group );
						self::render_group( $source, $groups[ $name ], $widgets, 'pro' === $tier );
					}
				}
				?>
				<p class="hxb-adm__none" role="status" hidden><?php esc_html_e( 'No widgets found.', 'hexabuilder' ); ?></p>
				<div class="hxb-adm__save"><?php submit_button( __( 'Save widgets', 'hexabuilder' ) ); ?></div>
			</form>

			<?php if ( $missing ) : ?>
				<h2><?php esc_html_e( 'HexaBuilder PRO widgets', 'hexabuilder' ); ?></h2>
				<p><?php esc_html_e( 'These widgets are part of HexaBuilder PRO and are not included in this free version.', 'hexabuilder' ); ?>
					<?php if ( Upgrade::visible() ) : ?>
						<a href="<?php echo esc_url( Upgrade::url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Learn more about HexaBuilder PRO', 'hexabuilder' ); ?></a>
					<?php endif; ?></p>
				<ul class="hxb-adm__grid hxb-adm__group">
					<?php foreach ( $missing as $id => $name ) : ?>
						<li class="hxb-adm__card is-off">
							<?php echo Widget_Icons::svg( Widget_Icons::by_id( $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bundled SVG. ?>
							<span class="hxb-adm__name"><?php echo esc_html( $name ); ?></span>
							<?php echo Help_Page::button( self::help_url( $id ), $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there. ?>
							<span class="hxb-adm__pro">PRO</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}
}
