<?php
namespace HexaBuilder\Widgets\Pro;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Grid of the latest published posts. Dynamic: rendered when the page is viewed. */
final class Posts_Grid extends Widget_Base {

	public function id(): string {
		return 'hexa/posts-grid';
	}

	public function title(): string {
		return __( 'Posts grid', 'hexabuilder' );
	}

	public function pack(): string {
		return 'essentials';
	}

	public function is_dynamic(): bool {
		return true;
	}

	public function assets(): array {
		return array( 'css' => 'posts-grid.css' );
	}

	/** @return array<string,string> Public content types (posts and custom post types) that can be listed. */
	private static function post_types(): array {
		$out   = array();
		$types = get_post_types( array( 'public' => true ), 'objects' );
		foreach ( $types as $slug => $type ) {
			if ( in_array( $slug, array( 'page', 'attachment' ), true ) ) {
				continue;
			}
			$out[ (string) $slug ] = (string) $type->labels->name;
		}
		return $out;
	}

	/** @return array<string,string> "0" = all, "category:ID"-style keys for terms of public taxonomies. */
	private static function term_options(): array {
		$opts = array( '0' => __( 'All categories', 'hexabuilder' ) );
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tax => $obj ) {
			if ( in_array( $tax, array( 'post_format', 'nav_menu', 'link_category' ), true ) ) {
				continue;
			}
			$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'number' => 300, 'orderby' => 'name' ) );
			if ( ! is_array( $terms ) ) {
				continue;
			}
			foreach ( $terms as $term ) {
				// Plain term ID keeps older saved pages (category) working; other taxonomies are prefixed.
				$key          = 'category' === $tax ? (string) $term->term_id : $tax . ':' . $term->term_id;
				$opts[ $key ] = 'category' === $tax ? $term->name : $obj->labels->singular_name . ': ' . $term->name;
			}
		}
		return $opts;
	}

	public function fields(): array {
		$cats = self::term_options();
		$counts = array();
		foreach ( range( 1, 12 ) as $n ) {
			$counts[ (string) $n ] = (string) $n;
		}
		return array(
			'post_type'    => array( 'type' => 'select', 'label' => __( 'Content type', 'hexabuilder' ), 'default' => 'post', 'options' => self::post_types() ),
			'category'     => array( 'type' => 'select', 'label' => __( 'Category or term', 'hexabuilder' ), 'default' => '0', 'options' => $cats ),
			'count'        => array( 'type' => 'select', 'label' => __( 'Number of posts', 'hexabuilder' ), 'default' => '6', 'options' => $counts ),
			'columns'      => array(
				'type'    => 'select',
				'label'   => __( 'Columns', 'hexabuilder' ),
				'default' => '3',
				'options' => array( '1' => '1', '2' => '2', '3' => '3', '4' => '4' ),
			),
			'show_image'   => array( 'type' => 'checkbox', 'label' => __( 'Show featured image', 'hexabuilder' ), 'default' => true ),
			'show_date'    => array( 'type' => 'checkbox', 'label' => __( 'Show date', 'hexabuilder' ), 'default' => true ),
			'show_excerpt' => array( 'type' => 'checkbox', 'label' => __( 'Show excerpt', 'hexabuilder' ), 'default' => true ),
		);
	}

	/**
	 * The editor lists a limited number of terms, but any existing term is a valid choice
	 * (otherwise a term outside the list would silently fall back to "All categories").
	 */
	public function sanitize( array $data ): array {
		$raw   = isset( $data['category'] ) && is_scalar( $data['category'] ) ? (string) $data['category'] : '';
		$clean = parent::sanitize( $data );
		if ( '0' === $clean['category'] && self::term_key_exists( $raw ) ) {
			$clean['category'] = $raw;
		}
		return $clean;
	}

	private static function term_key_exists( string $key ): bool {
		if ( 1 === preg_match( '/^\d{1,20}$/', $key ) ) {
			$term = get_term( (int) $key, 'category' );
			return $term instanceof \WP_Term;
		}
		if ( 1 === preg_match( '/^([a-z0-9_-]{1,32}):(\d{1,20})$/', $key, $m ) && taxonomy_exists( $m[1] ) ) {
			$term = get_term( (int) $m[2], $m[1] );
			return $term instanceof \WP_Term;
		}
		return false;
	}

	public function render( array $data, string $class ): string {
		$type  = sanitize_key( (string) ( $data['post_type'] ?? 'post' ) );
		$type  = array_key_exists( $type, self::post_types() ) ? $type : 'post';
		$args = array(
			'post_type'           => $type,
			'post_status'         => 'publish',
			'posts_per_page'      => min( 12, max( 1, (int) ( $data['count'] ?? 6 ) ) ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'has_password'        => false,
		);
		$current = (int) get_queried_object_id();
		if ( $current <= 0 ) {
			/** Page being edited, set by the editor's preview request. */
			$current = (int) apply_filters( 'hexa_render_context_post_id', 0 );
		}
		if ( $current > 0 ) {
			$args['post__not_in'] = array( $current ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- one ID: the page itself.
		}
		$term = (string) ( $data['category'] ?? '0' );
		if ( 1 === preg_match( '/^([a-z0-9_-]+):(\d+)$/', $term, $m ) && taxonomy_exists( $m[1] ) && is_object_in_taxonomy( $type, $m[1] ) ) {
			$args['tax_query'] = array( array( 'taxonomy' => $m[1], 'field' => 'term_id', 'terms' => array( (int) $m[2] ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		} elseif ( absint( $term ) > 0 && is_object_in_taxonomy( $type, 'category' ) ) {
			$args['cat'] = absint( $term );
		}
		$query = new \WP_Query( $args );
		if ( ! $query->have_posts() ) {
			return '';
		}
		$cols = min( 4, max( 1, (int) ( $data['columns'] ?? 3 ) ) );
		$html = '';
		foreach ( $query->posts as $post ) {
			$link  = esc_url( get_permalink( $post ) );
			$thumb = ! empty( $data['show_image'] ) && has_post_thumbnail( $post ) ? '<a class="hxb-posts__thumb" href="' . $link . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( $post, 'medium_large', array( 'alt' => '' ) ) . '</a>' : '';
			$date  = ! empty( $data['show_date'] ) ? '<time class="hxb-posts__date" datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( '', $post ) ) . '</time>' : '';
			$exc   = ! empty( $data['show_excerpt'] ) ? '<p class="hxb-posts__excerpt">' . esc_html( wp_trim_words( get_the_excerpt( $post ), 22 ) ) . '</p>' : '';
			$html .= '<article class="hxb-posts__item">' . $thumb . '<div class="hxb-posts__main">' . $date . '<h3 class="hxb-posts__title"><a href="' . $link . '">' . esc_html( get_the_title( $post ) ) . '</a></h3>' . $exc . '</div></article>';
		}
		wp_reset_postdata();
		return sprintf(
			'<div class="%s" style="--hxb-posts-cols:%d">%s</div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-posts', $class ) ),
			$cols,
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
