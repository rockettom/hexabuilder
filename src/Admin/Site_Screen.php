<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Core\Settings;
use HexaBuilder\Core\Site_Data;

/**
 * "Logo and colours" and "Texts and contact": one place for what several plugins and modules need.
 * A plugin that has its own screen for a part (HexaThemes: the settings of the skin) says so with the
 * filter "hexa_site_url" and prints the fields it does not have itself with rows().
 */
final class Site_Screen {

	public const BRAND   = 'hexa-brand';
	public const CONTACT = 'hexa-contact';

	public static function init(): void {
		add_action( 'admin_post_hexa_save_site', array( self::class, 'handle_save' ) );
	}

	/**
	 * Where a part of the site's look is set.
	 *
	 * @param string $part brand, fonts, header, footer or contact.
	 * @return string '' = nowhere on this site.
	 */
	public static function url( string $part ): string {
		$block = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
		$urls  = array(
			'brand'   => 'admin.php?page=' . self::BRAND,
			'contact' => 'admin.php?page=' . self::CONTACT,
			'fonts'   => $block ? 'site-editor.php?p=%2Fstyles' : '',
			'header'  => $block ? 'site-editor.php?p=%2Fpattern&postType=wp_template_part&categoryId=header' : '',
			'footer'  => $block ? 'site-editor.php?p=%2Fpattern&postType=wp_template_part&categoryId=footer' : '',
		);
		$url   = '' !== ( $urls[ $part ] ?? '' ) ? admin_url( $urls[ $part ] ) : '';
		/**
		 * Address of the screen with a part of the site's look.
		 *
		 * @param string $url  Address; '' = there is none.
		 * @param string $part brand, fonts, header, footer or contact.
		 */
		return (string) apply_filters( 'hexa_site_url', $url, $part );
	}

	public static function handle_save(): void {
		if ( ! current_user_can( Menu::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'hexabuilder' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'hexa_save_site' );
		$page = isset( $_POST['hexa_page'] ) && self::CONTACT === $_POST['hexa_page'] ? self::CONTACT : self::BRAND;
		self::save_posted();
		wp_safe_redirect( add_query_arg( array( 'page' => $page, 'hexa_saved' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/** Save the fields printed by rows(). The nonce and the rights are checked by whoever handles the form. */
	public static function save_posted(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked by the caller.
		$input = isset( $_POST['hexa_site'] ) && is_array( $_POST['hexa_site'] ) ? wp_unslash( $_POST['hexa_site'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned field by field in Site_Data::save().
		if ( $input ) {
			Site_Data::save( $input );
		}
		$parts = isset( $_POST['hexa_everywhere'] ) && is_array( $_POST['hexa_everywhere'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['hexa_everywhere'] ) ) : array();
		// phpcs:enable
		foreach ( array_intersect( array( 'brand', 'contact' ), $parts ) as $part ) {
			/**
			 * The data of the site should be used everywhere: extensions drop their own values.
			 *
			 * @param string $part brand (logo, colours) or contact.
			 */
			do_action( 'hexa_site_everywhere', $part );
		}
	}

	/**
	 * Rows of a settings table with the shared fields.
	 *
	 * @param string   $part brand or contact.
	 * @param string[] $skip Fields the caller has itself.
	 */
	public static function rows( string $part, array $skip = array() ): void {
		$values = Site_Data::stored();
		if ( 'brand' === $part ) {
			if ( ! in_array( 'logo', $skip, true ) ) {
				self::logo( $values['logo'] );
			}
			if ( ! in_array( 'colors', $skip, true ) ) {
				self::colors();
			}
		} else {
			foreach ( array_diff_key( Site_Data::fields(), array_flip( $skip ) ) as $key => $field ) {
				self::row( $key, $field, $values[ $key ] );
			}
		}
		if ( has_action( 'hexa_site_everywhere' ) ) {
			?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Modules', 'hexabuilder' ); ?></th>
				<td>
					<label><input type="checkbox" name="hexa_everywhere[]" value="<?php echo esc_attr( $part ); ?>">
					<?php echo esc_html( 'brand' === $part ? __( 'Use this logo and these colours in every module, also where a module has its own', 'hexabuilder' ) : __( 'Use these details in every module, also where a module has its own', 'hexabuilder' ) ); ?></label>
					<p class="description"><?php esc_html_e( 'Done once, when you save. A module can get its own values again in its settings.', 'hexabuilder' ); ?></p>
				</td>
			</tr>
			<?php
		}
	}

	/** @param array{type:string,label:string,help:string} $field Field. */
	private static function row( string $key, array $field, string $value ): void {
		$id   = 'hexa-site-' . $key;
		$name = 'hexa_site[' . $key . ']';
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
		if ( 'page' === $field['type'] ) {
			$html = (string) wp_dropdown_pages(
				array(
					'name'              => $name, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text.
					'id'                => $id, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed text.
					'selected'          => absint( $value ),
					'show_option_none'  => esc_html__( '- none -', 'hexabuilder' ),
					'option_none_value' => '',
					'echo'              => 0,
				)
			);
			echo '' !== $html ? $html : esc_html__( 'There are no published pages yet.', 'hexabuilder' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress's own select.
		} elseif ( 'textarea' === $field['type'] ) {
			echo '<textarea class="large-text" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
		} else {
			echo '<input class="regular-text" type="' . esc_attr( $field['type'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . ( 'notify' === $key ? ' placeholder="' . esc_attr( (string) get_option( 'admin_email' ) ) . '"' : '' ) . '>';
		}
		echo '' !== $field['help'] ? '<p class="description">' . esc_html( $field['help'] ) . '</p>' : '';
		echo '</td></tr>';
	}

	private static function logo( string $value ): void {
		$src = (string) wp_get_attachment_image_url( absint( $value ), 'medium' );
		?>
		<tr>
			<th scope="row"><label for="hexa-site-logo"><?php esc_html_e( 'Logo', 'hexabuilder' ); ?></label></th>
			<td>
				<div class="hxb-adm__image" data-title="<?php esc_attr_e( 'Logo', 'hexabuilder' ); ?>">
					<input type="hidden" name="hexa_site[logo]" value="<?php echo esc_attr( $value ); ?>">
					<img alt="" src="<?php echo esc_url( $src ); ?>"<?php echo '' === $src ? ' hidden' : ''; ?>>
					<button type="button" class="button" id="hexa-site-logo" data-choose><?php esc_html_e( 'Choose a picture', 'hexabuilder' ); ?></button>
					<button type="button" class="button-link button-link-delete" data-remove<?php echo '' === $src ? ' hidden' : ''; ?>><?php esc_html_e( 'Remove', 'hexabuilder' ); ?></button>
				</div>
				<p class="description"><?php esc_html_e( 'The logo of the whole site: header, login screen, documents.', 'hexabuilder' ); ?></p>
			</td>
		</tr>
		<?php
	}

	private static function colors(): void {
		$labels = Settings::token_labels();
		?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Colours', 'hexabuilder' ); ?></th>
			<td>
				<div class="hxb-adm__tokens">
					<?php foreach ( (array) Settings::stored()['tokens'] as $token => $value ) : ?>
						<?php
						if ( ! str_starts_with( (string) $token, 'color-' ) ) {
							continue;
						}
						$id = 'hxb-token-' . $token;
						?>
						<div class="hxb-adm__token">
							<label for="<?php echo esc_attr( $id ); ?>" title="token:<?php echo esc_attr( (string) $token ); ?>"><?php echo esc_html( $labels[ $token ] ?? $token ); ?></label>
							<span>
								<input type="color" value="<?php echo esc_attr( sanitize_hex_color( (string) $value ) ?: '#000000' ); ?>" aria-label="<?php echo esc_attr( $labels[ $token ] ?? $token ); ?>">
								<input type="text" id="<?php echo esc_attr( $id ); ?>" name="hexa_site[tokens][<?php echo esc_attr( (string) $token ); ?>]" value="<?php echo esc_attr( (string) $value ); ?>">
							</span>
						</div>
					<?php endforeach; ?>
				</div>
				<p class="description"><?php esc_html_e( 'Used by every page built with HexaBuilder and by modules without colours of their own. The same colours can be changed in the editor, on the Style tab.', 'hexabuilder' ); ?></p>
			</td>
		</tr>
		<?php
	}

	public static function render(): void {
		if ( ! current_user_can( Menu::CAP ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		$part  = isset( $_GET['page'] ) && self::CONTACT === $_GET['page'] ? 'contact' : 'brand';
		$saved = isset( $_GET['hexa_saved'] );
		// phpcs:enable
		$other = self::url( $part );
		$own   = admin_url( 'admin.php?page=' . ( 'contact' === $part ? self::CONTACT : self::BRAND ) );
		?>
		<div class="wrap hxb-adm">
			<h1><?php echo esc_html( 'contact' === $part ? __( 'Texts and contact', 'hexabuilder' ) : __( 'Logo and colours', 'hexabuilder' ) ); ?></h1>
			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'hexabuilder' ); ?></p></div>
				<?php settings_errors( 'hexa_settings' ); ?>
			<?php endif; ?>
			<?php if ( $other !== $own && '' !== $other ) : ?>
				<p><?php esc_html_e( 'On this site these things are set together with the skin.', 'hexabuilder' ); ?> <a class="button button-primary" href="<?php echo esc_url( $other ); ?>"><?php esc_html_e( 'Open', 'hexabuilder' ); ?></a></p>
			</div>
				<?php
				return;
			endif;
			?>
			<p><?php echo esc_html( 'contact' === $part ? __( 'Entered once here, used by forms, documents, messages and modules.', 'hexabuilder' ) : __( 'Set once here, used by the pages, the login screen, documents and modules.', 'hexabuilder' ) ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hexa_save_site">
				<input type="hidden" name="hexa_page" value="<?php echo esc_attr( 'contact' === $part ? self::CONTACT : self::BRAND ); ?>">
				<?php wp_nonce_field( 'hexa_save_site' ); ?>
				<table class="form-table" role="presentation"><?php self::rows( $part ); ?></table>
				<?php submit_button( __( 'Save', 'hexabuilder' ) ); ?>
			</form>
		</div>
		<?php
	}
}
