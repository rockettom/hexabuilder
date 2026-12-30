<?php
namespace HexaBuilder\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * What every widget is for, in one or two sentences, and which similar widget to choose instead.
 */
final class Widget_Help {

	/** @return array<string,string> Widget ID => description, also of the PRO widgets (listed on the Widgets screen of the free version). */
	private static function texts(): array {
		return array(
			'hxb/heading'         => __( 'The title of a page or a section, with a choice of level from H1.', 'hexabuilder' ),
			'hxb/text'            => __( 'Ordinary text with formatting, lists and links.', 'hexabuilder' ),
			'hxb/button'          => __( 'A button with a link, for example "Order" or "Write to us".', 'hexabuilder' ),
			'hxb/image'           => __( 'A single photo or graphic, with or without a link.', 'hexabuilder' ),
			'hxb/icon'            => __( 'One icon from the library, with or without a link.', 'hexabuilder' ),
			'hxb/icon-list'       => __( 'A list with an icon at every item, for example what an offer includes.', 'hexabuilder' ),
			'hxb/divider'         => __( 'A horizontal line that separates parts of a page.', 'hexabuilder' ),
			'hxb/spacer'          => __( 'Empty space of a chosen height.', 'hexabuilder' ),
			'hxb/connector'       => __( 'An arrow or a line that joins two elements of the page, for example steps that follow each other.', 'hexabuilder' ),
			'hxb/brace'           => __( 'A brace that gathers several neighbouring elements and gives them one caption.', 'hexabuilder' ),
			'hxb/shortcode'       => __( 'Content of another plugin, inserted with its shortcode.', 'hexabuilder' ),
			'hxb/html'            => __( 'A place for your own HTML code, for example from an outside service.', 'hexabuilder' ),
			'hxb/gallery'         => __( 'A grid of photos that open larger after a click.', 'hexabuilder' ),
			'hxb/carousel'        => __( 'Photos that scroll sideways, several at a time.', 'hexabuilder' ),
			'hxb/video'           => __( 'A film from YouTube, Vimeo or a file, with a cover of your own.', 'hexabuilder' ),
			'hxb/map'             => __( 'A map with an address marked on it.', 'hexabuilder' ),
			'hxb/dimensions'      => __( 'A photo with dimension lines drawn on it. Good for furniture, windows and plots of land.', 'hexabuilder' ),
			'hxb/split-image'     => __( 'One photo divided into several equal or stepped parts.', 'hexabuilder' ),
			'hxb/paper-photo'     => __( 'A photo that looks like a print stuck on with tape.', 'hexabuilder' ),
			'hxb/layers'          => __( 'Layers of a product that move apart to show what it is made of.', 'hexabuilder' ),
			'hxb/photo-letters'   => __( 'A word in which every letter is cut out of a different photo.', 'hexabuilder' ),
			'hxb/text-wrap'       => __( 'Text that flows around the shape in a picture, not around its rectangle.', 'hexabuilder' ),
			'hxb/stats'           => __( 'The most important numbers side by side, each with a caption.', 'hexabuilder' ),
			'hxb/notice'          => __( 'A highlighted piece of information, a warning or a confirmation.', 'hexabuilder' ),
			'hxb/quote'           => __( 'A quotation signed by its author.', 'hexabuilder' ),
			'hxb/rating'          => __( 'Stars with a score and a caption, for example 4.8 out of 5.', 'hexabuilder' ),
			'hxb/stamp'           => __( 'A round stamp with text along the edge, for example "5-year guarantee".', 'hexabuilder' ),
			'hxb/path'            => __( 'Stages placed along a winding road.', 'hexabuilder' ),
			'hxb/trait-scale'     => __( 'Scales between two traits, for example mild and hot.', 'hexabuilder' ),
			'hxb/leaflet'         => __( 'A leaflet that visitors unfold like a paper one. Its panels can hold any elements.', 'hexabuilder' ),
			'hxb/envelope'        => __( 'An envelope that opens and shows cards. Good for invitations and wishes.', 'hexabuilder' ),
			'hxb/metro'           => __( 'Stages shown as a metro line, with interchanges and branches.', 'hexabuilder' ),
			'hxb/social'          => __( 'Icons with links to your social media profiles.', 'hexabuilder' ),
			'hxb/toc'             => __( 'A list of the headings of the page, with links to them.', 'hexabuilder' ),
			'hxb/image-box'       => __( 'A photo, a heading and text in one element. Good for services and past work.', 'hexabuilder' ),
			'hxb/breadcrumbs'     => __( 'The path from the home page to the current one. It helps visitors and search engines.', 'hexabuilder' ),
			'hexa/slider'         => __( 'Large slides with a photo, text and a button.', 'hexabuilder' ),
			'hexa/accordion'      => __( 'Questions and answers that unfold after a click. Good for an FAQ and longer descriptions.', 'hexabuilder' ),
			'hexa/tabs'           => __( 'Several pieces of content in one place, switched with tabs.', 'hexabuilder' ),
			'hexa/testimonial'    => __( 'What a customer says, with a photo, a role and a rating.', 'hexabuilder' ),
			'hexa/icon-box'       => __( 'An icon, a heading and a short text. Good for advantages and services.', 'hexabuilder' ),
			'hexa/progress'       => __( 'Bars that show progress or a level, in per cent.', 'hexabuilder' ),
			'hexa/counter'        => __( 'Numbers that count up to a value when they appear on the screen.', 'hexabuilder' ),
			'hexa/before-after'   => __( 'Two photos with a handle that uncovers the state before and after.', 'hexabuilder' ),
			'hexa/hotspots'       => __( 'Markers on a photo that show a description after a click.', 'hexabuilder' ),
			'hexa/logos'          => __( 'Logos of customers or partners in a grid or a strip.', 'hexabuilder' ),
			'hexa/pricing'        => __( 'A card of a plan with a price, a list of features and a button.', 'hexabuilder' ),
			'hexa/price-switch'   => __( 'A switch of the prices in the plans, for example monthly and yearly.', 'hexabuilder' ),
			'hexa/team'           => __( 'A person from the team: photo, job, description and links.', 'hexabuilder' ),
			'hexa/timeline'       => __( 'Events along a line of time, for example the history of a company.', 'hexabuilder' ),
			'hexa/table'          => __( 'A table with data that can be sorted.', 'hexabuilder' ),
			'hexa/compare'        => __( 'Plans or products compared feature by feature.', 'hexabuilder' ),
			'hexa/steps'          => __( 'Numbered steps, for example how an order goes.', 'hexabuilder' ),
			'hexa/countdown'      => __( 'Counts down to a date or from the first visit, for example to the end of a promotion.', 'hexabuilder' ),
			'hexa/switcher'       => __( 'Two buttons that show one of two elements.', 'hexabuilder' ),
			'hexa/show-more'      => __( 'A longer text cut to a few lines, with a button that unfolds it.', 'hexabuilder' ),
			'hexa/posts-grid'     => __( 'The newest posts as cards, with a filter of categories.', 'hexabuilder' ),
			'hexa/search'         => __( 'A search box for the site.', 'hexabuilder' ),
			'hexa/post-content'   => __( 'The place where a post template shows the content of the post.', 'hexabuilder' ),
			'hexa/global'         => __( 'An element saved once and used on many pages. A change works everywhere.', 'hexabuilder' ),
		);
	}

	/** @return array<string,string> Widget ID => when to choose another widget (of HexaAddOns). */
	private static function similar(): array {
		return array(
			'hxb/gallery'      => __( 'Choose "Filtered gallery" of HexaAddOns when the photos have categories to filter by.', 'hexabuilder' ),
			'hxb/map'          => __( 'Choose "Map with pins" of HexaAddOns when there are several places to mark.', 'hexabuilder' ),
			'hxb/carousel'     => __( 'Turn on the module "Carousel" of HexaAddOns to scroll any elements, not only photos.', 'hexabuilder' ),
			'hxb/heading'      => __( 'Choose "Animated headline" of HexaAddOns when words of the title should change.', 'hexabuilder' ),
			'hexa/testimonial' => __( 'Choose "Google reviews" or "Own reviews" of HexaAddOns when reviews should add themselves.', 'hexabuilder' ),
			'hexa/search'      => __( 'Choose "Live search" of HexaAddOns when results should appear while typing.', 'hexabuilder' ),
			'hexa/table'       => __( 'Choose "Table from a sheet" of HexaAddOns when the data are in a CSV file or in Google Sheets.', 'hexabuilder' ),
			'hexa/posts-grid'  => __( 'Choose "Loop" of HexaAddOns to design the card of a post yourself.', 'hexabuilder' ),
		);
	}

	/** Description by ID, also of a widget that is not installed. */
	public static function by_id( string $id ): string {
		return self::texts()[ $id ] ?? '';
	}

	public static function text( Widget_Base $widget ): string {
		/**
		 * What a widget is for (plain text, shown behind "?" on the Widgets screen).
		 *
		 * @param string      $text   Description.
		 * @param Widget_Base $widget Widget.
		 */
		return (string) apply_filters( 'hexa_widget_help', self::by_id( $widget->id() ), $widget );
	}

	public static function similar_to( string $id ): string {
		return self::similar()[ $id ] ?? '';
	}

	/** @return string[] Names of the settings of a widget; for lists also those of one item. */
	public static function options( Widget_Base $widget ): array {
		$out = array();
		foreach ( $widget->fields() as $field ) {
			$label = trim( (string) ( $field['label'] ?? '' ) );
			if ( '' === $label ) {
				continue;
			}
			$inner = array();
			foreach ( (array) ( $field['item_fields'] ?? array() ) as $item ) {
				$inner[] = trim( (string) ( $item['label'] ?? '' ) );
			}
			$inner = array_filter( array_unique( $inner ) );
			$out[] = $label . ( $inner ? ': ' . implode( ', ', $inner ) : '' );
		}
		return array_values( array_unique( $out ) );
	}
}
