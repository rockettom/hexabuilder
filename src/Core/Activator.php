<?php
namespace HexaBuilder\Core;

defined( 'ABSPATH' ) || exit;

final class Activator {

	public static function activate(): void {
		if ( false === get_option( Settings::OPTION, false ) ) {
			add_option( Settings::OPTION, Settings::defaults() );
		}
		update_option( 'hexa_version', HEXA_VERSION );
		Settings::reset_cache();
		\HexaBuilder\Builder\Css_Writer::write_global( \HexaBuilder\Builder\Css_Compiler::global_css( Settings::all() ) );
	}
}
