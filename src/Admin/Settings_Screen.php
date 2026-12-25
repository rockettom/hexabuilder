<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Builder\Css_Compiler;
use HexaBuilder\Builder\Css_Writer;
use HexaBuilder\Builder\Storage;
use HexaBuilder\Core\Settings;
use HexaBuilder\Core\Theme_Bridge;

/**
 * Settings screen (Settings API) plus the "Rebuild CSS" action.
 */
final class Settings_Screen {

	public static function init(): void {
		add_action( 'admin_init', array( self::class, 'register_setting' ) );
		add_action( 'admin_post_hexa_rebuild_css', array( self::class, 'handle_rebuild' ) );
	}

	public static function register_setting(): void {
		register_setting(
			'hexa_settings_group',
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::defaults(),
			)
		);
	}

	/**
	 * Option changed. Tokens and the container width are CSS variables in global.css, so only that
	 * file is rewritten. Post CSS depends on the breakpoints only: when those change, every post is
	 * marked outdated and recompiled lazily when it is viewed (no long request on big sites).
	 *
	 * @param mixed $old Old value.
	 * @param mixed $new New value.
	 */
	public static function on_update( $old = null, $new = null ): void {
		Settings::reset_cache();
		Css_Writer::write_global( Css_Compiler::global_css( Settings::all() ) );
		$old_bp = is_array( $old ) ? ( $old['breakpoints'] ?? null ) : null;
		$new_bp = is_array( $new ) ? ( $new['breakpoints'] ?? null ) : null;
		if ( $old_bp !== $new_bp ) {
			Css_Writer::invalidate_all();
		}
	}

	public static function handle_rebuild(): void {
		if ( ! current_user_can( Menu::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexabuilder' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexa_rebuild_css' );
		$count = Storage::rebuild_css();
		wp_safe_redirect( add_query_arg( array( 'page' => 'hexa-settings', 'hexa_rebuilt' => $count ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render(): void {
		if ( ! current_user_can( Menu::CAP ) ) {
			return;
		}
		$s    = Settings::stored();
		$theme = Theme_Bridge::info();
		$pal   = Theme_Bridge::palette();
		$tw    = Theme_Bridge::content_width();
		$name = Settings::OPTION;

		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'] );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$rebuilt = isset( $_GET['hexa_rebuilt'] ) ? absint( $_GET['hexa_rebuilt'] ) : null;
		?>
		<div class="wrap hxb-adm">
			<h1><?php esc_html_e( 'Settings', 'hexabuilder' ); ?></h1>
			<?php
			// Not under Settings in the menu, so WordPress does not show these messages by itself.
			// options.php stores "Settings saved." or our correction messages; show them all.
			if ( isset( $_GET['settings-updated'] ) && ! get_settings_errors() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
				add_settings_error( 'hexa_settings', 'hexa_settings_saved', __( 'Settings saved.', 'hexabuilder' ), 'success' );
			}
			settings_errors();
			?>

			<?php if ( null !== $rebuilt ) : ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of posts */
							_n( 'CSS rebuilt for %d post.', 'CSS rebuilt for %d posts.', $rebuilt, 'hexabuilder' ),
							$rebuilt
						)
					);
					?>
				</p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'hexa_settings_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable the builder for', 'hexabuilder' ); ?></th>
						<td>
							<?php foreach ( $types as $type ) : ?>
								<label style="display:block">
									<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[post_types][]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, (array) $s['post_types'], true ) ); ?>>
									<?php echo esc_html( $type->labels->name ); ?>
								</label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Theme integration', 'hexabuilder' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[theme_integration]" value="1" <?php checked( ! empty( $s['theme_integration'] ) ); ?>>
								<?php esc_html_e( 'Use the active theme: its fonts, colour palette, content width and button style', 'hexabuilder' ); ?>
							</label>
							<p class="description">
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: theme name, 2: "block" or "classic", 3: content width or dash. */
										__( 'Active theme: %1$s (%2$s). Detected content width: %3$s.', 'hexabuilder' ),
										$theme['name'],
										'block' === $theme['type'] ? __( 'block theme', 'hexabuilder' ) : __( 'classic theme', 'hexabuilder' ),
										'' !== $tw ? $tw : '-'
									)
								);
								?>
							</p>
							<?php if ( $pal ) : ?>
								<p>
									<?php foreach ( $pal as $item ) : ?>
										<span title="<?php echo esc_attr( $item['name'] . ' ' . $item['color'] ); ?>" style="display:inline-block;width:22px;height:22px;border-radius:50%;border:1px solid #c3c4c7;margin-right:4px;background:<?php echo esc_attr( $item['color'] ); ?>"></span>
									<?php endforeach; ?>
								</p>
							<?php else : ?>
								<p class="description"><?php esc_html_e( 'This theme does not declare a colour palette, so only fonts, width and buttons are inherited.', 'hexabuilder' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="hxb-cw"><?php esc_html_e( 'Container width', 'hexabuilder' ); ?></label></th>
						<td>
							<?php $own_width = 'theme' !== (string) $s['container_width']; ?>
							<select id="hxb-cw" data-own="hxb-cw-own" name="<?php echo esc_attr( $name ); ?>[container_width]">
								<option value="theme" <?php selected( ! $own_width ); ?>><?php echo esc_html( '' !== $tw ? sprintf( /* translators: %s: width, e.g. 1140px */ __( 'Same as the theme (%s)', 'hexabuilder' ), $tw ) : __( 'Same as the theme', 'hexabuilder' ) ); ?></option>
								<option value="own" <?php selected( $own_width ); ?>><?php esc_html_e( 'Own width', 'hexabuilder' ); ?></option>
							</select>
							<input id="hxb-cw-own" type="text" style="width:120px" name="<?php echo esc_attr( $name ); ?>[container_width_own]" value="<?php echo esc_attr( $own_width ? (string) $s['container_width'] : '1140px' ); ?>" aria-label="<?php esc_attr_e( 'Own width', 'hexabuilder' ); ?>">
							<p class="description"><?php esc_html_e( 'Own width: a length such as 1140px or 72rem.', 'hexabuilder' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Breakpoints (max-width, px)', 'hexabuilder' ); ?></th>
						<td>
							<label><?php esc_html_e( 'Tablet', 'hexabuilder' ); ?>
								<input type="number" class="small-text" min="320" max="2560" name="<?php echo esc_attr( $name ); ?>[breakpoints][tablet]" value="<?php echo esc_attr( (string) $s['breakpoints']['tablet'] ); ?>"></label>
							&nbsp;
							<label><?php esc_html_e( 'Mobile', 'hexabuilder' ); ?>
								<input type="number" class="small-text" min="320" max="2560" name="<?php echo esc_attr( $name ); ?>[breakpoints][mobile]" value="<?php echo esc_attr( (string) $s['breakpoints']['mobile'] ); ?>"></label>
						</td>
					</tr>
					<?php
					$labels = Settings::token_labels();
					$rows   = array(
						__( 'Colours', 'hexabuilder' ) => array( 'color-', __( 'Used by every page built with HexaBuilder. The same colours can be changed in the editor, on the Style tab.', 'hexabuilder' ) ),
						__( 'Spacing', 'hexabuilder' ) => array( 'gap-', __( 'Lengths such as 16px or 1rem.', 'hexabuilder' ) ),
					);
					foreach ( $rows as $title => list( $prefix, $note ) ) :
						?>
						<tr>
							<th scope="row"><?php echo esc_html( $title ); ?></th>
							<td>
								<div class="hxb-adm__tokens">
									<?php foreach ( (array) $s['tokens'] as $token => $value ) : ?>
										<?php
										if ( ! str_starts_with( (string) $token, $prefix ) ) {
											continue;
										}
										$id = 'hxb-token-' . $token;
										?>
										<div class="hxb-adm__token">
											<label for="<?php echo esc_attr( $id ); ?>" title="token:<?php echo esc_attr( (string) $token ); ?>"><?php echo esc_html( $labels[ $token ] ?? $token ); ?></label>
											<span>
												<?php if ( 'color-' === $prefix ) : ?>
													<input type="color" value="<?php echo esc_attr( sanitize_hex_color( (string) $value ) ?: '#000000' ); ?>" aria-label="<?php echo esc_attr( $labels[ $token ] ?? $token ); ?>">
												<?php endif; ?>
												<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>[tokens][<?php echo esc_attr( (string) $token ); ?>]" value="<?php echo esc_attr( (string) $value ); ?>">
											</span>
										</div>
									<?php endforeach; ?>
								</div>
								<p class="description"><?php echo esc_html( $note ); ?></p>
							</td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Uninstall', 'hexabuilder' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[delete_data]" value="1" <?php checked( ! empty( $s['delete_data'] ) ); ?>>
								<?php esc_html_e( 'Delete all plugin data when the plugin is uninstalled', 'hexabuilder' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Removes settings, layout data and generated CSS files. Page content already saved in your posts is never deleted.', 'hexabuilder' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Maintenance', 'hexabuilder' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hexa_rebuild_css">
				<?php wp_nonce_field( 'hexa_rebuild_css' ); ?>
				<?php submit_button( __( 'Rebuild CSS', 'hexabuilder' ), 'secondary', 'submit', false ); ?>
				<p class="description"><?php esc_html_e( 'Regenerates the stylesheet of every builder page and the design tokens file.', 'hexabuilder' ); ?></p>
			</form>
		</div>
		<?php
	}
}
