<?php
namespace HexaBuilder\Widgets\Free;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Widgets\Widget_Base;

/**
 * Video from YouTube, Vimeo or the media library.
 *
 * YouTube and Vimeo are shown as a cover with a play button: nothing is loaded from those services
 * until the visitor clicks (no requests, no cookies, a fast page). YouTube uses the privacy-enhanced
 * youtube-nocookie.com player, Vimeo the "do not track" option. The cover image comes from this site's
 * media library - the service's own thumbnail is not used, because loading it would contact the service.
 */
final class Video extends Widget_Base {

	private const RATIOS = array( '16x9', '4x3', '1x1', '9x16' );

	public function id(): string {
		return 'hxb/video';
	}

	public function title(): string {
		return __( 'Video', 'hexabuilder' );
	}

	public function assets(): array {
		return array( 'css' => 'video.css', 'js' => 'video.js' );
	}

	public function fields(): array {
		return array(
			'source' => array(
				'type'    => 'select',
				'label'   => __( 'Source', 'hexabuilder' ),
				'default' => 'youtube',
				'options' => array(
					'youtube' => 'YouTube',
					'vimeo'   => 'Vimeo',
					'file'    => __( 'Media library', 'hexabuilder' ),
				),
			),
			'url'    => array(
				'type'    => 'url',
				'label'   => __( 'Video link', 'hexabuilder' ),
				'default' => '',
				'show_if' => array( 'source' => array( 'youtube', 'vimeo' ) ),
			),
			'file'   => array(
				'type'    => 'image',
				'library' => 'video',
				'label'   => __( 'Video file', 'hexabuilder' ),
				'default' => '',
				'show_if' => array( 'source' => 'file' ),
			),
			'poster' => array(
				'type'    => 'image',
				'label'   => __( 'Cover image (optional)', 'hexabuilder' ),
				'default' => '',
			),
			'title'  => array(
				'type'    => 'text',
				'label'   => __( 'Title (shown on the cover and read by screen readers)', 'hexabuilder' ),
				'default' => '',
			),
			'ratio'  => array(
				'type'    => 'select',
				'label'   => __( 'Shape', 'hexabuilder' ),
				'default' => '16x9',
				'options' => array(
					'16x9' => '16:9',
					'4x3'  => '4:3',
					'1x1'  => '1:1',
					'9x16' => __( '9:16 (vertical)', 'hexabuilder' ),
				),
			),
		);
	}

	public function sanitize( array $data ): array {
		$clean = parent::sanitize( $data );
		foreach ( array( 'file', 'poster' ) as $key ) {
			$id            = absint( $clean[ $key ] );
			$clean[ $key ] = $id > 0 ? (string) $id : '';
		}
		return $clean;
	}

	/**
	 * Player address and public page for a YouTube/Vimeo link, or null when the link is not recognised.
	 *
	 * @return array{embed:string,page:string}|null
	 */
	public static function parse( string $source, string $url ): ?array {
		if ( 'youtube' === $source && preg_match( '#^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&\#/].*)?$#', $url, $m ) ) {
			return array(
				'embed' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0',
				'page'  => 'https://www.youtube.com/watch?v=' . $m[1],
			);
		}
		if ( 'vimeo' === $source && preg_match( '#^https?://(?:www\.)?(?:vimeo\.com/|player\.vimeo\.com/video/)(\d{1,12})(?:/([0-9a-f]{6,20}))?(?:[?\#/].*)?$#', $url, $m ) ) {
			$hash = isset( $m[2] ) && '' !== $m[2] ? '&h=' . $m[2] : '';
			return array(
				'embed' => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1' . $hash,
				'page'  => 'https://vimeo.com/' . $m[1] . ( '' !== $hash ? '/' . $m[2] : '' ),
			);
		}
		return null;
	}

	private function placeholder( string $ratio ): string {
		return '<div class="hxb-w hxb-video hxb-video--' . esc_attr( $ratio ) . ' hxb-video--empty"><span class="hxb-video__facade"><span class="hxb-video__play" aria-hidden="true"></span><span class="hxb-video__title">' . esc_html__( 'Paste a YouTube or Vimeo link, or choose a video file', 'hexabuilder' ) . '</span></span></div>';
	}

	public function render( array $data, string $class ): string {
		$source = (string) ( $data['source'] ?? 'youtube' );
		$ratio  = in_array( $data['ratio'] ?? '', self::RATIOS, true ) ? $data['ratio'] : '16x9';
		$title  = (string) ( $data['title'] ?? '' );
		$poster = absint( $data['poster'] ?? 0 );
		$poster = ( $poster > 0 && wp_attachment_is_image( $poster ) ) ? $poster : 0;
		$wrap   = esc_attr( $this->classes( 'hxb-w', 'hxb-video', 'hxb-video--' . $ratio, $class ) );
		$empty  = 'hxb-preview' === $class ? $this->placeholder( $ratio ) : '';

		if ( 'file' === $source ) {
			$id  = absint( $data['file'] ?? 0 );
			$src = ( $id > 0 && 0 === strpos( (string) get_post_mime_type( $id ), 'video/' ) ) ? wp_get_attachment_url( $id ) : '';
			if ( ! $src ) {
				return $empty;
			}
			return sprintf(
				'<div class="%s"><video controls preload="none" playsinline src="%s"%s%s></video></div>',
				$wrap,
				esc_url( $src ),
				$poster ? ' poster="' . esc_url( (string) wp_get_attachment_image_url( $poster, 'large' ) ) . '"' : '',
				'' !== $title ? ' aria-label="' . esc_attr( $title ) . '"' : ''
			);
		}

		$video = self::parse( $source, (string) ( $data['url'] ?? '' ) );
		if ( ! $video ) {
			return $empty;
		}
		$label = '' !== $title
			/* translators: %s: video title */
			? sprintf( __( 'Play video: %s', 'hexabuilder' ), $title )
			: __( 'Play video', 'hexabuilder' );
		$cover = $poster ? wp_get_attachment_image( $poster, 'large', false, array( 'class' => 'hxb-video__img', 'alt' => '', 'loading' => 'lazy' ) ) : '';

		return sprintf(
			'<div class="%1$s"><a class="hxb-video__facade" href="%2$s" data-hxb-embed="%3$s" data-hxb-title="%4$s" aria-label="%5$s">%6$s<span class="hxb-video__play" aria-hidden="true"></span>%7$s</a></div>',
			$wrap,
			esc_url( $video['page'] ),
			esc_url( $video['embed'] ),
			esc_attr( '' !== $title ? $title : $label ),
			esc_attr( $label ),
			$cover, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
			'' !== $title && ! $poster ? '<span class="hxb-video__title">' . esc_html( $title ) . '</span>' : ''
		);
	}
}
