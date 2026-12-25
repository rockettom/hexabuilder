<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Builder\Gutenberg_Bridge;
use HexaBuilder\Builder\Storage;

/**
 * HexaBuilder > Start: three steps to a ready page and the state of every HexaApp plugin on this site.
 *
 * HexaThemes and HexaAddOns add themselves with the filters "hexa_start_steps" and "hexa_products".
 * One notice replaces the separate "activate your licence" notices of the PRO plugins.
 */
final class Start_Screen {

	public const PAGE = 'hexa-start';

	public static function init(): void {
		add_action( 'admin_notices', array( self::class, 'licence_notice' ) );
	}

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * HexaApp plugins of this site.
	 *
	 * @return array<string,array{name:string,version:string,licence:string,url:string,note:string}> Licence: '' (free
	 *         version, none needed), active, grace, expired or none; url: where the licence is managed.
	 */
	public static function products(): array {
		$pro  = '' !== self::own_licence_url();
		$list = array(
			'hexabuilder' => array(
				'name'    => 'HexaBuilder' . ( $pro ? ' PRO' : '' ),
				'version' => HEXA_VERSION,
				'licence' => $pro ? self::own_licence() : '',
				'url'     => self::own_licence_url(),
				'note'    => __( 'The page builder.', 'hexabuilder' ),
			),
		);
		/**
		 * HexaApp plugins shown on the Start screen.
		 *
		 * @param array<string,array<string,string>> $list Slug => name, version, licence, url, note.
		 */
		$all = apply_filters( 'hexa_products', $list );
		$out = array();
		foreach ( is_array( $all ) ? $all : $list as $slug => $p ) {
			if ( is_array( $p ) && ! empty( $p['name'] ) ) {
				$out[ (string) $slug ] = array_map( 'strval', array_merge( array( 'version' => '', 'licence' => '', 'url' => '', 'note' => '' ), array_filter( $p, 'is_scalar' ) ) );
			}
		}
		return $out;
	}

	private static function own_licence_url(): string {
		return function_exists( 'hexa_fs_license_page' ) ? admin_url( 'admin.php?page=hexa-license' ) : '';
	}

	private static function own_licence(): string {
		$state = \HexaBuilder\Licensing\Feature_Gate::state();
		return 'free' === $state ? 'none' : $state;
	}

	/** @return array<string,string> */
	private static function licence_labels(): array {
		return array(
			''        => __( 'Free version', 'hexabuilder' ),
			'active'  => __( 'Licence active', 'hexabuilder' ),
			'grace'   => __( 'Licence expired, renew it soon', 'hexabuilder' ),
			'expired' => __( 'Licence expired', 'hexabuilder' ),
			'none'    => __( 'Licence not activated', 'hexabuilder' ),
		);
	}

	/** Newest page made with the builder: a published one when $published is true. 0 = none. */
	private static function page( bool $published ): int {
		$ids = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => $published ? 'publish' : array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'meta_key'       => Storage::META_ENABLED, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one row, this screen only.
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'orderby'        => 'modified',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		return (int) ( $ids[0] ?? 0 );
	}

	/**
	 * @return array<int,array{title:string,text:string,done:bool,button:string,url:string}>
	 */
	public static function steps(): array {
		$page  = self::page( false );
		$live  = self::page( true );
		$steps = array(
			array(
				'title'  => __( 'Create a page', 'hexabuilder' ),
				'text'   => __( 'Add a page, give it a title and choose "Edit with HexaBuilder".', 'hexabuilder' ),
				'done'   => $page > 0,
				'button' => __( 'Add a page', 'hexabuilder' ),
				'url'    => admin_url( 'post-new.php?post_type=page' ),
			),
			array(
				'title'  => __( 'Set your colours', 'hexabuilder' ),
				'text'   => __( 'The colours and spacing set here are used by every page you build.', 'hexabuilder' ),
				'done'   => array() !== (array) get_option( \HexaBuilder\Core\Settings::OPTION, array() ),
				'button' => __( 'Open settings', 'hexabuilder' ),
				'url'    => admin_url( 'admin.php?page=hexa-settings' ),
			),
			array(
				'title'  => __( 'Publish', 'hexabuilder' ),
				'text'   => __( 'Check the page on a computer and a phone, then publish it.', 'hexabuilder' ),
				'done'   => $live > 0,
				'button' => $live ? __( 'View the page', 'hexabuilder' ) : __( 'Open the page', 'hexabuilder' ),
				'url'    => $live ? (string) get_permalink( $live ) : ( $page ? Gutenberg_Bridge::editor_url( $page ) : '' ),
			),
		);
		/**
		 * Steps of the Start screen.
		 *
		 * @param array<int,array<string,mixed>> $steps Title, text, done, button, url ('' = not possible yet).
		 */
		$all = apply_filters( 'hexa_start_steps', $steps );
		$all = is_array( $all ) ? $all : $steps;
		return array_map( static fn( $s ): array => array_merge( array( 'title' => '', 'text' => '', 'done' => false, 'button' => '', 'url' => '' ), (array) $s ), array_values( $all ) );
	}

	public static function render(): void {
		if ( ! current_user_can( Menu::CAP ) ) {
			return;
		}
		$labels = self::licence_labels();
		$next   = false;
		?>
		<div class="wrap hxb-adm hxb-start">
			<h1><?php esc_html_e( 'Start', 'hexabuilder' ); ?></h1>
			<p><?php esc_html_e( 'Three steps to a ready page. You can come back here at any time.', 'hexabuilder' ); ?></p>
			<ol class="hxb-start__steps">
				<?php foreach ( self::steps() as $i => $step ) : ?>
					<?php
					$primary = ! $step['done'] && ! $next && '' !== $step['url'];
					$next    = $next || $primary;
					?>
					<li class="hxb-start__step<?php echo $step['done'] ? ' is-done' : ''; ?>">
						<span class="hxb-start__no" aria-hidden="true"><?php echo $step['done'] ? '&#10003;' : (int) $i + 1; ?></span>
						<div>
							<h2><?php echo esc_html( (string) $step['title'] ); ?><?php if ( $step['done'] ) : ?> <small><?php esc_html_e( 'done', 'hexabuilder' ); ?></small><?php endif; ?></h2>
							<p><?php echo esc_html( (string) $step['text'] ); ?></p>
						</div>
						<?php if ( '' !== $step['url'] ) : ?>
							<a class="button<?php echo $primary ? ' button-primary' : ''; ?>" href="<?php echo esc_url( (string) $step['url'] ); ?>"><?php echo esc_html( (string) $step['button'] ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>

			<h2 class="hxb-adm__h"><?php esc_html_e( 'Your plugins', 'hexabuilder' ); ?></h2>
			<ul class="hxb-start__products">
				<?php foreach ( self::products() as $p ) : ?>
					<li>
						<div>
							<strong><?php echo esc_html( $p['name'] ); ?></strong> <small><?php echo esc_html( $p['version'] ); ?></small>
							<p><?php echo esc_html( $p['note'] ); ?></p>
						</div>
						<span class="hxb-start__licence" data-state="<?php echo esc_attr( $p['licence'] ); ?>"><?php echo esc_html( $labels[ $p['licence'] ] ?? $p['licence'] ); ?></span>
						<?php if ( '' !== $p['url'] && '' !== $p['licence'] ) : ?>
							<a class="button" href="<?php echo esc_url( $p['url'] ); ?>" aria-label="<?php echo esc_attr( ( 'none' === $p['licence'] ? __( 'Activate', 'hexabuilder' ) : __( 'Manage licence', 'hexabuilder' ) ) . ': ' . $p['name'] ); ?>"><?php echo esc_html( 'none' === $p['licence'] ? __( 'Activate', 'hexabuilder' ) : __( 'Manage licence', 'hexabuilder' ) ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/** One message for all PRO plugins without a licence, on the dashboard and the Plugins screen. */
	public static function licence_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || ! current_user_can( Menu::CAP ) ) {
			return;
		}
		$names = array_column( array_filter( self::products(), static fn( array $p ): bool => 'none' === $p['licence'] ), 'name' );
		if ( ! $names ) {
			return;
		}
		/* translators: %s: list of plugins */
		echo '<div class="notice notice-info"><p>' . esc_html( sprintf( __( 'Activate the licence to use everything in: %s.', 'hexabuilder' ), implode( ', ', $names ) ) ) . ' <a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Go to licences', 'hexabuilder' ) . '</a></p></div>';
	}
}
