<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * HexaApp > Licences: every HexaApp plugin of this site with its version and licence.
 */
final class Licences_Screen {

	public const PAGE = 'hexa-licences';

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	public static function render(): void {
		if ( ! current_user_can( Menu::CAP ) ) {
			return;
		}
		$labels = Start_Screen::licence_labels();
		?>
		<div class="wrap hxb-adm hxb-start">
			<h1><?php esc_html_e( 'Licences', 'hexabuilder' ); ?></h1>
			<p><?php esc_html_e( 'HexaApp plugins on this site. Pages that already use PRO features keep working without a licence.', 'hexabuilder' ); ?></p>
			<ul class="hxb-start__products">
				<?php foreach ( Start_Screen::products() as $p ) : ?>
					<li>
						<div>
							<strong><?php echo esc_html( $p['name'] ); ?></strong> <small><?php echo esc_html( $p['version'] ); ?></small>
							<p><?php echo esc_html( $p['note'] ); ?></p>
						</div>
						<span class="hxb-start__licence" data-state="<?php echo esc_attr( $p['licence'] ); ?>"><?php echo esc_html( $labels[ $p['licence'] ] ?? $p['licence'] ); ?></span>
						<?php if ( '' !== $p['url'] && '' !== $p['licence'] ) : ?>
							<?php $action = 'none' === $p['licence'] ? __( 'Activate', 'hexabuilder' ) : __( 'Manage licence', 'hexabuilder' ); ?>
							<a class="button" href="<?php echo esc_url( $p['url'] ); ?>" aria-label="<?php echo esc_attr( $action . ': ' . $p['name'] ); ?>"><?php echo esc_html( $action ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}
