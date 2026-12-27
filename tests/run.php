<?php
/**
 * Standalone unit tests (no WordPress needed): php tests/run.php
 * Covers Css_Compiler, Tree, Renderer, widgets (with minimal WP function stubs).
 */

define( 'ABSPATH', __DIR__ . '/' );

// --- Minimal WordPress stubs -------------------------------------------------
function __( $s ) { return $s; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }

// Minimal stand-in for WP_HTML_Tag_Processor (only the first tag, enough for Renderer::decorate()).
class WP_HTML_Tag_Processor {
	private string $html; private array $add = array(); private array $attrs = array();
	public function __construct( string $html ) { $this->html = $html; }
	public function next_tag(): bool { return 1 === preg_match( '/^\s*<[a-z0-9]+/i', $this->html ); }
	public function add_class( string $c ): void { $this->add[] = $c; }
	public function get_attribute( string $n ) { return 1 === preg_match( '/^\s*<[^>]*\s' . $n . '="([^"]*)"/i', $this->html, $m ) ? $m[1] : null; }
	public function set_attribute( string $n, string $v ): void { $this->attrs[ $n ] = $v; }
	public function get_updated_html(): string {
		$h = $this->html;
		if ( 1 === preg_match( '/^(\s*<[a-z0-9]+[^>]*?\sclass=")([^"]*)"/i', $h, $m ) ) {
			$h = preg_replace( '/^(\s*<[a-z0-9]+[^>]*?\sclass=")([^"]*)"/i', '${1}' . trim( $m[2] . ' ' . implode( ' ', array_diff( $this->add, explode( ' ', $m[2] ) ) ) ) . '"', $h, 1 );
		} else {
			$h = preg_replace( '/^(\s*<[a-z0-9]+)/i', '$1 class="' . implode( ' ', $this->add ) . '"', $h, 1 );
		}
		foreach ( $this->attrs as $n => $v ) { $h = preg_replace( '/^(\s*<[a-z0-9]+)/i', '$1 ' . $n . '="' . htmlspecialchars( $v ) . '"', $h, 1 ); }
		return $h;
	}
}
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $s ) { return preg_match( '#^(https?://|/|\#)#i', (string) $s ) ? htmlspecialchars( (string) $s, ENT_QUOTES ) : ''; }
function esc_url_raw( $s ) { return preg_match( '#^https?://#i', (string) $s ) ? (string) $s : ''; }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_kses_post( $s ) { return strip_tags( (string) $s, '<p><a><strong><em><ul><ol><li><br>' ); }
function wpautop( $s ) { return '<p>' . $s . '</p>'; }
function esc_attr__( $s ) { return esc_attr( $s ); }
function wp_check_invalid_utf8( $s ) { return (string) $s; }
function current_user_can( $c ) { return true; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\\-]/', '', strtolower( (string) $s ) ); }
function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); }
if ( ! function_exists( 'absint' ) ) { function absint( $n ) { return abs( (int) $n ); } }
if ( ! function_exists( 'get_post_type' ) ) { function get_post_type( $id = null ) { return false; } }
if ( ! function_exists( 'wp_attachment_is_image' ) ) { function wp_attachment_is_image( $id ) { return false; } }
if ( ! function_exists( 'wp_get_attachment_image' ) ) { function wp_get_attachment_image() { return ''; } }
$GLOBALS['t_filters'] = array();
function apply_filters( $tag, $value, ...$args ) {
	foreach ( $GLOBALS['t_filters'][ $tag ] ?? array() as $cb ) {
		$value = $cb( $value, ...$args );
	}
	return $value;
}

require __DIR__ . '/../src/Core/Autoloader.php';
\HexaBuilder\Core\Autoloader::register( __DIR__ . '/../src/' );

use HexaBuilder\Builder\Css_Compiler;
use HexaBuilder\Builder\Renderer;
use HexaBuilder\Builder\Tree;
use HexaBuilder\Widgets\Registry;
use HexaBuilder\Widgets\Widget_Base;

// --- Tiny test harness --------------------------------------------------------
$GLOBALS['t_pass'] = 0;
$GLOBALS['t_fail'] = 0;
function check( string $name, bool $ok, string $detail = '' ): void {
	if ( $ok ) {
		++$GLOBALS['t_pass'];
		return;
	}
	++$GLOBALS['t_fail'];
	echo "FAIL: $name" . ( $detail ? " -> $detail" : '' ) . "\n";
}

Registry::init();

// --- Css_Compiler: value validation ------------------------------------------
check( 'length 12px', Css_Compiler::is_length( '12px' ) );
check( 'length 0', Css_Compiler::is_length( '0' ) );
check( 'length 1.5rem', Css_Compiler::is_length( '1.5rem' ) );
check( 'length reject expression', ! Css_Compiler::is_length( 'calc(1px+2px)' ) );
check( 'length reject injection', ! Css_Compiler::is_length( '1px;background:url(x)' ) );
check( 'color hex', Css_Compiler::is_color( '#fff' ) && Css_Compiler::is_color( '#aabbcc' ) && Css_Compiler::is_color( '#aabbccdd' ) );
check( 'color reject name', ! Css_Compiler::is_color( 'red' ) );
check( 'color token', Css_Compiler::is_color( 'token:color-primary' ) );
check( 'color transparent', Css_Compiler::is_color( 'transparent' ) && ! Css_Compiler::is_color( 'transparent; x' ) );
check( 'token reject uppercase', ! Css_Compiler::is_token( 'token:BAD' ) );

// --- Css_Compiler: sanitize_props ---------------------------------------------
$w     = array();
$clean = Css_Compiler::sanitize_props(
	array(
		'display'    => 'flex',
		'gap'        => 'token:gap-m',
		'padding'    => '10px 20px',
		'columns'    => '3',
		'wrap'       => true,
		'evil'       => 'x',
		'bg_color'   => 'url(javascript:alert(1))',
		'min_height' => '100px;color:red',
		'grow'       => 99,
	),
	$w,
	'p'
);
check( 'keeps valid', ( $clean['display'] ?? '' ) === 'flex' && ( $clean['gap'] ?? '' ) === 'token:gap-m' && ( $clean['padding'] ?? '' ) === '10px 20px' );
check( 'int from string', ( $clean['columns'] ?? null ) === 3 );
check( 'drops unknown', ! isset( $clean['evil'] ) );
check( 'drops bad color', ! isset( $clean['bg_color'] ) );
check( 'drops injected length', ! isset( $clean['min_height'] ) );
check( 'drops out-of-range int', ! isset( $clean['grow'] ) );
check( 'warnings emitted', count( $w ) === 4, (string) count( $w ) );

// --- Css_Compiler: declarations / compile -------------------------------------
$dec = Css_Compiler::declarations(
	array(
		'display'   => 'flex',
		'direction' => 'row',
		'justify'   => 'between',
		'gap'       => 'token:gap-m',
		'max_width' => 'contained',
		'grow'      => 1,
		'basis'     => '240px',
		'padding'   => '0 token:gap-s',
	)
);
check( 'decl display', str_contains( $dec, 'display:flex' ) );
check( 'decl justify map', str_contains( $dec, 'justify-content:space-between' ) );
check( 'decl token var', str_contains( $dec, 'gap:var(--hxb-gap-m)' ) );
check( 'decl contained', str_contains( $dec, 'max-width:var(--hxb-container-width)' ) && str_contains( $dec, 'margin-left:auto' ) );
check( 'decl flex shorthand', str_contains( $dec, 'flex:1 1 240px' ) );
check( 'decl box tokens', str_contains( $dec, 'padding:0 var(--hxb-gap-s)' ) );

$w     = array();
$sides = Css_Compiler::sanitize_props( array( 'padding_top' => '12px', 'padding_left' => 'auto', 'margin_left' => 'auto', 'margin_right' => '1px 2px', 'margin_top' => '1px;color:red' ), $w, 't', Css_Compiler::WIDGET_KEYS );
check( 'one side: lengths, auto only for left and right margin', array( 'padding_top' => '12px', 'margin_left' => 'auto' ) === $sides, json_encode( $sides ) );
check( 'one side wins over the common value', 'padding:10px;padding-left:4px;margin:1px;margin-top:0' === Css_Compiler::declarations( array( 'padding_left' => '4px', 'padding' => '10px', 'margin_top' => '0', 'margin' => '1px' ) ) );

$fixture = json_decode( (string) file_get_contents( __DIR__ . '/fixtures/layout.json' ), true );
$warn    = array();
$tree    = Tree::sanitize( $fixture, $warn );
$css     = Css_Compiler::compile( $tree, array( 'tablet' => 1024, 'mobile' => 768 ) );
$expect  = trim( (string) file_get_contents( __DIR__ . '/fixtures/layout.css' ) );
check( 'compile matches fixture', $css === $expect, "\n--- got ---\n$css\n--- expected ---\n$expect\n" );

$g = Css_Compiler::global_css( array( 'container_width' => '1140px', 'tokens' => array( 'color-primary' => '#2563eb', 'gap-m' => '16px', 'bad name' => '1px', 'color-x' => 'red' ) ) );
check( 'global css vars', $g === ':root{--hxb-container-width:1140px;--hxb-color-primary:#2563eb;--hxb-gap-m:16px}', $g );

// --- Tree::sanitize -------------------------------------------------------------
$w    = array();
$tree = Tree::sanitize(
	array(
		'root' => array(
			array(
				'id'       => 'A B!',
				'type'     => 'container',
				'props'    => array( 'tag' => 'script' ),
				'children' => array(
					array( 'type' => 'widget', 'widget' => 'evil/widget', 'data' => array() ),
					array( 'type' => 'widget', 'widget' => 'hxb/heading', 'data' => array( 'text' => '<script>alert(1)</script>Hi', 'tag' => 'h9' ) ),
					'garbage',
				),
			),
			array( 'type' => 'banana' ),
		),
	),
	$w
);
check( 'tree: one root kept', count( $tree['root'] ) === 1 );
check( 'tree: invalid id replaced', 1 === preg_match( '/^n_[0-9a-f]{8}$/', $tree['root'][0]['id'] ) );
check( 'tree: bad tag dropped', ! isset( $tree['root'][0]['props']['tag'] ) );
check( 'tree: unknown widget dropped', count( $tree['root'][0]['children'] ) === 1 );
check( 'tree: heading text sanitized', ( $tree['root'][0]['children'][0]['data']['text'] ?? '' ) === 'alert(1)Hi' );
check( 'tree: heading tag fallback', ( $tree['root'][0]['children'][0]['data']['tag'] ?? '' ) === 'h2' );

// duplicate ids
$w    = array();
$tree = Tree::sanitize( array( 'root' => array( array( 'id' => 'dup', 'type' => 'container' ), array( 'id' => 'dup', 'type' => 'container' ) ) ), $w );
check( 'tree: duplicate id replaced', $tree['root'][0]['id'] === 'dup' && $tree['root'][1]['id'] !== 'dup' );

// depth limit
$deep = array( 'id' => 'd0', 'type' => 'container', 'children' => array() );
$cur  = &$deep;
for ( $i = 1; $i <= 10; $i++ ) {
	$cur['children'][0] = array( 'id' => 'd' . $i, 'type' => 'container', 'children' => array() );
	$cur                = &$cur['children'][0];
}
unset( $cur );
$w    = array();
$tree = Tree::sanitize( array( 'root' => array( $deep ) ), $w );
$depth = 0;
$node  = $tree['root'][0] ?? null;
while ( $node ) {
	++$depth;
	$node = $node['children'][0] ?? null;
}
check( 'tree: depth capped at ' . Tree::MAX_DEPTH, $depth === Tree::MAX_DEPTH, (string) $depth );

// --- Renderer ---------------------------------------------------------------------
$w    = array();
$tree = Tree::sanitize( $fixture, $warn );
$html = Renderer::render( $tree, false );
check( 'render: section tag', str_starts_with( $html, '<section class="hxb-c hxb-hero">' ) );
check( 'render: h1 widget', str_contains( $html, '<h1 class="hxb-w hxb-heading hxb-align-center hxb-hero_h">Hello &amp; welcome</h1>' ), $html );
check( 'render: button rel', str_contains( $html, 'target="_blank" rel="noopener noreferrer"' ) );
check( 'render: no inline style', ! str_contains( $html, 'style=' ) );
check( 'render: no script', ! str_contains( $html, '<script' ) );

// XSS in widget fields
$xss  = Tree::sanitize(
	array( 'root' => array( array( 'id' => 'x', 'type' => 'widget', 'widget' => 'hxb/button', 'data' => array( 'text' => '"><img src=x onerror=alert(1)>', 'url' => 'javascript:alert(1)' ) ) ) ),
	$w
);
$xhtml = Renderer::render( $xss, false );
check( 'xss: no javascript: url', ! str_contains( $xhtml, 'javascript:' ), $xhtml );
check( 'xss: no raw tag', ! str_contains( $xhtml, '<img' ), $xhtml );

// --- Dynamic widgets ------------------------------------------------------------------
final class Fake_Dynamic extends Widget_Base {
	public function id(): string { return 'test/dynamic'; }
	public function title(): string { return 'Dyn'; }
	public function is_dynamic(): bool { return true; }
	public function fields(): array { return array( 'n' => array( 'type' => 'text', 'default' => '' ) ); }
	public function render( array $data, string $class ): string {
		return '<div class="' . esc_attr( $class ) . '">LIVE:' . esc_html( $data['n'] ?? '' ) . '</div>';
	}
}
Registry::register( new Fake_Dynamic() );
$dyn  = Tree::sanitize(
	array( 'root' => array( array( 'id' => 'c1', 'type' => 'container', 'children' => array( array( 'id' => 'dw1', 'type' => 'widget', 'widget' => 'test/dynamic', 'data' => array( 'n' => '7' ) ) ) ) ) ),
	$w
);
$baked = Renderer::render( $dyn, false );
check( 'dyn: placeholder baked', str_contains( $baked, '<!--hxb:dyn id="dw1"-->' ) && ! str_contains( $baked, 'LIVE' ), $baked );
$live = Renderer::fill_dynamic( $baked, $dyn );
check( 'dyn: filled at runtime', str_contains( $live, 'LIVE:7</div>' ) && ! str_contains( $live, '<!--hxb:dyn' ), $live );
check( 'dyn: untouched without marker', Renderer::fill_dynamic( '<p>x</p>', $dyn ) === '<p>x</p>' );

// --- Tree helpers ----------------------------------------------------------------------
check( 'used_widgets', Tree::used_widgets( $tree ) === array( 'hxb/heading', 'hxb/text', 'hxb/button', 'hxb/image', 'hxb/connector' ), implode( ',', Tree::used_widgets( $tree ) ) );
check( 'find', ( Tree::find( $tree, 'hero_h' )['widget'] ?? '' ) === 'hxb/heading' );

// --- Theme_Bridge (pure helpers) -------------------------------------------------------
use HexaBuilder\Core\Theme_Bridge;
check( 'theme: slug sanitised', Theme_Bridge::token_slug( 'Primary_Color 1' ) === 'primary-color-1', Theme_Bridge::token_slug( 'Primary_Color 1' ) );
check( 'theme: slug truncated', strlen( Theme_Bridge::token_slug( str_repeat( 'a', 60 ) ) ) === 26 );
$pal = Theme_Bridge::normalize_palette(
	array(
		array( 'slug' => 'accent', 'name' => 'Accent', 'color' => '#ff0000' ),
		array( 'slug' => 'bad', 'name' => 'Bad', 'color' => 'rgb(1,2,3)' ),
		array( 'slug' => 'accent', 'name' => 'Dup', 'color' => '#00ff00' ),
		array( 'name' => 'No slug', 'color' => '#abc' ),
		'junk',
	)
);
check( 'theme: palette keeps hex only, no dups', array_keys( $pal ) === array( 'accent', 'no-slug' ), implode( ',', array_keys( $pal ) ) );
check( 'theme: width px ok', Theme_Bridge::clean_width( ' 840px ' ) === '840px' );
check( 'theme: width rem ok', Theme_Bridge::clean_width( '48rem' ) === '48rem' );
check( 'theme: width clamp rejected', Theme_Bridge::clean_width( 'clamp(1px,2px,3px)' ) === '' );
check( 'theme: width script rejected', Theme_Bridge::clean_width( '10px;color:red' ) === '' );
check( 'compiler: theme token usable as colour', Css_Compiler::is_color( 'token:theme-accent' ) );
check( 'global css: theme token emitted', str_contains( Css_Compiler::global_css( array( 'container_width' => '840px', 'tokens' => array( 'theme-accent' => '#ff0000' ) ) ), '--hxb-theme-accent:#ff0000' ) );

// --- Spacer / Divider ------------------------------------------------------------------------
$sp = new \HexaBuilder\Widgets\Free\Spacer();
check( 'spacer: valid size class', str_contains( $sp->render( $sp->sanitize( array( 'size' => 'xl' ) ), 'hxb-x' ), 'hxb-spacer--xl' ) );
check( 'spacer: invalid size falls back', str_contains( $sp->render( $sp->sanitize( array( 'size' => '"><script>' ) ), '' ), 'hxb-spacer--m' ) && ! str_contains( $sp->render( $sp->sanitize( array( 'size' => '"><script>' ) ), '' ), 'script' ) );
$dv = new \HexaBuilder\Widgets\Free\Divider();
$out = $dv->render( $dv->sanitize( array( 'line' => 'dotted', 'weight' => '4', 'width' => 'short', 'color' => 'primary', 'align' => 'right' ) ), 'hxb-d1' );
check( 'divider: classes', str_contains( $out, 'hxb-divider--dotted' ) && str_contains( $out, 'hxb-divider--w4' ) && str_contains( $out, 'hxb-divider--short' ) && str_contains( $out, 'hxb-divider--c-primary' ) && str_contains( $out, 'hxb-divider--a-right' ), $out );
$bad = $dv->render( $dv->sanitize( array( 'line' => 'x" onload="1', 'weight' => '99' ) ), '' );
check( 'divider: invalid values fall back to defaults', str_contains( $bad, 'hxb-divider--solid' ) && str_contains( $bad, 'hxb-divider--w1' ) && ! str_contains( $bad, 'onload' ), $bad );
check( 'registry: new widgets registered', isset( Registry::all()['hxb/image'], Registry::all()['hxb/spacer'], Registry::all()['hxb/divider'] ) );

// --- Stage 4: widget enable/disable ----------------------------------------------------------
check( 'clean_widget_id keeps slash', \HexaBuilder\Core\Settings::clean_widget_id( 'HXB/Image' ) === 'hxb/image' );
check( 'clean_widget_id strips junk', \HexaBuilder\Core\Settings::clean_widget_id( 'hxb/a"><script>' ) === 'hxb/ascript' );
$m = new ReflectionMethod( \HexaBuilder\Core\Settings::class, 'sanitize_disabled' );
$m->setAccessible( true );
check( 'sanitize_disabled dedupes and cleans', $m->invoke( null, array( 'hxb/image', 'hxb/image', '', 'hxb/Spacer' ) ) === array( 'hxb/image', 'hxb/spacer' ) );
check( 'sanitize_disabled handles non-array', $m->invoke( null, 'hxb/image' ) === array( 'hxb/image' ) );
check( 'PRO widgets listed on the Widgets screen, no pack names', count( \HexaBuilder\Admin\Widgets_Screen::pro_widgets() ) === 15 && isset( \HexaBuilder\Admin\Widgets_Screen::pro_widgets()['hexa/pricing'] ) );
check( 'defaults: no widgets disabled', \HexaBuilder\Core\Settings::defaults()['disabled_widgets'] === array() && ! array_key_exists( 'dev_screen', \HexaBuilder\Core\Settings::defaults() ) );

// --- Stage 5: licence states and guard ----------------------------------------------------------
if ( ! defined( 'DAY_IN_SECONDS' ) ) { define( 'DAY_IN_SECONDS', 86400 ); }
use HexaBuilder\Licensing\Feature_Gate;
use HexaBuilder\Licensing\Provider;
final class Fake_Provider implements Provider {
	public function __construct( private bool $lic, private ?int $exp, private array $packs = array( 'essentials' ) ) {}
	public function plan(): string { return $this->lic ? 'pro' : 'free'; }
	public function has_license(): bool { return $this->lic; }
	public function expires_at(): ?int { return $this->exp; }
	public function packs(): array { return $this->packs; }
}
final class Fake_Pro extends Widget_Base {
	public function id(): string { return 'test/pro'; }
	public function title(): string { return 'Pro'; }
	public function pack(): string { return 'essentials'; }
	public function fields(): array { return array( 'n' => array( 'type' => 'text', 'default' => '' ) ); }
	public function render( array $data, string $class ): string { return '<div class="' . esc_attr( $class ) . '">' . esc_html( $data['n'] ?? '' ) . '</div>'; }
}
Registry::register( new Fake_Pro() );
$NOW = 1800000000; $D = DAY_IN_SECONDS;
$st = function ( Provider $p ) use ( $NOW ) { Feature_Gate::set_provider( $p ); return Feature_Gate::status( $NOW )['state']; };
check( 'licence: none = free', $st( new Fake_Provider( false, null ) ) === 'free' );
check( 'licence: future expiry = active', $st( new Fake_Provider( true, $NOW + $D ) ) === 'active' );
check( 'licence: lifetime = active', $st( new Fake_Provider( true, null ) ) === 'active' );
check( 'licence: expired 1 day = grace', $st( new Fake_Provider( true, $NOW - $D ) ) === 'grace' );
check( 'licence: expired exactly 14 days = grace', $st( new Fake_Provider( true, $NOW - 14 * $D ) ) === 'grace' );
check( 'licence: expired 15 days = expired', $st( new Fake_Provider( true, $NOW - 15 * $D ) ) === 'expired' );

$can = function ( Provider $p ) use ( $NOW ) { Feature_Gate::set_provider( $p ); return Feature_Gate::can_edit_pack( 'essentials', $NOW ); };
check( 'gate: free widgets always editable', Feature_Gate::can_edit_pack( 'free', $NOW ) );
check( 'gate: active may edit pack in plan', $can( new Fake_Provider( true, $NOW + $D ) ) );
check( 'gate: grace may edit', $can( new Fake_Provider( true, $NOW - $D ) ) );
check( 'gate: expired may not edit', ! $can( new Fake_Provider( true, $NOW - 20 * $D ) ) );
check( 'gate: pack not in plan may not edit', ! $can( new Fake_Provider( true, $NOW + $D, array( 'forms' ) ) ) );
check( 'gate: free may not edit premium', ! $can( new Fake_Provider( false, null ) ) );
check( 'gate: unknown feature denied', ! Feature_Gate::can( 'something' ) );

// Add-on packs (API 1): licensed by the add-on through hexa_can_edit_pack, never by HexaBuilder's licence.
Feature_Gate::set_provider( new Fake_Provider( true, $NOW + $D, array( 'essentials', 'forms' ) ) );
check( 'addon gate: add-on pack locked without an answer', ! Feature_Gate::can_edit_pack( 'forms', $NOW ) );
$GLOBALS['t_filters']['hexa_can_edit_pack'] = array( static fn( $can, $pack ) => 'forms' === $pack ? true : $can );
check( 'addon gate: add-on unlocks its own pack', Feature_Gate::can_edit_pack( 'forms', $NOW ) );
check( 'addon gate: other add-on packs stay locked', ! Feature_Gate::can_edit_pack( 'woo', $NOW ) );
$GLOBALS['t_filters']['hexa_can_edit_pack'] = array( static fn() => 1 );
check( 'addon gate: only true counts', ! Feature_Gate::can_edit_pack( 'forms', $NOW ) );
$GLOBALS['t_filters']['hexa_can_edit_pack'] = array( static fn() => true );
Feature_Gate::set_provider( new Fake_Provider( false, null ) );
check( 'addon gate: filter cannot unlock essentials', ! Feature_Gate::can_edit_pack( 'essentials', $NOW ) );
$GLOBALS['t_filters']['hexa_can_edit_pack'] = array();
if ( ! function_exists( 'trailingslashit' ) ) { function trailingslashit( $s ) { return rtrim( (string) $s, '/\\' ) . '/'; } }
$aw = new class() extends Widget_Base {
	public function id(): string { return 'test/addon'; }
	public function title(): string { return 'Addon'; }
	public function fields(): array { return array(); }
	public function render( array $data, string $class ): string { return ''; }
	public function asset_base(): array { return array( 'dir' => '/x/addon/assets', 'url' => 'https://e.x/addon/assets/' ); }
};
check( 'assets: add-on base dir', '/x/addon/assets/form.css' === $aw->asset_path( 'form.css' ) );
check( 'assets: add-on base url', 'https://e.x/addon/assets/form.js' === $aw->asset_url( 'form.js' ) );
check( 'assets: no folders or traversal', '' === $aw->asset_path( '../secret.css' ) && '' === $aw->asset_url( 'a/b.js' ) && '' === $aw->asset_path( '.htaccess' ) );

// Widgets moved from PRO to Free in 1.9.0 (both builds).
require __DIR__ . '/free_widgets_190.inc.php';

// PRO build only: licence guard and Essentials widgets.
if ( is_file( __DIR__ . '/../src/Licensing/License_Guard.php' ) ) {
	require __DIR__ . '/pro_tests.inc.php';
} else {
	check( 'free build: no PRO widgets registered', ! Registry::get( 'hexa/pricing' ) && ! class_exists( 'HexaBuilder\\Widgets\\Pro\\Pricing_Table' ) );
	check( 'free build: the 7 widgets moved from PRO are registered', Registry::get( 'hexa/tabs' ) && Registry::get( 'hexa/accordion' ) && Registry::get( 'hexa/testimonial' ) && Registry::get( 'hexa/icon-box' ) && Registry::get( 'hexa/slider' ) && Registry::get( 'hexa/progress' ) && Registry::get( 'hexa/counter' ) );
}

// --- Free widgets added in 1.4.0 / 1.1.0: icon list, numbers, notice, quote.
$il = Registry::all()['hxb/icon-list'];
$h  = $il->render( $il->sanitize( array( 'items' => array( array( 'text' => '<b>A</b>&"' ), array( 'text' => '' ), array( 'text' => 'B', 'evil' => 'x' ) ), 'icon' => 'bogus' ) ), 'c' );
check( 'icon-list: empty items skipped, text escaped', substr_count( $h, '<li>' ) === 2 && strpos( $h, '<b>' ) === false );
check( 'icon-list: unknown icon falls back to default', strpos( $h, '<svg' ) !== false );
check( 'icon-list: empty renders nothing', $il->render( $il->sanitize( array( 'items' => array() ) ), 'c' ) === '' );
$st = Registry::all()['hxb/stats'];
$h  = $st->render( $st->sanitize( array( 'items' => array( array( 'number' => '5"><script>', 'label' => 'L' ) ), 'columns' => '9' ) ), 'c' );
check( 'stats: escaped and columns validated', strpos( $h, '<script>' ) === false && strpos( $h, '--hxb-stats-cols:3' ) !== false );
$nt = Registry::all()['hxb/notice'];
$h  = $nt->render( $nt->sanitize( array( 'type' => 'error', 'title' => 'T', 'text' => '<i>x</i>' ) ), 'c' );
check( 'notice: type class and escaping', strpos( $h, 'hxb-notice--error' ) !== false && strpos( $h, '<i>' ) === false );
check( 'notice: bad type falls back to info', strpos( $nt->render( $nt->sanitize( array( 'type' => 'x"y', 'title' => 'T' ) ), 'c' ), 'hxb-notice--info' ) !== false );
$qt = Registry::all()['hxb/quote'];
$h  = $qt->render( $qt->sanitize( array( 'text' => "Line1\nLine2 <b>", 'author' => 'Ann' ) ), 'c' );
check( 'quote: rich text, disallowed tags removed', strpos( $h, 'Line1' ) !== false && strpos( $h, '<b>' ) === false && strpos( $h, 'Ann' ) !== false && strpos( $h, 'hxb-quote__text' ) !== false );
check( 'quote: empty renders nothing', $qt->render( $qt->sanitize( array() ), 'c' ) === '' );
check( 'new free widgets have css files', ! array_filter( array( 'icon-list', 'stats', 'notice', 'quote' ), fn( $n ) => ! is_file( __DIR__ . "/../assets/widgets/$n.css" ) ) );

// --- 1.5.0: per-item icons, rich notice, image preview sample.
$h = $il->render( $il->sanitize( array( 'same_icon' => false, 'icon' => 'check', 'items' => array( array( 'text' => 'A', 'icon' => 'star' ), array( 'text' => 'B', 'icon' => '' ), array( 'text' => 'C', 'icon' => 'bogus' ) ) ) ), 'c' );
preg_match_all( '/<path d="([^"]+)"/', $h, $pm );
check( 'icon-list: own icon per item, empty/unknown fall back to default', count( $pm[1] ) === 3 && $pm[1][0] !== $pm[1][1] && $pm[1][1] === $pm[1][2], implode( '|', $pm[1] ) );
$h = $il->render( $il->sanitize( array( 'same_icon' => true, 'icon' => 'check', 'items' => array( array( 'text' => 'A', 'icon' => 'star' ), array( 'text' => 'B' ) ) ) ), 'c' );
preg_match_all( '/<path d="([^"]+)"/', $h, $pm );
check( 'icon-list: same icon for all ignores item icons', count( $pm[1] ) === 2 && $pm[1][0] === $pm[1][1] );
$h = $nt->render( $nt->sanitize( array( 'title' => 'T', 'text' => '<strong>x</strong><script>alert(1)</script>' ) ), 'c' );
check( 'notice: rich text kept, script removed', strpos( $h, '<strong>x</strong>' ) !== false && strpos( $h, '<script' ) === false );
$img = Registry::all()['hxb/image'];
check( 'image: editor preview shows a sample, front end shows nothing', strpos( $img->render( array(), 'hxb-preview' ), 'hxb-image--sample' ) !== false && $img->render( array(), 'hxb-n1' ) === '' );

// --- 1.6.0: advanced properties on widgets and containers.
$adv_w = array();
$adv = Tree::sanitize( array( 'root' => array( array( 'id' => 'c9', 'type' => 'container', 'props' => array( 'css_class' => 'my-box hxb-evil bad;x', 'html_id' => 'anchor-1', 'radius' => '8px', 'shadow' => 'md', 'opacity' => 50 ), 'children' => array(
	array( 'id' => 'w9', 'type' => 'widget', 'widget' => 'hxb/heading', 'data' => array( 'text' => 'Hi' ), 'props' => array( 'margin' => '0 auto', 'font_size' => '20px', 'hide_mobile' => true, 'display' => 'grid', 'css_class' => 'x"onload=1', 'html_id' => '9bad', 'border_color' => '#ff0000', 'border_width' => '2px' ), 'responsive' => array( 'mobile' => array( 'font_size' => '14px', 'hide_tablet' => true, 'css_class' => 'zz' ) ) ),
) ) ) ), $adv_w );
$cn = $adv['root'][0]; $wn = $cn['children'][0];
check( 'adv: container class tokens filtered', $cn['props']['css_class'] === 'my-box' );
check( 'adv: widget keeps only allowed props', isset( $wn['props']['margin'], $wn['props']['font_size'], $wn['props']['hide_mobile'] ) && ! isset( $wn['props']['display'] ) && ! isset( $wn['props']['html_id'] ) );
check( 'adv: widget class with quote rejected', ! isset( $wn['props']['css_class'] ) );
check( 'adv: responsive drops desktop-only keys', $wn['responsive']['mobile'] === array( 'font_size' => '14px' ) );
$html = Renderer::render( $adv );
check( 'adv: class and id rendered on container', str_contains( $html, 'class="hxb-c hxb-c9 my-box"' ) && str_contains( $html, 'id="anchor-1"' ), $html );
check( 'adv: widget root gets node class', str_contains( $html, 'hxb-w9' ) && str_contains( $html, 'hxb-w' ), $html );
$css = Css_Compiler::compile( $adv, array( 'tablet' => 1024, 'mobile' => 768 ) );
check( 'adv: container css', str_contains( $css, '.hxb-c9{border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,.15);opacity:0.5}' ), $css );
check( 'adv: widget css with extra specificity', str_contains( $css, '.hxb-w.hxb-w.hxb-w9{margin:0 auto;font-size:20px;border-width:2px;border-style:solid;border-color:#ff0000}' ), $css );
check( 'adv: hide on mobile media query', str_contains( $css, '@media (max-width:768px){.hxb-w.hxb-w.hxb-w9{display:none!important}}' ), $css );
check( 'adv: widget responsive css', str_contains( $css, '@media (max-width:768px){.hxb-w.hxb-w.hxb-w9{font-size:14px}}' ), $css );

$g2w = array();
// --- 1.6.2: per-device override keeps the rest of a shorthand group; anchors unique.
$g2 = Tree::sanitize( array( 'root' => array( array( 'id' => 'g1', 'type' => 'container', 'props' => array( 'border_width' => '3px', 'border_style' => 'dashed', 'html_id' => 'top' ), 'responsive' => array( 'tablet' => array( 'border_color' => '#00ff00' ) ), 'children' => array(
	array( 'id' => 'g2', 'type' => 'widget', 'widget' => 'hxb/heading', 'data' => array( 'text' => 'x' ), 'props' => array( 'html_id' => 'TOP' ) ),
) ) ) ), $g2w );
$css = Css_Compiler::compile( $g2, array( 'tablet' => 1024, 'mobile' => 768 ) );
check( 'group: tablet border colour keeps desktop width and style', str_contains( $css, '@media (max-width:1024px){.hxb-g1{border-width:3px;border-style:dashed;border-color:#00ff00}}' ), $css );
check( 'anchor: duplicate id removed', ! isset( $g2['root'][0]['children'][0]['props']['html_id'] ) && $g2['root'][0]['props']['html_id'] === 'top' );


// --- 1.7.0 / 1.4.0: container background, video links, gallery ids.
$bgw = array();
$bgp = Css_Compiler::sanitize_props( array( 'bg_image' => 'https://x.pl/wp-content/uploads/a.jpg', 'bg_grad_angle' => '400', 'overlay_opacity' => '55', 'bg_size' => 'cover' ), $bgw, 't' );
check( 'bg: valid image url kept, bad angle dropped', ( $bgp['bg_image'] ?? '' ) === 'https://x.pl/wp-content/uploads/a.jpg' && ! isset( $bgp['bg_grad_angle'] ) && 55 === $bgp['overlay_opacity'] );
foreach ( array( 'https://x.pl/a.jpg") ;}body{x', 'javascript:alert(1)//a.jpg', 'https://x.pl/a b.jpg', 'https://x.pl/a.svg', 'https://x.pl/a\\b.png' ) as $bad ) {
	$bgw = array();
	check( 'bg: rejected image url ' . $bad, array() === Css_Compiler::sanitize_props( array( 'bg_image' => $bad ), $bgw, 't' ) );
}
$dec = Css_Compiler::declarations( array( 'overlay_color' => '#000000' ) );
check( 'bg: overlay alone uses default strength, no image settings', str_contains( $dec, '#000000 50%' ) && ! str_contains( $dec, 'background-size' ) );
check( 'bg: gradient with one colour', str_contains( Css_Compiler::declarations( array( 'bg_grad_to' => '#ffffff' ) ), 'linear-gradient(180deg,transparent,#ffffff)' ) );

use HexaBuilder\Widgets\Free\Video;
use HexaBuilder\Widgets\Free\Gallery;
$yt = Video::parse( 'youtube', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10' );
check( 'video: youtube watch link -> nocookie embed', $yt && $yt['embed'] === 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0' );
check( 'video: youtu.be and shorts', Video::parse( 'youtube', 'https://youtu.be/dQw4w9WgXcQ' ) && Video::parse( 'youtube', 'https://youtube.com/shorts/dQw4w9WgXcQ?x=1' ) );
check( 'video: foreign host rejected', null === Video::parse( 'youtube', 'https://evil.com/watch?v=dQw4w9WgXcQ' ) && null === Video::parse( 'youtube', 'https://www.youtube.com.evil.com/embed/dQw4w9WgXcQ' ) );
$vm = Video::parse( 'vimeo', 'https://vimeo.com/76979871/abc123def0' );
check( 'video: vimeo with private hash, dnt', $vm && $vm['embed'] === 'https://player.vimeo.com/video/76979871?autoplay=1&dnt=1&h=abc123def0' );
check( 'video: source must match host', null === Video::parse( 'vimeo', 'https://youtu.be/dQw4w9WgXcQ' ) );
check( 'gallery: ids cleaned, deduped, ordered', Gallery::ids( '5, x,3,5,,-2,0' ) === array( 5, 3, 2 ) );


// --- 1.8.0 / 1.5.0: extension hooks, map links, rating options.
use HexaBuilder\Widgets\Free\Map;
use HexaBuilder\Widgets\Free\Rating;
$GLOBALS['t_filters']['hexa_node_extra'][] = fn( $extra, $raw ) => array( 'anim' => $raw['anim'] ?? null, 'id' => 'hijack', 'Bad-Key' => 1, 'x' => 2 );
$hw = array();
$ht = Tree::sanitize( array( 'version' => 2, 'root' => array( array( 'id' => 'c1', 'type' => 'container', 'anim' => 'z', 'children' => array() ) ) ), $hw );
check( 'hook node_extra: new keys added, existing never overwritten, bad keys dropped', 'c1' === $ht['root'][0]['id'] && 'z' === $ht['root'][0]['anim'] && 2 === $ht['root'][0]['x'] && ! isset( $ht['root'][0]['Bad-Key'] ) );
$GLOBALS['t_filters'] = array();
$m = Map::urls( array( 'provider' => 'osm', 'lat' => '52,2297', 'lon' => '21.0122', 'zoom' => '99' ) );
check( 'map: osm bbox and marker, zoom clamped', $m && str_starts_with( $m['embed'], 'https://www.openstreetmap.org/export/embed.html?bbox=' ) && str_contains( $m['embed'], 'marker=52.2297%2C21.0122' ) && str_contains( $m['page'], '#map=19/' ) );
check( 'map: bad coordinates rejected', null === Map::urls( array( 'lat' => '"><script>', 'lon' => '1' ) ) && null === Map::urls( array( 'lat' => '95', 'lon' => '1' ) ) );
$g = Map::urls( array( 'provider' => 'google', 'address' => 'Plac Defilad 1 "x"&y' ) );
check( 'map: google address encoded', $g && str_starts_with( $g['embed'], 'https://www.google.com/maps?q=Plac%20Defilad%201%20%22x%22%26y&' ) );
check( 'map: google needs an address', null === Map::urls( array( 'provider' => 'google', 'address' => ' ' ) ) );
$ro = array_keys( ( new Rating() )->fields()['value']['options'] );
check( 'rating: options keep descending order in JS (non-integer keys)', '5.0' === $ro[0] && '0.0' === end( $ro ) && 11 === count( $ro ) );

// --- Lucide icon set: field type "icon", rendering, old keys.
use HexaBuilder\Widgets\Icons;
use HexaBuilder\Widgets\Free\Icon as Icon_W;
check( 'icons: built-in and Lucide keys known, unknown rejected', Icons::has( 'star' ) && Icons::has( 'lucide:shopping-cart' ) && ! Icons::has( 'lucide:nope' ) && ! Icons::has( 'shopping-cart' ) && ! Icons::has( 'lucide:../x' ) );
$lsvg = Icons::svg( 'lucide:shopping-cart', 'a"b', 24 );
check( 'icons: Lucide svg markup, class escaped, no script', str_starts_with( $lsvg, '<svg class="a&quot;b"' ) && str_contains( $lsvg, '<circle' ) && ! str_contains( $lsvg, '<script' ) );
check( 'icons: stroke width validated', str_contains( Icons::svg( 'star', '', 40, '1.8' ), 'stroke-width="1.8"' ) && str_contains( Icons::svg( 'star', '', 40, '1" onload="x' ), 'stroke-width="2"' ) );
$iw = new Icon_W();
check( 'icon field: Lucide key kept, unknown falls back to default', 'lucide:phone' === $iw->sanitize( array( 'icon' => 'lucide:phone' ) )['icon'] && 'star' === $iw->sanitize( array( 'icon' => 'lucide:nope' ) )['icon'] );
check( 'icon widget renders a Lucide icon', str_contains( $iw->render( $iw->sanitize( array( 'icon' => 'lucide:phone' ) ), '' ), '<svg' ) );
if ( class_exists( 'HexaBuilder\\Widgets\\Free\\Icon_Box' ) ) {
	$ib = new \HexaBuilder\Widgets\Free\Icon_Box();
	check( 'icon box: old "none" value becomes empty, old keys still render', '' === $ib->sanitize( array( 'icon' => 'none' ) )['icon'] && str_contains( $ib->render( array( 'icon' => 'gift', 'title' => 'T' ), '' ), 'stroke-width="1.8"' ) && ! str_contains( $ib->render( array( 'icon' => '', 'title' => 'T' ), '' ), '<svg' ) );
}

echo "\nPassed: {$GLOBALS['t_pass']}  Failed: {$GLOBALS['t_fail']}\n";
exit( $GLOBALS['t_fail'] ? 1 : 0 );
