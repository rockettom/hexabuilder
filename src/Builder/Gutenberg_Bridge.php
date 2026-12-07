<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

use WP_Post;
use HexaBuilder\Core\Settings;

/**
 * Keeps Gutenberg away from builder-managed posts and adds entry points
 * to the builder editor.
 */
final class Gutenberg_Bridge {

	public static function init(): void {
		add_filter( 'use_block_editor_for_post', array( self::class, 'use_block_editor' ), 10, 2 );
		add_filter( 'wp_insert_post_data', array( Storage::class, 'keep_builder_content' ), 99, 2 );
		add_action( 'edit_form_top', array( self::class, 'notice' ) );
		add_filter( 'page_row_actions', array( self::class, 'row_actions' ), 10, 2 );
		add_filter( 'post_row_actions', array( self::class, 'row_actions' ), 10, 2 );
		add_action( 'admin_bar_menu', array( self::class, 'admin_bar' ), 90 );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'block_editor_panel' ) );
	}

	/** Sidebar panel in Gutenberg with a link to the builder. */
	public static function block_editor_panel(): void {
		$post = get_post();
		if ( ! $post instanceof WP_Post
			|| ! in_array( $post->post_type, (array) Settings::get( 'post_types' ), true )
			|| ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}
		wp_enqueue_script(
			'hxb-gutenberg',
			HEXA_URL . 'assets/editor/gutenberg-button.js',
			array( 'wp-plugins', 'wp-element', 'wp-editor', 'wp-edit-post' ),
			HEXA_VERSION,
			true
		);
		wp_add_inline_script(
			'hxb-gutenberg',
			'window.hexaGutenberg = ' . wp_json_encode(
				array(
					'url'   => self::editor_url( $post->ID ),
					'label' => __( 'Edit with HexaBuilder', 'hexabuilder' ),
				)
			) . ';',
			'before'
		);
	}

	public static function editor_url( int $post_id ): string {
		return add_query_arg(
			array(
				'page' => 'hexa-editor',
				'post' => $post_id,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * @param bool        $use  Whether to use the block editor.
	 * @param WP_Post|int $post Post.
	 */
	public static function use_block_editor( $use, $post ) {
		$id = $post instanceof WP_Post ? $post->ID : (int) $post;
		return ( $id > 0 && Storage::is_enabled( $id ) ) ? false : $use;
	}

	/** @param WP_Post $post Post being edited. */
	public static function notice( $post ): void {
		if ( ! $post instanceof WP_Post || ! Storage::is_enabled( $post->ID ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p>%s <a class="button button-primary" href="%s">%s</a></p></div>',
			esc_html__( 'This content is managed by HexaBuilder. Changes made to the content here are not kept - the page is always generated from its HexaBuilder layout.', 'hexabuilder' ),
			esc_url( self::editor_url( $post->ID ) ),
			esc_html__( 'Edit with HexaBuilder', 'hexabuilder' )
		);
	}

	/**
	 * @param array<string,string> $actions Row actions.
	 * @param WP_Post              $post    Post.
	 * @return array<string,string>
	 */
	public static function row_actions( $actions, $post ) {
		if ( $post instanceof WP_Post
			&& in_array( $post->post_type, (array) Settings::get( 'post_types' ), true )
			&& current_user_can( 'edit_post', $post->ID ) ) {
			$actions['hexa'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( self::editor_url( $post->ID ) ),
				esc_html__( 'Edit with HexaBuilder', 'hexabuilder' )
			);
		}
		return $actions;
	}

	/** @param \WP_Admin_Bar $bar Admin bar. */
	public static function admin_bar( $bar ): void {
		if ( is_admin() || ! is_singular() ) {
			return;
		}
		$post_id = (int) get_queried_object_id();
		if ( $post_id > 0 && Storage::is_enabled( $post_id ) && current_user_can( 'edit_post', $post_id ) ) {
			$bar->add_node(
				array(
					'id'    => 'hxb-edit',
					'title' => esc_html__( 'Edit with HexaBuilder', 'hexabuilder' ),
					'href'  => self::editor_url( $post_id ),
				)
			);
		}
	}
}
