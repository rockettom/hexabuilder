<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Image from the media library (responsive srcset via core). */
final class Image extends Widget_Base {

	public function id(): string {
		return 'hxb/image';
	}

	public function title(): string {
		return __( 'Image', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'image.css' );
	}

	public function fields(): array {
		return array(
			'image'   => array(
				'type'    => 'image',
				'label'   => __( 'Image', 'hexabuilder' ),
				'default' => '',
			),
			'size'    => array(
				'type'    => 'select',
				'label'   => __( 'Image size', 'hexabuilder' ),
				'default' => 'large',
				'options' => array(
					'thumbnail' => __( 'Thumbnail', 'hexabuilder' ),
					'medium'    => __( 'Medium', 'hexabuilder' ),
					'large'     => __( 'Large', 'hexabuilder' ),
					'full'      => __( 'Full size', 'hexabuilder' ),
				),
			),
			'alt'     => array(
				'type'    => 'text',
				'label'   => __( 'Alt text (empty = from the media library)', 'hexabuilder' ),
				'default' => '',
			),
			'url'     => array(
				'type'    => 'url',
				'label'   => __( 'Link', 'hexabuilder' ),
				'default' => '',
			),
			'new_tab' => array(
				'type'    => 'checkbox',
				'label'   => __( 'Open in a new tab', 'hexabuilder' ),
				'default' => false,
			),
			'align'   => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'hexabuilder' ),
				'default' => 'left',
				'options' => array(
					'left'   => __( 'Left', 'hexabuilder' ),
					'center' => __( 'Center', 'hexabuilder' ),
					'right'  => __( 'Right', 'hexabuilder' ),
				),
			),
		);
	}

	public function sanitize( array $data ): array {
		$clean          = parent::sanitize( $data );
		$clean['image'] = (string) absint( $clean['image'] );
		if ( '0' === $clean['image'] ) {
			$clean['image'] = '';
		}
		return $clean;
	}

	/** Grey sample picture shown in the editor until an image is chosen. */
	private function placeholder(): string {
		return '<figure class="hxb-w hxb-image hxb-image--sample" style="margin:0"><svg viewBox="0 0 640 360" width="640" height="360" style="display:block;width:100%;max-width:640px;height:auto;background:#e2e8f0" role="img" aria-label="' . esc_attr__( 'Sample image - choose an image in the properties', 'hexabuilder' ) . '"><path d="M0 300l170-130 120 90 110-80 240 150v30H0z" fill="#cbd5e1"/><circle cx="470" cy="100" r="34" fill="#cbd5e1"/></svg></figure>';
	}

	public function render( array $data, string $class ): string {
		$id = absint( $data['image'] ?? 0 );
		if ( $id < 1 || 'attachment' !== get_post_type( $id ) || ! wp_attachment_is_image( $id ) ) {
			// Only the editor preview shows a sample picture; the published page simply has nothing here.
			return 'hxb-preview' === $class ? $this->placeholder() : '';
		}
		$attr = array( 'class' => 'hxb-img' );
		$alt  = (string) ( $data['alt'] ?? '' );
		if ( '' !== $alt ) {
			$attr['alt'] = $alt;
		}
		$img = wp_get_attachment_image( $id, (string) ( $data['size'] ?? 'large' ), false, $attr );
		if ( '' === $img ) {
			return '';
		}
		$url = (string) ( $data['url'] ?? '' );
		if ( '' !== $url ) {
			$tab = ! empty( $data['new_tab'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';
			$img = sprintf( '<a href="%s"%s>%s</a>', esc_url( $url ), $tab, $img );
		}
		$align = in_array( $data['align'] ?? 'left', array( 'center', 'right' ), true ) ? 'hxb-align-' . $data['align'] : '';

		return sprintf(
			'<figure class="%s">%s</figure>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-image', $align, $class ) ),
			$img // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from core-escaped parts.
		);
	}
}
