<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/** Vertical space. */
final class Spacer extends Widget_Base {

	private const SIZES = array( 'xs', 's', 'm', 'l', 'xl', 'xxl' );

	public function id(): string {
		return 'hxb/spacer';
	}

	public function title(): string {
		return __( 'Spacer', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'spacer.css' );
	}

	public function fields(): array {
		return array(
			'size' => array(
				'type'    => 'select',
				'label'   => __( 'Height', 'hexabuilder' ),
				'default' => 'm',
				'options' => array(
					'xs'  => '8 px',
					's'   => '16 px',
					'm'   => '32 px',
					'l'   => '48 px',
					'xl'  => '64 px',
					'xxl' => '96 px',
				),
			),
		);
	}

	public function render( array $data, string $class ): string {
		$size = in_array( $data['size'] ?? 'm', self::SIZES, true ) ? $data['size'] : 'm';
		return sprintf(
			'<div class="%s" aria-hidden="true"></div>',
			esc_attr( $this->classes( 'hxb-w', 'hxb-spacer', 'hxb-spacer--' . $size, $class ) )
		);
	}
}
