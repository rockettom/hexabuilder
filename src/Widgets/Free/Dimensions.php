<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Photo with dimension lines, e.g. the width and height of a piece of furniture. Plain HTML and CSS. */
final class Dimensions extends Widget_Base {

	public function id(): string {
		return 'hxb/dimensions';
	}

	public function title(): string {
		return __( 'Dimensions on a photo', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'dimensions.css' );
	}

	public function fields(): array {
		$place = static fn( string $label, string $default ): array => array( 'type' => 'range', 'label' => $label, 'default' => $default, 'min' => 0, 'max' => 100, 'step' => 0.5, 'unit' => '%' );
		return array(
			'image' => array( 'type' => 'image', 'label' => __( 'Image', 'hexabuilder' ), 'default' => '' ),
			'alt'   => array( 'type' => 'text', 'label' => __( 'Alt text (empty = from the media library)', 'hexabuilder' ), 'default' => '' ),
			'lines' => array(
				'type'        => 'repeater',
				'label'       => __( 'Dimensions', 'hexabuilder' ),
				'max_items'   => 12,
				'default'     => array(
					array( 'label' => '120 cm', 'x1' => '20', 'y1' => '88', 'x2' => '80', 'y2' => '88' ),
					array( 'label' => '75 cm', 'x1' => '88', 'y1' => '25', 'x2' => '88', 'y2' => '78' ),
				),
				'item_fields' => array(
					'label' => array( 'type' => 'text', 'label' => __( 'Text (e.g. 120 cm)', 'hexabuilder' ), 'default' => '' ),
					'x1'    => $place( __( 'Start: from the left', 'hexabuilder' ), '20' ),
					'y1'    => $place( __( 'Start: from the top', 'hexabuilder' ), '50' ),
					'x2'    => $place( __( 'End: from the left', 'hexabuilder' ), '80' ),
					'y2'    => $place( __( 'End: from the top', 'hexabuilder' ), '50' ),
				),
			),
			'ends'  => array(
				'type'    => 'select',
				'label'   => __( 'Ends of the lines', 'hexabuilder' ),
				'default' => 'arrow',
				'options' => array(
					'arrow' => __( 'Arrows', 'hexabuilder' ),
					'bar'   => __( 'Short bars', 'hexabuilder' ),
				),
			),
			'tone'  => array(
				'type'    => 'select',
				'label'   => __( 'Colour', 'hexabuilder' ),
				'default' => 'dark',
				'options' => array(
					'dark'    => __( 'Dark (for bright photos)', 'hexabuilder' ),
					'light'   => __( 'Light (for dark photos)', 'hexabuilder' ),
					'primary' => __( 'Primary colour', 'hexabuilder' ),
				),
			),
			'size'  => array(
				'type'    => 'select',
				'label'   => __( 'Image size', 'hexabuilder' ),
				'default' => 'large',
				'options' => array(
					'medium' => __( 'Medium', 'hexabuilder' ),
					'large'  => __( 'Large', 'hexabuilder' ),
					'full'   => __( 'Full size', 'hexabuilder' ),
				),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$pick = static fn( string $key, array $allowed ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $allowed[0];
		$id   = absint( $data['image'] ?? 0 );
		$img  = '';
		$w    = 640;
		$h    = 420;
		if ( $id > 0 && wp_attachment_is_image( $id ) ) {
			$size = $pick( 'size', array( 'large', 'medium', 'full' ) );
			$src  = wp_get_attachment_image_src( $id, $size );
			if ( is_array( $src ) && $src[1] > 0 && $src[2] > 0 ) {
				$w = (int) $src[1];
				$h = (int) $src[2];
			}
			$attr = array( 'class' => 'hxb-dim__img' );
			$alt  = trim( (string) ( $data['alt'] ?? '' ) );
			if ( '' !== $alt ) {
				$attr['alt'] = $alt;
			}
			$img = wp_get_attachment_image( $id, $size, false, $attr );
		} elseif ( 'hxb-preview' === $class ) {
			$img = '<svg class="hxb-dim__img" viewBox="0 0 640 420" style="background:#e2e8f0" role="img" aria-label="' . esc_attr__( 'Sample image - choose an image in the properties', 'hexabuilder' ) . '"><path d="M128 105h384v22H128zM148 127h22v200h-22zM470 127h22v200h-22z" fill="#94a3b8"/></svg>';
		}
		if ( '' === $img ) {
			return '';
		}
		$list = '';
		foreach ( (array) ( $data['lines'] ?? array() ) as $line ) {
			if ( ! is_array( $line ) ) {
				continue;
			}
			$p = array();
			foreach ( array( 'x1', 'y1', 'x2', 'y2' ) as $key ) {
				$p[ $key ] = min( 100.0, max( 0.0, (float) ( $line[ $key ] ?? 0 ) ) );
			}
			// The line is a bar turned around its start; its length is a share of the photo's width.
			$dx  = $p['x2'] - $p['x1'];
			$dy  = ( $p['y2'] - $p['y1'] ) * $h / $w;
			$len = sqrt( $dx * $dx + $dy * $dy );
			if ( $len < 1 ) {
				continue;
			}
			$label = trim( (string) ( $line['label'] ?? '' ) );
			$x     = ( $p['x1'] + $p['x2'] ) / 2;
			$list .= sprintf(
				'<li><span class="hxb-dim__line" style="left:%s%%;top:%s%%;width:%s%%;transform:rotate(%sdeg)" aria-hidden="true"></span>%s</li>',
				self::num( $p['x1'] ),
				self::num( $p['y1'] ),
				self::num( $len ),
				self::num( rad2deg( atan2( $dy, $dx ) ) ),
				// Near the edge of the photo the text moves inwards, so it is never cut off.
				'' !== $label ? sprintf( '<span class="hxb-dim__label" style="left:%s%%;top:%s%%;transform:translate(-%s%%,-50%%)">%s</span>', self::num( $x ), self::num( ( $p['y1'] + $p['y2'] ) / 2 ), self::num( $x < 15 ? $x / 0.3 : ( $x > 85 ? 100 - ( 100 - $x ) / 0.3 : 50 ) ), esc_html( $label ) ) : ''
			);
		}
		return sprintf(
			'<figure class="%s"><div class="hxb-dim__box" style="max-width:%dpx">%s%s</div></figure>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-dim', 'hxb-dim--' . $pick( 'ends', array( 'arrow', 'bar' ) ), 'hxb-dim--' . $pick( 'tone', array( 'dark', 'light', 'primary' ) ), $class ) ),
			$w,
			$img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup or fixed sample.
			'' !== $list ? '<ul class="hxb-dim__lines">' . $list . '</ul>' : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}

	/** Number for CSS: at most two decimals, always with a dot. */
	private static function num( float $n ): string {
		return rtrim( rtrim( number_format( $n, 2, '.', '' ), '0' ), '.' );
	}
}
