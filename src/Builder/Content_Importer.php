<?php
namespace HexaBuilder\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Converts existing post content (block editor or classic HTML) into a builder tree,
 * so a page that already has content opens in the builder with that content in place.
 *
 * Mapping: headings -> Heading, buttons -> Button, group/columns/column -> containers,
 * everything else (paragraphs, quotes, lists, images, tables, shortcodes...) -> Text widgets
 * (consecutive blocks are merged into one Text widget). Nothing is saved here.
 */
final class Content_Importer {

	/**
	 * @param string $content Raw post_content.
	 * @return array{tree:array<string,mixed>,warnings:array<int,string>,count:int}
	 */
	public static function import( string $content ): array {
		$content = trim( $content );
		if ( '' === $content ) {
			return array( 'tree' => array( 'version' => Tree::VERSION, 'root' => array() ), 'warnings' => array(), 'count' => 0 );
		}

		$blocks = function_exists( 'parse_blocks' ) ? parse_blocks( $content ) : array();
		// Classic (non-block) content is a single "freeform" block: split it by top-level HTML elements.
		if ( 1 === count( $blocks ) && empty( $blocks[0]['blockName'] ) ) {
			$blocks = self::classic_to_blocks( (string) $blocks[0]['innerHTML'] );
		}

		$children = self::convert_list( $blocks );
		if ( ! $children ) {
			return array( 'tree' => array( 'version' => Tree::VERSION, 'root' => array() ), 'warnings' => array(), 'count' => 0 );
		}

		$root = array(
			self::container(
				array(
					'tag'       => 'section',
					'display'   => 'flex',
					'direction' => 'column',
					'gap'       => 'token:gap-m',
					'padding'   => '48px 20px',
					'max_width' => 'contained',
				),
				$children
			),
		);

		$warnings = array();
		$tree     = Tree::sanitize( array( 'version' => Tree::VERSION, 'root' => $root ), $warnings );
		$count    = self::count_widgets( (array) $tree['root'] );

		return array( 'tree' => $tree, 'warnings' => $warnings, 'count' => $count );
	}

	/**
	 * @param array<int,array<string,mixed>> $blocks Parsed blocks.
	 * @return array<int,array<string,mixed>> Builder nodes.
	 */
	private static function convert_list( array $blocks ): array {
		$nodes = array();
		$html  = '';

		$flush = static function () use ( &$nodes, &$html ): void {
			if ( '' !== trim( $html ) ) {
				$nodes[] = self::widget( 'hxb/text', array( 'content' => trim( $html ) ) );
			}
			$html = '';
		};

		foreach ( $blocks as $block ) {
			$name = (string) ( $block['blockName'] ?? '' );
			$attr = is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();
			$inner = (string) ( $block['innerHTML'] ?? '' );

			if ( '' === $name ) {
				$html .= self::autop_if_needed( $inner );
				continue;
			}

			switch ( $name ) {
				case 'hxb/raw':
					$html .= "\n" . $inner;
					break;

				case 'core/heading':
					$flush();
					$text = trim( html_entity_decode( wp_strip_all_tags( $inner ), ENT_QUOTES, 'UTF-8' ) );
					if ( '' !== $text ) {
						$align = in_array( $attr['textAlign'] ?? '', array( 'center', 'right' ), true ) ? $attr['textAlign'] : 'left';
						$nodes[] = self::widget(
							'hxb/heading',
							array(
								'text'  => $text,
								'tag'   => 'h' . max( 1, min( 6, (int) ( $attr['level'] ?? 2 ) ) ),
								'align' => $align,
							)
						);
					}
					break;

				case 'core/image':
					$img_id = absint( $attr['id'] ?? 0 );
					if ( $img_id > 0 && function_exists( 'wp_attachment_is_image' ) && wp_attachment_is_image( $img_id ) ) {
						$flush();
						$alt  = preg_match( '/<img[^>]*\balt=["\']([^"\']*)["\']/i', $inner, $m ) ? html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) : '';
						$link = preg_match( '/<a[^>]*\bhref=["\']([^"\']*)["\']/i', $inner, $m ) ? html_entity_decode( $m[1] ) : '';
						$size = in_array( $attr['sizeSlug'] ?? 'large', array( 'thumbnail', 'medium', 'large', 'full' ), true ) ? $attr['sizeSlug'] : 'large';
						$nodes[] = self::widget(
							'hxb/image',
							array(
								'image' => (string) $img_id,
								'size'  => $size,
								'alt'   => $alt,
								'url'   => $link,
								'align' => in_array( $attr['align'] ?? '', array( 'center', 'right' ), true ) ? $attr['align'] : 'left',
							)
						);
						break;
					}
					$html .= "\n" . self::render( $block );
					break;

				case 'core/buttons':
					$flush();
					$row = array();
					foreach ( (array) ( $block['innerBlocks'] ?? array() ) as $btn ) {
						$b_html = (string) ( $btn['innerHTML'] ?? '' );
						$text   = trim( html_entity_decode( wp_strip_all_tags( $b_html ), ENT_QUOTES, 'UTF-8' ) );
						$url    = preg_match( '/href=["\']([^"\']*)["\']/i', $b_html, $m ) ? html_entity_decode( $m[1] ) : '';
						if ( '' !== $text ) {
							$row[] = self::widget( 'hxb/button', array( 'text' => $text, 'url' => $url, 'style' => 'primary' ) );
						}
					}
					$nodes = array_merge( $nodes, $row );
					break;

				case 'core/group':
				case 'core/column':
				case 'core/columns':
					$flush();
					$kids = self::convert_list( (array) ( $block['innerBlocks'] ?? array() ) );
					if ( $kids ) {
						$is_cols = 'core/columns' === $name;
						$props   = $is_cols
							? array( 'display' => 'flex', 'direction' => 'row', 'wrap' => true, 'gap' => 'token:gap-m' )
							: array( 'display' => 'flex', 'direction' => 'column', 'gap' => 'token:gap-s' );
						if ( 'core/column' === $name ) {
							$props += array( 'grow' => 1, 'basis' => '280px' );
						}
						$nodes[] = self::container( $props, $kids );
					}
					break;

				default:
					// Anything else keeps its rendered HTML (images, quotes, lists, tables, shortcodes...).
					$html .= "\n" . self::render( $block );
			}
		}
		$flush();
		return $nodes;
	}

	/** @param array<string,mixed> $block Parsed block. */
	private static function render( array $block ): string {
		if ( function_exists( 'render_block' ) ) {
			return (string) render_block( $block );
		}
		return (string) ( $block['innerHTML'] ?? '' );
	}

	private static function autop_if_needed( string $html ): string {
		return '' === trim( $html ) ? '' : "\n" . $html;
	}

	/**
	 * Split classic HTML into pseudo-blocks: headings become core/heading, the rest core/freeform runs.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private static function classic_to_blocks( string $html ): array {
		$html = function_exists( 'wpautop' ) ? wpautop( $html ) : $html;
		if ( ! class_exists( '\DOMDocument' ) ) {
			return array( array( 'blockName' => null, 'attrs' => array(), 'innerHTML' => $html, 'innerBlocks' => array() ) );
		}
		$doc  = new \DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="UTF-8"><div id="hxb-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		$root   = $doc->getElementById( 'hxb-root' );
		$blocks = array();
		$run    = '';
		$push   = static function () use ( &$blocks, &$run ): void {
			if ( '' !== trim( $run ) ) {
				$blocks[] = array( 'blockName' => 'hxb/raw', 'attrs' => array(), 'innerHTML' => $run, 'innerBlocks' => array() );
			}
			$run = '';
		};
		if ( $root ) {
			foreach ( iterator_to_array( $root->childNodes ) as $node ) {
				$xml = (string) $doc->saveHTML( $node );
				if ( $node instanceof \DOMElement && 1 === preg_match( '/^h([1-6])$/i', $node->nodeName, $m ) ) {
					$push();
					$blocks[] = array( 'blockName' => 'core/heading', 'attrs' => array( 'level' => (int) $m[1] ), 'innerHTML' => $xml, 'innerBlocks' => array() );
				} else {
					$run .= $xml;
				}
			}
		}
		$push();
		return $blocks;
	}

	/**
	 * @param array<string,mixed>            $props    Container props.
	 * @param array<int,array<string,mixed>> $children Child nodes.
	 * @return array<string,mixed>
	 */
	private static function container( array $props, array $children ): array {
		return array( 'id' => self::id(), 'type' => 'container', 'props' => $props, 'children' => $children );
	}

	/**
	 * @param array<string,mixed> $data Widget data.
	 * @return array<string,mixed>
	 */
	private static function widget( string $widget, array $data ): array {
		return array( 'id' => self::id(), 'type' => 'widget', 'widget' => $widget, 'data' => $data );
	}

	private static function id(): string {
		return 'n_' . bin2hex( random_bytes( 4 ) );
	}

	/** @param array<int,array<string,mixed>> $nodes Nodes. */
	private static function count_widgets( array $nodes ): int {
		$n = 0;
		Css_Compiler::walk(
			$nodes,
			static function ( array $node ) use ( &$n ): void {
				if ( 'widget' === ( $node['type'] ?? '' ) ) {
					++$n;
				}
			}
		);
		return $n;
	}
}
