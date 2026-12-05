<?php
namespace HexaBuilder\Widgets\Pro;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Customer quote with optional photo and star rating. */
final class Testimonial extends Widget_Base {

	public function id(): string {
		return 'hexa/testimonial';
	}

	public function title(): string {
		return __( 'Testimonial', 'hexabuilder' );
	}

	public function pack(): string {
		return 'essentials';
	}

	public function assets(): array {
		return array( 'css' => 'testimonial.css' );
	}

	public function fields(): array {
		return array(
			'quote'  => array( 'type' => 'textarea', 'label' => __( 'Quote', 'hexabuilder' ), 'default' => '' ),
			'name'   => array( 'type' => 'text', 'label' => __( 'Name', 'hexabuilder' ), 'default' => '' ),
			'role'   => array( 'type' => 'text', 'label' => __( 'Role or company', 'hexabuilder' ), 'default' => '' ),
			'photo'  => array( 'type' => 'image', 'label' => __( 'Photo', 'hexabuilder' ), 'default' => '' ),
			'rating' => array(
				'type'    => 'select',
				'label'   => __( 'Rating', 'hexabuilder' ),
				'default' => '0',
				'options' => array(
					'0' => __( 'No rating', 'hexabuilder' ),
					'1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5',
				),
			),
		);
	}

	public function sanitize( array $data ): array {
		$clean          = parent::sanitize( $data );
		$clean['photo'] = (string) absint( $clean['photo'] );
		if ( '0' === $clean['photo'] ) {
			$clean['photo'] = '';
		}
		return $clean;
	}

	public function render( array $data, string $class ): string {
		$quote = (string) ( $data['quote'] ?? '' );
		if ( '' === $quote ) {
			return '';
		}
		$rating = min( 5, max( 0, (int) ( $data['rating'] ?? 0 ) ) );
		$stars  = '';
		if ( $rating > 0 ) {
			/* translators: %d: rating from 1 to 5 */
			$label = sprintf( __( 'Rated %d out of 5', 'hexabuilder' ), $rating );
			$stars = '<p class="hxb-testi__stars" role="img" aria-label="' . esc_attr( $label ) . '">' . str_repeat( '&#9733;', $rating ) . str_repeat( '<span class="is-off">&#9733;</span>', 5 - $rating ) . '</p>';
		}
		$photo_id = absint( $data['photo'] ?? 0 );
		$photo    = '';
		if ( $photo_id > 0 && 'attachment' === get_post_type( $photo_id ) && wp_attachment_is_image( $photo_id ) ) {
			$photo = wp_get_attachment_image( $photo_id, 'thumbnail', false, array( 'class' => 'hxb-testi__photo', 'alt' => '' ) );
		}
		$name = (string) ( $data['name'] ?? '' );
		$role = (string) ( $data['role'] ?? '' );
		$who  = '' !== $name || '' !== $role || '' !== $photo
			? '<figcaption class="hxb-testi__who">' . $photo . '<span>' . ( '' !== $name ? '<strong class="hxb-testi__name">' . esc_html( $name ) . '</strong>' : '' ) . ( '' !== $role ? '<span class="hxb-testi__role">' . esc_html( $role ) . '</span>' : '' ) . '</span></figcaption>'
			: '';

		return sprintf(
			'<figure class="%s">%s<blockquote class="hxb-testi__quote"><p>%s</p></blockquote>%s</figure>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-testi', $class ) ),
			$stars, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			esc_html( $quote ),
			$who // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
