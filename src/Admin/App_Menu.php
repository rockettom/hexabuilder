<?php
namespace HexaBuilder\Admin;

defined( 'ABSPATH' ) || exit;

use HexaBuilder\Builder\Gutenberg_Bridge;
use HexaBuilder\Builder\Storage;
use HexaBuilder\Core\Settings;

/**
 * One "HexaApp" for all HexaApp plugins: a short item in the menu on the left and a big menu under the icon in the top bar.
 *
 * The plugins keep registering their own screens, so addresses, rights and Freemius work as before; only what is shown is
 * put together here, right before WordPress prints the menu. A plugin adds its part of the big menu with the filter
 * "hexa_app_menu"; one that does not know that filter yet is listed on the left with everything it has.
 */
final class App_Menu {

	private const PARENT = 'hexa-settings';

	/** Plugin => slug of its own menu item. */
	private const TOPS = array(
		'hexabuilder' => 'hexa-settings',
		'hexathemes'  => 'hexathemes',
		'hexaaddons'  => 'hexa-addons',
	);

	private const NAMES = array(
		'hexabuilder' => 'HexaBuilder',
		'hexathemes'  => 'HexaThemes',
		'hexaaddons'  => 'HexaAddOns',
	);

	/** @var array<string,array<string,mixed>>|null */
	private static ?array $memo = null;

	/** Item of the left menu that is open now. */
	private static string $current = '';

	public static function init(): void {
		add_action( 'admin_bar_menu', array( self::class, 'bar' ), 75 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'wp_footer', array( self::class, 'panel' ), 5 );
		add_action( 'admin_footer', array( self::class, 'panel' ), 5 );
		if ( is_admin() ) {
			add_filter( 'custom_menu_order', array( self::class, 'let_in' ) );
			add_filter( 'parent_file', array( self::class, 'left' ), PHP_INT_MAX );
			add_filter( 'submenu_file', array( self::class, 'left_current' ), PHP_INT_MAX, 2 );
		}
	}

	// ---- What is in the menu ----

	/** @return array<string,mixed> */
	private static function item( string $label, string $url, array $more = array() ): array {
		return array_merge( array( 'label' => $label, 'url' => $url, 'cap' => Menu::CAP, 'icon' => '', 'badge' => 0, 'words' => '', 'left' => false, 'found' => false ), $more );
	}

	/**
	 * Columns of the big menu that the current user may see.
	 *
	 * @return array<string,array{label:string,sections:array<string,array{label:string,items:array<string,array<string,mixed>>}>}>
	 */
	public static function columns(): array {
		if ( null !== self::$memo ) {
			return self::$memo;
		}
		$items = array(
			'start'    => self::item( __( 'Start', 'hexabuilder' ), Start_Screen::url(), array( 'left' => true ) ),
			'widgets'  => self::item( __( 'Widgets', 'hexabuilder' ), admin_url( 'admin.php?page=hexa-widgets' ), array( 'left' => true ) ),
			'brand'    => self::item( __( 'Logo and colours', 'hexabuilder' ), Site_Screen::url( 'brand' ), array( 'words' => __( 'palette, brand', 'hexabuilder' ) ) ),
			'fonts'    => self::item( __( 'Fonts', 'hexabuilder' ), Site_Screen::url( 'fonts' ), array( 'words' => __( 'typography, typeface', 'hexabuilder' ) ) ),
			'header'   => self::item( __( 'Header', 'hexabuilder' ), Site_Screen::url( 'header' ), array( 'words' => __( 'menu, navigation', 'hexabuilder' ) ) ),
			'footer'   => self::item( __( 'Footer', 'hexabuilder' ), Site_Screen::url( 'footer' ) ),
			'contact'  => self::item( __( 'Texts and contact', 'hexabuilder' ), Site_Screen::url( 'contact' ), array( 'words' => __( 'company, phone, e-mail, address, terms, privacy', 'hexabuilder' ) ) ),
			'settings' => self::item( __( 'Settings', 'hexabuilder' ), admin_url( 'admin.php?page=hexa-settings' ), array( 'left' => true, 'words' => __( 'width, breakpoints, CSS, theme', 'hexabuilder' ) ) ),
		);
		$columns = array(
			'hexabuilder' => array( 'label' => 'HexaBuilder', 'sections' => array( '' => array( 'label' => '', 'items' => $items ) ) ),
			'hexathemes'  => array( 'label' => 'HexaThemes', 'sections' => array() ),
			'templates'   => array( 'label' => __( 'Templates', 'hexabuilder' ), 'sections' => array() ),
			'hexaaddons'  => array( 'label' => 'HexaAddOns', 'sections' => array() ),
		);
		/**
		 * The menu under the HexaApp icon: hexabuilder, hexathemes, templates and hexaaddons, each with sections
		 * ( key => label, items ). Item: label, url, cap, icon (inline SVG, optional), badge (number), words (more words
		 * the search finds it by), left (also in the menu on the left), found (shown only when searched for).
		 *
		 * @param array<string,array<string,mixed>> $columns Columns.
		 */
		$all = apply_filters( 'hexa_app_menu', $columns );
		$out = array();
		foreach ( is_array( $all ) ? $all : $columns as $key => $column ) {
			$sections = array();
			foreach ( (array) ( $column['sections'] ?? array() ) as $id => $section ) {
				$kept = array();
				foreach ( (array) ( $section['items'] ?? array() ) as $name => $item ) {
					$item = array_merge( self::item( '', '' ), (array) $item );
					if ( '' !== $item['label'] && '' !== $item['url'] && current_user_can( (string) $item['cap'] ) ) {
						$kept[ (string) $name ] = $item;
					}
				}
				if ( $kept ) {
					$sections[ (string) $id ] = array( 'label' => (string) ( $section['label'] ?? '' ), 'items' => $kept );
				}
			}
			if ( $sections ) {
				$out[ (string) $key ] = array( 'label' => (string) ( $column['label'] ?? '' ), 'sections' => $sections );
			}
		}
		self::$memo = $out;
		return $out;
	}

	// ---- The menu on the left ----

	/**
	 * Lists of content types under our menu items (quizzes, bookings, cards ...) have their own rights, but WordPress also
	 * asks for the right to the menu item above them, so an editor could not open any. This filter runs after WordPress has
	 * worked out what may be shown and right before that question; the list itself still checks the rights to its type.
	 *
	 * @param mixed $order Not used, returned as it is.
	 * @return mixed
	 */
	public static function let_in( $order ) {
		global $menu, $plugin_page, $pagenow;
		if ( is_array( $menu ) && ! isset( $plugin_page ) && in_array( $pagenow, array( 'edit.php', 'post.php', 'post-new.php', 'edit-tags.php', 'term.php' ), true ) ) {
			foreach ( $menu as $at => $entry ) {
				if ( in_array( str_replace( 'toplevel_page_', '', (string) ( $entry[5] ?? '' ) ), self::TOPS, true ) ) {
					$menu[ $at ][1] = 'read'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- only our own entry.
				}
			}
		}
		return $order;
	}

	/**
	 * Put the separate menus of the plugins together. WordPress has already checked the rights to every screen, and every
	 * item gets a full address, so the screens themselves are not touched.
	 *
	 * @param mixed $file Open menu item.
	 * @return mixed
	 */
	public static function left( $file ) {
		global $menu, $submenu, $plugin_page, $typenow, $pagenow;
		if ( is_network_admin() || is_user_admin() || ! is_array( $menu ) ) {
			return $file;
		}
		$found = array(); // Plugin => position in $menu. Somebody else may have removed the item: then it stays hidden.
		foreach ( $menu as $position => $entry ) {
			$plugin = array_search( str_replace( 'toplevel_page_', '', (string) ( $entry[5] ?? '' ) ), self::TOPS, true );
			if ( false !== $plugin ) {
				$found[ $plugin ] = $position;
			}
		}
		if ( ! $found ) {
			return $file;
		}
		$found   = array_replace( array_intersect_key( self::TOPS, $found ), $found );
		$columns = self::columns();
		$here    = is_string( $plugin_page ) && '' !== $plugin_page ? $plugin_page : ( in_array( $pagenow, array( 'edit.php', 'post.php', 'post-new.php', 'edit-tags.php', 'term.php' ), true ) && $typenow ? 'edit.php?post_type=' . $typenow : '' );
		$ours    = false;
		$items   = array();
		$first   = array();
		$manager = current_user_can( Menu::CAP );
		if ( $manager && isset( $found['hexabuilder'] ) ) {
			$items[] = self::entry( __( 'Licences', 'hexabuilder' ), Licences_Screen::url() );
		}
		foreach ( $found as $plugin => $position ) {
			$slug = (string) $menu[ $position ][2];
			$own  = array();
			foreach ( (array) ( $submenu[ $slug ] ?? array() ) as $entry ) {
				$own[ (string) $entry[2] ] = $entry;
			}
			$open = in_array( $file, array( $slug, self::TOPS[ $plugin ] ), true ) || ( is_string( $file ) && isset( $own[ $file ] ) ) || isset( $own[ $here ] );
			$ours = $ours || $open;
			$list = array();
			if ( $manager && isset( $columns[ $plugin ] ) ) {
				foreach ( $columns[ $plugin ]['sections'] as $section ) {
					foreach ( $section['items'] as $item ) {
						if ( $item['left'] ) {
							$list[] = self::entry( $item['label'], $item['url'] );
						}
					}
				}
			} else { // An older version of the plugin, or a person who may open only some of its screens: all of them.
				foreach ( $own as $page => $entry ) {
					$list[] = self::entry( (string) $entry[0], str_contains( $page, '.php' ) ? admin_url( $page ) : admin_url( 'admin.php?page=' . $page ), (string) $entry[1] );
				}
			}
			if ( ! $list ) {
				continue;
			}
			if ( $manager ) {
				$items[] = array( self::NAMES[ $plugin ], 'read', '#hexa-' . $plugin, '', 'hexa-menu-head' );
			}
			if ( $open ) {
				$first = $list;
			}
			$items = array_merge( $items, $list );
		}
		$at = reset( $found );
		foreach ( $found as $position ) {
			if ( $position !== $at ) {
				unset( $submenu[ $menu[ $position ][2] ], $menu[ $position ] );
			}
		}
		unset( $submenu[ $menu[ $at ][2] ] );
		// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- only our own entries, after WordPress has checked access.
		$menu[ $at ][0] = 'HexaApp';
		$menu[ $at ][2] = self::PARENT;
		$menu[ $at ][3] = 'HexaApp';
		$menu[ $at ][6] = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" fill-rule="evenodd" d="M10 .8 18 5.4v9.2l-8 4.6-8-4.6V5.4zM6 6v8h2.2v-3h3.6v3H14V6h-2.2v3H8.2V6z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- menu icon.
		$submenu[ self::PARENT ] = $items;
		// phpcs:enable
		self::$current = self::pick( $items, $first, $here );
		return $ours ? self::PARENT : $file;
	}

	/** @return array<int,string> Entry of $submenu with a full address. */
	private static function entry( string $label, string $url, string $cap = 'read' ): array {
		return array( $label, $cap, esc_url( $url ), wp_strip_all_tags( $label ), '' );
	}

	/**
	 * Which item is open: the screen itself, else the first item of the plugin the screen belongs to.
	 *
	 * @param array<int,array<int,string>> $items Items of the menu.
	 * @param array<int,array<int,string>> $first Items of the plugin whose screen is open.
	 */
	private static function pick( array $items, array $first, string $here ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only marks the item.
		$module = isset( $_GET['module'] ) ? sanitize_key( wp_unslash( $_GET['module'] ) ) : '';
		$wanted = str_contains( $here, '.php' ) ? admin_url( $here ) : admin_url( 'admin.php?page=' . $here );
		/**
		 * Address of the item of the left menu that is open now ('' = decide by the address of the screen).
		 *
		 * @param string $url  Address.
		 * @param string $here Page slug, or "edit.php?post_type=..." on the screens of a content type.
		 */
		$chosen = (string) apply_filters( 'hexa_app_menu_current', '', $here );
		$urls   = array_column( $items, 2 );
		foreach ( array_filter( array( $chosen, '' !== $module ? add_query_arg( 'module', $module, $wanted ) : '', $wanted ) ) as $url ) {
			if ( in_array( esc_url( $url ), $urls, true ) ) {
				return esc_url( $url );
			}
		}
		if ( str_ends_with( $here, '-license' ) || str_starts_with( $here, 'hexa-license' ) ) {
			return esc_url( Licences_Screen::url() );
		}
		return in_array( $here, array( Site_Screen::BRAND, Site_Screen::CONTACT ), true ) ? '' : (string) ( $first[0][2] ?? '' );
	}

	/**
	 * @param mixed $file   Open submenu item.
	 * @param mixed $parent Open menu item.
	 * @return mixed
	 */
	public static function left_current( $file, $parent = '' ) {
		return self::PARENT === $parent && '' !== self::$current ? self::$current : $file;
	}

	// ---- The icon in the top bar ----

	private static function shown(): bool {
		return is_admin_bar_showing() && ! is_network_admin() && ! is_user_admin() && array() !== self::columns();
	}

	/** @param \WP_Admin_Bar $bar Admin bar. */
	public static function bar( $bar ): void {
		if ( ! self::shown() ) {
			return;
		}
		$columns = self::columns();
		$section = reset( $columns )['sections'];
		$first   = reset( $section )['items'];
		$bar->add_node(
			array(
				'id'    => 'hexa-app',
				'title' => '<svg width="20" height="22" viewBox="0 0 22 24" aria-hidden="true" focusable="false"><path d="M11 .8 21 6.4v11.2L11 23.2 1 17.6V6.4z" fill="#f58220"/><path d="M7.4 6.8v10.4M14.6 6.8v10.4M7.4 12h7.2" stroke="#1e1e1e" stroke-width="2.8" fill="none"/></svg><span class="screen-reader-text">HexaApp</span>',
				'href'  => (string) reset( $first )['url'], // Without JavaScript.
				'meta'  => array( 'title' => 'HexaApp' ),
			)
		);
	}

	public static function assets(): void {
		if ( ! self::shown() ) {
			return;
		}
		wp_enqueue_style( 'hexa-app-menu', HEXA_URL . 'assets/admin/app-menu.css', array( 'admin-bar' ), HEXA_VERSION );
		wp_enqueue_script( 'hexa-app-menu', HEXA_URL . 'assets/admin/app-menu.js', array(), HEXA_VERSION, true );
	}

	/** @param array<string,mixed> $item Item. */
	private static function link( array $item ): void {
		echo '<li' . ( $item['found'] ? ' data-found hidden' : '' ) . ' data-words="' . esc_attr( $item['label'] . ' ' . $item['words'] ) . '"><a href="' . esc_url( (string) $item['url'] ) . '">';
		echo '' !== $item['icon'] ? wp_kses( (string) preg_replace( '~<(\w+)([^<>]*?)\s*/>~', '<$1$2></$1>', (string) $item['icon'] ), self::svg_tags() ) : '';
		echo '<span>' . esc_html( (string) $item['label'] ) . '</span>';
		if ( (int) $item['badge'] > 0 ) {
			/* translators: %d: number of new items */
			echo '<b>' . (int) $item['badge'] . '<span class="screen-reader-text"> ' . esc_html__( 'new', 'hexabuilder' ) . '</span></b>';
		}
		echo '</a></li>';
	}

	/** @return array<string,array<string,bool>> */
	private static function svg_tags(): array {
		$draw = array_fill_keys( array( 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'x2', 'y1', 'y2', 'width', 'height', 'points', 'fill' ), true );
		return array_fill_keys( array( 'path', 'circle', 'rect', 'line', 'ellipse', 'polyline', 'polygon' ), $draw )
			+ array( 'svg' => array_fill_keys( array( 'viewbox', 'width', 'height', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'aria-hidden', 'focusable' ), true ) );
	}

	/** @param array{label:string,sections:array<string,array{label:string,items:array<string,array<string,mixed>>}>} $column Column. */
	private static function column( string $key, array $column ): void {
		echo '<section class="hexa-app__col hexa-app__col--' . esc_attr( $key ) . '" data-group><h2>' . esc_html( $column['label'] ) . '</h2><div class="hexa-app__parts">';
		foreach ( $column['sections'] as $section ) {
			echo '<div data-group>' . ( '' !== $section['label'] ? '<h3>' . esc_html( $section['label'] ) . '</h3>' : '' ) . '<ul>';
			foreach ( $section['items'] as $item ) {
				self::link( $item );
			}
			echo '</ul></div>';
		}
		echo '</div></section>';
	}

	public static function panel(): void {
		if ( ! self::shown() ) {
			return;
		}
		$columns = self::columns();
		$here    = array();
		$id      = ! is_admin() && is_singular() ? (int) get_queried_object_id() : 0;
		if ( $id > 0 && in_array( get_post_type( $id ), Settings::builder_post_types(), true ) && current_user_can( 'edit_post', $id ) ) {
			$here[] = array( Storage::is_enabled( $id ) ? __( 'Edit with HexaBuilder', 'hexabuilder' ) : __( 'Build with HexaBuilder', 'hexabuilder' ), Gutenberg_Bridge::editor_url( $id ) );
		}
		$foot = array();
		if ( current_user_can( Menu::CAP ) ) {
			$foot[] = array( __( 'Licences', 'hexabuilder' ), Licences_Screen::url(), '' );
		}
		/**
		 * Links at the bottom of the HexaApp menu: label, url, note.
		 *
		 * @param array<int,array{0:string,1:string,2:string}> $foot Links.
		 */
		$foot = (array) apply_filters( 'hexa_app_menu_foot', $foot );
		?>
		<nav id="hexa-app" class="hexa-app" aria-label="HexaApp" hidden>
			<div class="hexa-app__top">
				<label for="hexa-app-q">HexaApp</label>
				<input id="hexa-app-q" type="search" autocomplete="off" placeholder="<?php esc_attr_e( 'Search, e.g. discounts', 'hexabuilder' ); ?>">
				<?php foreach ( $here as list( $label, $url ) ) : ?>
					<a class="hexa-app__here" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</div>
			<div class="hexa-app__cols">
				<div class="hexa-app__stack">
				<?php
				foreach ( $columns as $key => $column ) {
					if ( 'templates' === $key || 'hexaaddons' === $key ) {
						echo '</div><div class="hexa-app__stack' . ( 'hexaaddons' === $key ? ' hexa-app__stack--wide' : '' ) . '">';
					}
					self::column( $key, $column );
				}
				?>
				</div>
			</div>
			<p class="hexa-app__none" role="status" hidden><?php esc_html_e( 'Nothing found. The module may be switched off.', 'hexabuilder' ); ?></p>
			<?php if ( $foot ) : ?>
				<ul class="hexa-app__foot">
					<?php foreach ( $foot as $link ) : ?>
						<li><a href="<?php echo esc_url( (string) $link[1] ); ?>"><strong><?php echo esc_html( (string) $link[0] ); ?></strong> <?php echo esc_html( (string) ( $link[2] ?? '' ) ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</nav>
		<?php
	}
}
