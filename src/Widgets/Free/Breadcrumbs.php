<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Breadcrumbs: Home > parent pages (or the category of a post) > current page. Rendered when the page is
 * viewed; optional BreadcrumbList structured data built from the same real links.
 */
final class Breadcrumbs extends Widget_Base {

	public function id(): string {
		return 'hxb/breadcrumbs';
	}

	public function title(): string {
		return __( 'Breadcrumbs', 'hexabuilder' );
	}

	public function is_dynamic(): bool {
		return true;
	}

	public function assets(): array {
		return array( 'css' => 'breadcrumbs.css' );
	}

	public function fields(): array {
		return array(
			'home'    => array( 'type' => 'text', 'label' => __( 'Name of the home page', 'hexabuilder' ), 'default' => __( 'Home', 'hexabuilder' ) ),
			'sep'     => array(
				'type'    => 'select',
				'label'   => __( 'Separator', 'hexabuilder' ),
				'default' => 'chevron',
				'options' => array( 'chevron' => '›', 'slash' => '/', 'arrow' => '→', 'dot' => '·' ),
			),
			'current' => array( 'type' => 'checkbox', 'label' => __( 'Show the current page', 'hexabuilder' ), 'default' => true ),
			'schema'  => array( 'type' => 'checkbox', 'label' => __( 'Add structured data for search engines (BreadcrumbList)', 'hexabuilder' ), 'default' => true ),
		);
	}

	/**
	 * @return array<int,array{0:string,1:string}> name and URL of each crumb, the last one is the current page
	 */
	public static function trail( int $post_id, string $home ): array {
		$out = array( array( $home, home_url( '/' ) ) );
		if ( (int) get_option( 'page_on_front' ) === $post_id && $post_id > 0 ) {
			return $out;
		}
		$post = $post_id > 0 ? get_post( $post_id ) : null;
		if ( ! $post ) {
			if ( is_category() || is_tag() || is_tax() ) {
				$term = get_queried_object();
				if ( $term instanceof \WP_Term ) {
					foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $tid ) {
						$t     = get_term( $tid, $term->taxonomy );
						$out[] = array( $t->name, (string) get_term_link( $t ) );
					}
					$out[] = array( $term->name, (string) get_term_link( $term ) );
				}
			} elseif ( is_search() ) {
				/* translators: %s: search terms */
				$out[] = array( sprintf( __( 'Search: %s', 'hexabuilder' ), get_search_query( false ) ), (string) get_search_link() );
			}
			return $out;
		}
		if ( 'page' !== $post->post_type ) {
			$type = get_post_type_object( $post->post_type );
			$blog = (int) get_option( 'page_for_posts' );
			if ( 'post' === $post->post_type && $blog > 0 ) {
				$out[] = array( get_the_title( $blog ), (string) get_permalink( $blog ) );
			} elseif ( 'post' !== $post->post_type && $type && $type->has_archive ) {
				$out[] = array( (string) $type->labels->name, (string) get_post_type_archive_link( $post->post_type ) );
			}
			$cats = 'post' === $post->post_type ? get_the_category( $post->ID ) : array();
			if ( $cats ) {
				$cat = $cats[0];
				foreach ( array_reverse( get_ancestors( $cat->term_id, 'category', 'taxonomy' ) ) as $tid ) {
					$t     = get_term( $tid, 'category' );
					$out[] = array( $t->name, (string) get_term_link( $t ) );
				}
				$out[] = array( $cat->name, (string) get_term_link( $cat ) );
			}
		} else {
			foreach ( array_reverse( get_post_ancestors( $post ) ) as $pid ) {
				$out[] = array( get_the_title( $pid ), (string) get_permalink( $pid ) );
			}
		}
		$out[] = array( get_the_title( $post ), (string) get_permalink( $post ) );
		return $out;
	}

	public function render( array $data, string $class ): string {
		$post_id = is_singular() ? (int) get_queried_object_id() : 0;
		if ( $post_id <= 0 && ! did_action( 'wp' ) ) {
			$post_id = (int) apply_filters( 'hexa_render_context_post_id', 0 ); // editor preview
		}
		$home  = trim( (string) ( $data['home'] ?? '' ) );
		$trail = self::trail( $post_id, '' !== $home ? $home : __( 'Home', 'hexabuilder' ) );
		// A page or term without a title would give an empty link and a ListItem search engines reject.
		foreach ( $trail as $i => $c ) {
			if ( '' === trim( wp_strip_all_tags( (string) $c[0] ) ) ) {
				$trail[ $i ][0] = __( '(no title)', 'hexabuilder' );
			}
		}
		if ( empty( $data['current'] ) && count( $trail ) > 1 ) {
			array_pop( $trail );
			$show_last = false;
		} else {
			$show_last = true;
		}
		$sep   = array(
			'chevron' => '›',
			'slash'   => '/',
			'arrow'   => '→',
			'dot'     => '·',
		)[ $data['sep'] ?? 'chevron' ] ?? '›';
		$items = '';
		$last  = count( $trail ) - 1;
		foreach ( $trail as $i => $c ) {
			$is_current = $show_last && $i === $last;
			$items     .= '<li class="hxb-crumbs__item">'
				. ( $is_current ? '<span aria-current="page">' . esc_html( $c[0] ) . '</span>' : '<a href="' . esc_url( $c[1] ) . '">' . esc_html( $c[0] ) . '</a>' )
				. ( $i < $last ? '<span class="hxb-crumbs__sep" aria-hidden="true">' . esc_html( $sep ) . '</span>' : '' ) . '</li>';
		}
		$json = '';
		if ( ! empty( $data['schema'] ) && ! str_contains( $class, 'hxb-preview' ) && count( $trail ) > 1 ) {
			$list = array();
			foreach ( $trail as $i => $c ) {
				$list[] = array(
					'@type'    => 'ListItem',
					'position' => $i + 1,
					'name'     => wp_strip_all_tags( $c[0] ),
					'item'     => esc_url_raw( $c[1] ),
				);
			}
			$json = wp_get_inline_script_tag( (string) wp_json_encode(
				array(
					'@context'        => 'https://schema.org',
					'@type'           => 'BreadcrumbList',
					'itemListElement' => $list,
				),
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
			), array( 'type' => 'application/ld+json' ) );
		}
		return '<nav class="' . esc_attr( $this->classes( 'hxb-w', 'hxb-crumbs', $class ) ) . '" aria-label="' . esc_attr__( 'Breadcrumbs', 'hexabuilder' ) . '"><ol class="hxb-crumbs__list">' . $items . '</ol>' . $json . '</nav>';
	}
}
