<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Big lettering with a different photo inside every letter. Plain HTML and CSS. */
final class Photo_Letters extends Widget_Base {

	private const MAX = 40;

	/** Width of the narrow and the wide capital letters in em of a heavy typeface; the others take .74. */
	private const NARROW = "IJ1.,:;!|'";
	private const WIDE   = 'MW@%&';

	public function id(): string {
		return 'hxb/photo-letters';
	}

	public function title(): string {
		return __( 'Letters with photos', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'photo-letters.css' );
	}

	public function fields(): array {
		return array(
			'text'    => array( 'type' => 'text', 'label' => __( 'Text (up to 40 characters, short words look best)', 'hexabuilder' ), 'default' => __( 'HELLO', 'hexabuilder' ) ),
			'images'  => array( 'type' => 'gallery', 'label' => __( 'Photos, one for every letter in turn', 'hexabuilder' ), 'default' => '' ),
			'tag'     => array( 'type' => 'select', 'label' => __( 'Heading level', 'hexabuilder' ), 'default' => 'h2', 'options' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'p' => __( 'Plain text', 'hexabuilder' ) ) ),
			'size'    => array( 'type' => 'range', 'label' => __( 'Size (100 = the longest word fills the width)', 'hexabuilder' ), 'default' => '100', 'min' => 20, 'max' => 100, 'step' => 5, 'unit' => '%' ),
			'upper'   => array( 'type' => 'checkbox', 'label' => __( 'Capital letters', 'hexabuilder' ), 'default' => true ),
			'outline' => array( 'type' => 'checkbox', 'label' => __( 'Thin outline (for light photos)', 'hexabuilder' ), 'default' => false ),
			'align'   => array(
				'type'    => 'select',
				'label'   => __( 'Alignment', 'hexabuilder' ),
				'default' => 'center',
				'options' => array(
					'left'   => __( 'Left', 'hexabuilder' ),
					'center' => __( 'Center', 'hexabuilder' ),
					'right'  => __( 'Right', 'hexabuilder' ),
				),
			),
		);
	}

	public function sanitize( array $data ): array {
		$clean           = parent::sanitize( $data );
		$clean['images'] = implode( ',', Gallery::ids( (string) $clean['images'] ) );
		return $clean;
	}

	public function render( array $data, string $class ): string {
		$pick = static fn( string $key, array $allowed ): string => in_array( (string) ( $data[ $key ] ?? '' ), $allowed, true ) ? (string) $data[ $key ] : $allowed[0];
		$text = trim( (string) preg_replace( '/\s+/u', ' ', (string) ( $data['text'] ?? '' ) ) );
		$text = ! empty( $data['upper'] ) ? mb_strtoupper( $text ) : $text;
		// Letters with their accents and joined signs (\X).
		preg_match_all( '/\X/u', $text, $m );
		$letters = array_slice( $m[0], 0, self::MAX );
		if ( ! $letters || '' === $text ) {
			return '';
		}
		$photos = array();
		foreach ( Gallery::ids( (string) ( $data['images'] ?? '' ) ) as $id ) {
			$url = wp_attachment_is_image( $id ) ? (string) wp_get_attachment_image_url( $id, 'medium_large' ) : '';
			if ( '' !== $url ) {
				$photos[] = (string) preg_replace( '/^https?:/i', '', esc_url( $url ) );
			}
		}
		$html = '<span class="hxb-pletters__word">';
		$n    = 0;
		$max  = 2.4; // One or two letters do not grow without limit.
		$em   = 0;
		foreach ( $letters as $letter ) {
			if ( ' ' === $letter ) {
				$html .= '</span> <span class="hxb-pletters__word">';
				$em    = 0;
				continue;
			}
			$em   += str_contains( self::NARROW, $letter ) ? .42 : ( str_contains( self::WIDE, $letter ) ? 1.08 : .8 );
			$max   = max( $max, $em );
			$style = $photos ? 'background-image:url(\'' . $photos[ $n % count( $photos ) ] . '\')' : 'background-image:linear-gradient(' . ( 40 + $n * 67 % 360 ) . 'deg,hsl(' . ( 200 + $n * 47 ) % 360 . ' 70% 45%),hsl(' . ( 250 + $n * 47 ) % 360 . ' 70% 60%))';
			$html .= '<span class="hxb-pletters__letter" style="' . esc_attr( $style ) . '">' . esc_html( $letter ) . '</span>';
			++$n;
		}
		$tag = $pick( 'tag', array( 'h2', 'h1', 'h3', 'p' ) );
		return sprintf(
			'<div class="%1$s"><%2$s class="hxb-pletters__text" style="--hxb-pl:%3$s"><span class="hxb-sr">%4$s</span><span aria-hidden="true">%5$s</span></%2$s></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-pletters', 'hxb-pletters--' . $pick( 'align', array( 'center', 'left', 'right' ) ), ! empty( $data['outline'] ) ? 'hxb-pletters--outline' : '', $class ) ),
			$tag,
			// Font size in percent of the width of the element.
			number_format( max( 20, min( 100, (int) ( $data['size'] ?? 100 ) ) ) / $max, 2, '.', '' ),
			esc_html( implode( '', $letters ) ),
			$html . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
}
