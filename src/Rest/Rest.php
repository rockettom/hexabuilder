<?php
namespace HexaBuilder\Rest;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use HexaBuilder\Admin\Menu;
use HexaBuilder\Builder\Content_Importer;
use HexaBuilder\Builder\Renderer;
use HexaBuilder\Builder\Css_Compiler;
use HexaBuilder\Builder\Storage;
use HexaBuilder\Builder\Tree;
use HexaBuilder\Core\Settings;
use HexaBuilder\Widgets\Registry;

/**
 * REST API used by the visual editor (namespace hexa/v1).
 */
final class Rest {

	public const NS = 'hexa/v1';

	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	public static function routes(): void {
		register_rest_route(
			self::NS,
			'/layout/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'save' ),
				'permission_callback' => static fn( WP_REST_Request $r ) => current_user_can( 'edit_post', (int) $r['id'] ),
			)
		);
		register_rest_route(
			self::NS,
			'/import/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'import' ),
				'permission_callback' => static fn( WP_REST_Request $r ) => current_user_can( 'edit_post', (int) $r['id'] ),
			)
		);
		register_rest_route(
			self::NS,
			'/restore/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'restore' ),
				'permission_callback' => static fn( WP_REST_Request $r ) => current_user_can( 'edit_post', (int) $r['id'] ),
			)
		);
		register_rest_route(
			self::NS,
			'/tokens',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'tokens' ),
				'permission_callback' => static fn() => current_user_can( Menu::CAP ),
			)
		);
		register_rest_route(
			self::NS,
			'/preview-css',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'preview_css' ),
				'permission_callback' => static fn() => current_user_can( 'edit_posts' ),
			)
		);
		register_rest_route(
			self::NS,
			'/render',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'render' ),
				'permission_callback' => static fn() => current_user_can( 'edit_posts' ),
			)
		);
		register_rest_route(
			self::NS,
			'/lock/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'lock' ),
				'permission_callback' => static fn( WP_REST_Request $r ) => current_user_can( 'edit_post', (int) $r['id'] ),
			)
		);
	}

	/** Save the layout tree. @return WP_REST_Response|WP_Error */
	public static function save( WP_REST_Request $request ) {
		$post_id = (int) $request['id'];
		$post    = get_post( $post_id );
		if ( ! $post || ! in_array( $post->post_type, Settings::builder_post_types(), true ) ) {
			return new WP_Error( 'hexa_bad_type', __( 'The builder is not enabled for this content type.', 'hexabuilder' ), array( 'status' => 400 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/post.php';
		$locker = wp_check_post_lock( $post_id );
		if ( $locker ) {
			return new WP_Error( 'hexa_locked', __( 'Another user is editing this item.', 'hexabuilder' ), array( 'status' => 409 ) );
		}

		$params = $request->get_json_params();
		$tree   = is_array( $params ) ? ( $params['tree'] ?? null ) : null;
		if ( ! is_array( $tree ) ) {
			return new WP_Error( 'hexa_bad_tree', __( 'Invalid JSON.', 'hexabuilder' ), array( 'status' => 400 ) );
		}
		$template = null;
		if ( is_array( $params ) && array_key_exists( 'template', $params ) ) {
			$template = Storage::normalize_template( (string) $params['template'] );
		} elseif ( is_array( $params ) && array_key_exists( 'canvas', $params ) ) {
			$template = (bool) $params['canvas'] ? 'canvas' : 'default';
		}

		$saved = Storage::save( $post_id, $tree, $template );
		if ( $saved instanceof WP_Error ) {
			$data = $saved->get_error_data();
			if ( ! is_array( $data ) || ! isset( $data['status'] ) ) {
				$saved->add_data( array( 'status' => 400 ) );
			}
			return $saved;
		}

		// Title, draft status and publishing go through wp_update_post() so core hooks (SEO plugins, caches) run.
		$update = array();
		if ( is_array( $params ) && isset( $params['title'] ) && is_string( $params['title'] ) ) {
			$title = sanitize_text_field( $params['title'] );
			if ( $title !== (string) $post->post_title && ! ( 'auto-draft' === $post->post_status && '' === $title ) ) {
				$update['post_title'] = $title;
				// Not yet published and the slug was derived from the old title (or is empty): let WordPress derive it from the new title.
				// A published URL is never changed here, so existing links keep working.
				$old_slug = (string) $post->post_name;
				if ( ! in_array( $post->post_status, array( 'publish', 'private', 'future' ), true ) && ( '' === $old_slug || 1 === preg_match( '/^' . preg_quote( sanitize_title( (string) $post->post_title ), '/' ) . '(-\d+)?$/', $old_slug ) ) ) {
					$update['post_name'] = '';
				}
			}
		}
		$post_type = get_post_type_object( $post->post_type );
		if ( ! empty( $params['publish'] ) && $post_type && current_user_can( $post_type->cap->publish_posts ) && ! in_array( $post->post_status, array( 'publish', 'private', 'future' ), true ) ) {
			$update['post_status'] = 'publish';
		} elseif ( 'auto-draft' === $post->post_status ) {
			// A page saved in the builder is a real draft (auto-drafts are deleted by WordPress after a week).
			$update['post_status'] = 'draft';
			if ( 'Auto Draft' === $post->post_title && ! isset( $update['post_title'] ) ) {
				$update['post_title'] = '';
			}
		}
		if ( $update ) {
			$update['ID'] = $post_id;
			$result       = wp_update_post( wp_slash( $update ), true );
			if ( is_wp_error( $result ) ) {
				$result->add_data( array( 'status' => 500 ) );
				return $result;
			}
		}
		wp_set_post_lock( $post_id );

		$fresh = get_post( $post_id );
		return new WP_REST_Response(
			array(
				'tree'     => $saved['tree'],
				'warnings' => $saved['warnings'],
				'css_mode' => $saved['css_mode'],
				'saved_at' => time(),
				'status'   => $fresh ? $fresh->post_status : '',
				'view_url' => $fresh ? (string) ( 'publish' === $fresh->post_status ? get_permalink( $fresh ) : get_preview_post_link( $fresh ) ) : '',
			)
		);
	}

	/** Server-side preview of a single widget. @return WP_REST_Response|WP_Error */
	/**
	 * Extra CSS for the editor preview, supplied by extensions (filter hexa_tree_css) for a layout that is
	 * sanitized here exactly as on save. Empty without extensions.
	 */
	public static function preview_css( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params();
		$warn   = array();
		$tree   = Tree::sanitize( is_array( $params['tree'] ?? null ) ? $params['tree'] : array(), $warn );
		$css    = (string) apply_filters( 'hexa_tree_css', '', $tree );
		return new WP_REST_Response( array( 'css' => str_ireplace( '</style', '', $css ) ) );
	}

	/** Preview of one widget, in the language of the page: what the visitor will see. */
	public static function render( WP_REST_Request $request ) {
		$params  = $request->get_json_params();
		$post_id = is_array( $params ) ? absint( $params['post_id'] ?? 0 ) : 0;
		return Storage::in_content_locale(
			$post_id && current_user_can( 'edit_post', $post_id ) ? $post_id : 0,
			static fn() => self::render_widget( is_array( $params ) ? $params : array() )
		);
	}

	/** @param array<string,mixed> $params Request. @return WP_REST_Response|WP_Error */
	private static function render_widget( array $params ) {
		$widget = Registry::get( (string) ( $params['widget'] ?? '' ) );
		if ( null === $widget ) {
			return new WP_Error( 'hexa_bad_widget', __( 'Unknown widget.', 'hexabuilder' ), array( 'status' => 400 ) );
		}
		$data = is_array( $params['data'] ?? null ) ? $params['data'] : array();
		$data = $widget->sanitize( $data );
		$id   = is_string( $params['id'] ?? null ) ? $params['id'] : '';
		$pseudo = array(
			'id'     => $id,
			'type'   => 'widget',
			'widget' => $widget->id(),
			'data'   => $data,
		);
		foreach ( (array) ( $params['ext'] ?? array() ) as $ext_key => $ext_val ) {
			if ( is_string( $ext_key ) && 1 === preg_match( '/^[a-z_]{1,20}$/', $ext_key ) && ! isset( $pseudo[ $ext_key ] ) ) {
				$pseudo[ $ext_key ] = $ext_val; // Extensions sanitize their own keys.
			}
		}
		// Context for widgets that depend on the page being edited (Posts grid leaves that page out, as on the front end).
		$context_id = absint( $params['post_id'] ?? 0 );
		$context_cb = static fn() => $context_id;
		if ( $context_id && current_user_can( 'edit_post', $context_id ) ) {
			add_filter( 'hexa_render_context_post_id', $context_cb );
		}
		$warn  = array();
		$props = Css_Compiler::sanitize_props( array( 'css_class' => is_string( $params['css_class'] ?? null ) ? $params['css_class'] : '' ), $warn, 'preview', array( 'css_class' ) );
		$filtered = apply_filters( 'hexa_widget_data', $data, $pseudo, true );
		$data     = is_array( $filtered ) ? $widget->sanitize( $filtered ) : $data;
		$html     = Renderer::decorate( $widget->render( $data, 'hxb-preview' ), $id, $props );
		remove_filter( 'hexa_render_context_post_id', $context_cb );
		return new WP_REST_Response( array( 'html' => Renderer::preview_slots( $html ) ) );
	}

	/**
	 * Convert the post's existing content into a builder tree (not saved). The original content
	 * is used (the backup copy once the builder has taken the post over).
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function import( WP_REST_Request $request ) {
		$post_id = (int) $request['id'];
		$post    = get_post( $post_id );
		if ( ! $post ) {
			return new WP_Error( 'hexa_no_post', __( 'The selected post does not exist.', 'hexabuilder' ), array( 'status' => 404 ) );
		}
		if ( ! in_array( $post->post_type, Settings::builder_post_types(), true ) ) {
			return new WP_Error( 'hexa_disabled_type', __( 'The builder is not enabled for this content type.', 'hexabuilder' ), array( 'status' => 400 ) );
		}
		$content = Storage::is_enabled( $post_id ) ? (string) get_post_meta( $post_id, Storage::META_BACKUP, true ) : (string) $post->post_content;
		$result  = Content_Importer::import( $content );

		return new WP_REST_Response(
			array(
				'tree'     => $result['tree'],
				'warnings' => $result['warnings'],
				'count'    => $result['count'],
			)
		);
	}

	/**
	 * Put the original content (saved when the builder first took the page over) back into the post
	 * and switch the builder off for it. The builder layout is kept, so saving in the builder again
	 * brings it back. WordPress records a revision.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function restore( WP_REST_Request $request ) {
		$post_id = (int) $request['id'];
		$post    = get_post( $post_id );
		if ( ! $post || ! in_array( $post->post_type, Settings::builder_post_types(), true ) ) {
			return new WP_Error( 'hexa_disabled_type', __( 'The builder is not enabled for this content type.', 'hexabuilder' ), array( 'status' => 400 ) );
		}
		$backup = (string) get_post_meta( $post_id, Storage::META_BACKUP, true );
		if ( '' === trim( $backup ) ) {
			return new WP_Error( 'hexa_no_backup', __( 'There is no original content to restore.', 'hexabuilder' ), array( 'status' => 404 ) );
		}
		Storage::disable( $post_id );
		$result = wp_update_post( array( 'ID' => $post_id, 'post_content' => wp_slash( $backup ) ), true );
		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 500 ) );
			return $result;
		}
		return new WP_REST_Response( array( 'restored' => true ) );
	}

	/**
	 * Update the global design tokens (colours, gaps). Values are validated; rejected values keep the
	 * previous value and are reported. Rebuilds the CSS of every builder page (via the option hook).
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function tokens( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$posted = is_array( $params ) && is_array( $params['tokens'] ?? null ) ? $params['tokens'] : null;
		if ( null === $posted ) {
			return new WP_Error( 'hexa_bad_tokens', __( 'Invalid JSON.', 'hexabuilder' ), array( 'status' => 400 ) );
		}
		$stored = Settings::stored();
		$input  = $stored;
		foreach ( $posted as $name => $value ) {
			if ( array_key_exists( (string) $name, $stored['tokens'] ) && is_scalar( $value ) ) {
				$input['tokens'][ (string) $name ] = trim( (string) $value );
			}
		}
		$clean    = Settings::sanitize( $input );
		$rejected = array();
		foreach ( $input['tokens'] as $name => $value ) {
			if ( ( $clean['tokens'][ $name ] ?? null ) !== $value ) {
				$rejected[] = (string) $name;
			}
		}
		update_option( Settings::OPTION, $clean );
		Settings::reset_cache();

		return new WP_REST_Response(
			array(
				'tokens'   => (array) Settings::all()['tokens'],
				'rejected' => $rejected,
			)
		);
	}

	/** Refresh the post edit lock. */
	public static function lock( WP_REST_Request $request ): WP_REST_Response {
		require_once ABSPATH . 'wp-admin/includes/post.php';
		wp_set_post_lock( (int) $request['id'] );
		return new WP_REST_Response( array( 'ok' => true ) );
	}
}
