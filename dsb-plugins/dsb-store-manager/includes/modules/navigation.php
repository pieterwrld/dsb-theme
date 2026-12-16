<?php
/**
 * Navigation manager: the Heren and Dames menus, the items both share, the
 * brands menu, the announcement bar and the Heren | Dames switch. Desktop and
 * mobile navigation read the same data, so they never drift apart.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Navigation_Page {

	public const PAGE = 'dsb-sm-navigation';

	private const MAX_ITEMS    = 12;
	private const MAX_CHILDREN = 20;
	private const MAX_MESSAGES = 8;

	public static function init(): void {
		DSB_SM_Admin::register_page( self::PAGE, array( self::class, 'render' ) );
		DSB_SM_Admin::register_saver( 'nav_menu', array( self::class, 'save_menu' ) );
		DSB_SM_Admin::register_saver( 'nav_brands', array( self::class, 'save_brands' ) );
		DSB_SM_Admin::register_saver( 'nav_announcement', array( self::class, 'save_announcement' ) );
		DSB_SM_Admin::register_saver( 'nav_settings', array( self::class, 'save_settings' ) );
	}

	public static function tabs(): array {
		return array(
			'heren'        => __( 'Herenmenu', 'dsb-store-manager' ),
			'dames'        => __( 'Damesmenu', 'dsb-store-manager' ),
			'algemeen'     => __( 'Algemeen', 'dsb-store-manager' ),
			'merken'       => __( 'Merken', 'dsb-store-manager' ),
			'aankondiging' => __( 'Aankondigingsbalk', 'dsb-store-manager' ),
			'instellingen' => __( 'Instellingen', 'dsb-store-manager' ),
		);
	}

	/** tab => menu key in navigation.menus */
	private static function menu_for_tab( string $tab ): string {
		return array(
			'heren'    => 'heren',
			'dames'    => 'dames',
			'algemeen' => 'common',
		)[ $tab ] ?? '';
	}

	public static function render(): void {
		$tab = DSB_SM_Admin::current_tab( 'heren' );
		if ( ! array_key_exists( $tab, self::tabs() ) ) {
			$tab = 'heren';
		}

		DSB_SM_Admin::header(
			__( 'Navigatie', 'dsb-store-manager' ),
			__( 'Het menu bovenaan de webshop. Computer en mobiel gebruiken dezelfde menu’s, dus je past alles op één plek aan.', 'dsb-store-manager' )
		);
		DSB_SM_Admin::tabs( self::PAGE, self::tabs(), $tab );

		switch ( $tab ) {
			case 'merken':
				self::render_brands();
				break;
			case 'aankondiging':
				self::render_announcement();
				break;
			case 'instellingen':
				self::render_settings();
				break;
			default:
				self::render_menu( self::menu_for_tab( $tab ), $tab );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Menus                                                                */
	/* ------------------------------------------------------------------ */

	private static function gender_label( string $menu ): string {
		switch ( $menu ) {
			case 'heren':
				return __( 'Toon alleen producten voor heren', 'dsb-store-manager' );
			case 'dames':
				return __( 'Toon alleen producten voor dames', 'dsb-store-manager' );
			default:
				return __( 'Toon alleen producten van de gekozen afdeling (heren of dames)', 'dsb-store-manager' );
		}
	}

	private static function item_meta( array $item ): string {
		$meta = '';
		if ( ! empty( $item['highlight'] ) ) {
			$meta .= DSB_SM_UI::badge( __( 'Uitgelicht', 'dsb-store-manager' ), 'accent' ) . ' ';
		}
		$children = count( (array) ( $item['children'] ?? array() ) );
		if ( $children ) {
			/* translators: %d: number of sub items */
			$meta .= DSB_SM_UI::badge( sprintf( _n( '%d subitem', '%d subitems', $children, 'dsb-store-manager' ), $children ), 'info' ) . ' ';
		}
		if ( 'none' === ( $item['link']['type'] ?? 'none' ) && ! $children ) {
			$meta .= DSB_SM_UI::badge( __( 'Geen link', 'dsb-store-manager' ), 'warn' );
		}
		return trim( $meta );
	}

	/** One sub item. Names use the real keys, or __p__ / __c__ in the template. */
	private static function child_item( string $prefix, int $order, array $child, string $menu ): void {
		DSB_SM_UI::sortable_item_open(
			$prefix,
			$order,
			(string) ( $child['label'] ?? '' ),
			array(
				'thumb'     => dsb_sm_image_preview_src( (array) ( $child['image'] ?? array() ), 'thumbnail' ),
				'removable' => true,
			)
		);
		DSB_SM_UI::grid_open( 2 );
		dsb_sm_title_field( $prefix . '[label]', (string) ( $child['label'] ?? '' ), __( 'Naam', 'dsb-store-manager' ), '', 40 );
		DSB_SM_UI::link( $prefix . '[link]', (array) ( $child['link'] ?? array() ), __( 'Gaat naar', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::toggle( $prefix . '[gender_filter]', ! empty( $child['gender_filter'] ), self::gender_label( $menu ) );
		echo '<div style="height:12px"></div>';
		DSB_SM_UI::image(
			$prefix . '[image]',
			(array) ( $child['image'] ?? array() ),
			__( 'Thumbnail in het uitklapmenu (optioneel)', 'dsb-store-manager' ),
			array(
				'recommended' => __( '240 × 240 px, vierkant', 'dsb-store-manager' ),
				'where'       => __( 'Menu → uitklapmenu en de thumbnails in het mobiele menu', 'dsb-store-manager' ),
				'auto'        => __( 'Automatisch: productfoto uit deze categorie of dit merk', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::sortable_item_close();
	}

	/** One top-level item with its sub items. */
	private static function menu_item( string $prefix, string $key, int $order, array $item, string $menu ): void {
		DSB_SM_UI::sortable_item_open(
			$prefix,
			$order,
			(string) ( $item['label'] ?? '' ),
			array(
				'thumb'     => dsb_sm_image_preview_src( (array) ( $item['image'] ?? array() ), 'thumbnail' ),
				'meta'      => self::item_meta( $item ),
				'removable' => true,
			)
		);
		DSB_SM_UI::grid_open( 2 );
		dsb_sm_title_field( $prefix . '[label]', (string) ( $item['label'] ?? '' ), __( 'Naam in het menu', 'dsb-store-manager' ), '', 40 );
		DSB_SM_UI::link( $prefix . '[link]', (array) ( $item['link'] ?? array() ), __( 'Gaat naar', 'dsb-store-manager' ), array( 'allow_brands' => true ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::toggle( $prefix . '[gender_filter]', ! empty( $item['gender_filter'] ), self::gender_label( $menu ), __( 'Gebruikt de categorieën die bij Instellingen aan Heren en Dames hangen.', 'dsb-store-manager' ) );
		DSB_SM_UI::toggle( $prefix . '[highlight]', ! empty( $item['highlight'] ), __( 'Uitlichten', 'dsb-store-manager' ), __( 'De webshop zet dit item in de accentkleur, zoals Sale.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:12px"></div>';
		DSB_SM_UI::image(
			$prefix . '[image]',
			(array) ( $item['image'] ?? array() ),
			__( 'Foto in het uitklapmenu', 'dsb-store-manager' ),
			array(
				'recommended' => __( '600 × 750 px, staand', 'dsb-store-manager' ),
				'where'       => __( 'Menu → uitklapmenu op computer en de thumbnails in het mobiele menu', 'dsb-store-manager' ),
				'auto'        => __( 'Automatisch: productfoto uit deze categorie', 'dsb-store-manager' ),
			)
		);

		echo '<div class="dsb-children" data-dsb-children>';
		echo '<p class="dsb-children__title">' . esc_html__( 'Submenu', 'dsb-store-manager' ) . '</p>';
		DSB_SM_UI::sortable_open();
		foreach ( array_values( (array) ( $item['children'] ?? array() ) ) as $j => $child ) {
			self::child_item( $prefix . '[children][' . $j . ']', $j, (array) $child, $menu );
		}
		DSB_SM_UI::sortable_close();
		printf(
			'<button type="button" class="dsb-btn dsb-btn--small dsb-btn--ghost" data-dsb-add-child="dsb-tpl-nav-child" data-parent-key="%1$s">%2$s</button>',
			esc_attr( $key ),
			esc_html__( 'Subitem toevoegen', 'dsb-store-manager' )
		);
		echo '</div>';
		DSB_SM_UI::sortable_item_close();
	}

	private static function render_menu( string $menu, string $tab ): void {
		$nav   = (array) DSB_SM_Settings::get( 'navigation' );
		$items = array_values( (array) ( $nav['menus'][ $menu ] ?? array() ) );

		$intro = array(
			'heren'  => __( 'Dit menu zien bezoekers die Heren kiezen. Sleep om de volgorde te veranderen en klik op Bewerken om een item aan te passen.', 'dsb-store-manager' ),
			'dames'  => __( 'Dit menu zien bezoekers die Dames kiezen. Sleep om de volgorde te veranderen en klik op Bewerken om een item aan te passen.', 'dsb-store-manager' ),
			'common' => __( 'Deze items staan in beide menu’s, achter de items van Heren of Dames. Bijvoorbeeld Merken en Sale.', 'dsb-store-manager' ),
		)[ $menu ];

		DSB_SM_Admin::form_open( 'nav_menu', self::PAGE, $tab );
		echo '<input type="hidden" name="dsb[menu]" value="' . esc_attr( $menu ) . '">';

		DSB_SM_UI::card_open( self::tabs()[ $tab ], $intro );
		if ( $items ) {
			echo '<div class="dsb-chiplist" aria-label="' . esc_attr__( 'Huidige volgorde', 'dsb-store-manager' ) . '">';
			foreach ( $items as $item ) {
				echo '<span class="dsb-chip' . ( ! empty( $item['highlight'] ) ? ' is-accent' : '' ) . '">' . esc_html( (string) ( $item['label'] ?? '' ) ) . '</span>';
			}
			echo '</div>';
		}
		DSB_SM_UI::sortable_open();
		foreach ( $items as $i => $item ) {
			self::menu_item( 'dsb[items][' . $i . ']', (string) $i, $i, (array) $item, $menu );
		}
		DSB_SM_UI::sortable_close(
			array(
				'template'  => 'dsb-tpl-nav-item',
				'add_label' => __( 'Menu-item toevoegen', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::help( __( 'Een item zonder naam wordt niet opgeslagen. Gebruik bij voorkeur een categorie, merk of collectie als bestemming: die links breken niet als een adres verandert.', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_UI::template_open( 'dsb-tpl-nav-item' );
		self::menu_item(
			'dsb[items][__i__]',
			'__i__',
			999,
			array(
				'label'         => '',
				'link'          => array( 'type' => 'category' ),
				'gender_filter' => 'common' !== $menu,
				'highlight'     => false,
				'image'         => dsb_sm_empty_image(),
				'children'      => array(),
			),
			$menu
		);
		DSB_SM_UI::template_close();
		DSB_SM_UI::template_open( 'dsb-tpl-nav-child' );
		self::child_item(
			'dsb[items][__p__][children][__c__]',
			999,
			array(
				'label'         => '',
				'link'          => array( 'type' => 'category' ),
				'gender_filter' => 'common' !== $menu,
				'image'         => dsb_sm_empty_image(),
			),
			$menu
		);
		DSB_SM_UI::template_close();

		DSB_SM_Admin::form_close();
	}

	public static function save_menu( array $input ) {
		$menu = sanitize_key( (string) ( $input['menu'] ?? '' ) );
		if ( ! in_array( $menu, array( 'heren', 'dames', 'common' ), true ) ) {
			return new WP_Error( 'dsb_menu', __( 'Onbekend menu. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}

		$items   = array();
		$dropped = 0;
		foreach ( dsb_sm_sorted_items( $input['items'] ?? array() ) as $item ) {
			$label = dsb_sm_text( $item['label'] ?? '', 40 );
			if ( '' === $label ) {
				++$dropped;
				continue;
			}
			$children = array();
			foreach ( dsb_sm_sorted_items( $item['children'] ?? array() ) as $child ) {
				$child_label = dsb_sm_text( $child['label'] ?? '', 40 );
				if ( '' === $child_label ) {
					++$dropped;
					continue;
				}
				$children[] = array(
					'label'         => $child_label,
					'link'          => dsb_sm_link( $child['link'] ?? array() ),
					'gender_filter' => dsb_sm_bool( $child['gender_filter'] ?? false ),
					'image'         => dsb_sm_sanitize_image( $child['image'] ?? array() ),
				);
				if ( count( $children ) >= self::MAX_CHILDREN ) {
					break;
				}
			}
			$items[] = array(
				'label'         => $label,
				'link'          => dsb_sm_link( $item['link'] ?? array(), true ),
				'gender_filter' => dsb_sm_bool( $item['gender_filter'] ?? false ),
				'highlight'     => dsb_sm_bool( $item['highlight'] ?? false ),
				'image'         => dsb_sm_sanitize_image( $item['image'] ?? array() ),
				'children'      => $children,
			);
			if ( count( $items ) >= self::MAX_ITEMS ) {
				break;
			}
		}

		if ( ! $items && 'common' !== $menu ) {
			return new WP_Error( 'dsb_menu_empty', __( 'Een menu heeft minstens één item met een naam nodig. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}
		if ( $dropped ) {
			DSB_SM_Admin::notice(
				/* translators: %d: number of items */
				sprintf( _n( '%d item zonder naam is weggelaten.', '%d items zonder naam zijn weggelaten.', $dropped, 'dsb-store-manager' ), $dropped ),
				'warning'
			);
		}
		dsb_sm_warn_dropped_links();

		$nav                   = (array) DSB_SM_Settings::get( 'navigation' );
		$nav['menus']          = (array) ( $nav['menus'] ?? array() );
		$nav['menus'][ $menu ] = $items;
		return array( 'navigation' => $nav );
	}

	/* ------------------------------------------------------------------ */
	/* Brands                                                               */
	/* ------------------------------------------------------------------ */

	private static function brand_row( string $prefix, int $order, string $brand, array $image, array $choices ): void {
		$title = $choices[ $brand ] ?? '';
		DSB_SM_UI::sortable_item_open(
			$prefix,
			$order,
			$title,
			array(
				'thumb'     => dsb_sm_image_preview_src( $image, 'thumbnail' ),
				'removable' => true,
			)
		);
		DSB_SM_UI::select( $prefix . '[brand]', $brand, array( '' => __( '— Kies een merk —', 'dsb-store-manager' ) ) + $choices, __( 'Merk', 'dsb-store-manager' ) );
		echo '<div style="height:12px"></div>';
		DSB_SM_UI::image(
			$prefix . '[image]',
			$image,
			__( 'Foto in het merkenmenu (optioneel)', 'dsb-store-manager' ),
			array(
				'recommended' => __( '600 × 750 px, staand', 'dsb-store-manager' ),
				'where'       => __( 'Menu → Merken, uitgelichte merken', 'dsb-store-manager' ),
				'auto'        => __( 'Automatisch: productfoto van dit merk', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::sortable_item_close();
	}

	private static function render_brands(): void {
		$nav     = (array) DSB_SM_Settings::get( 'navigation' );
		$brands  = (array) ( $nav['brands'] ?? array() );
		$choices = array();
		foreach ( DSB_SM_UI::term_options( 'product_brand' ) as $slug => $label ) {
			$choices[ (string) $slug ] = $label;
		}

		if ( ! $choices ) {
			DSB_SM_UI::card_open( __( 'Merken', 'dsb-store-manager' ) );
			DSB_SM_UI::empty_state(
				__( 'Nog geen merken', 'dsb-store-manager' ),
				__( 'Merken komen uit WooCommerce (Producten → Merken). Voeg daar merken toe en koppel ze aan producten; daarna kun je ze hier ordenen.', 'dsb-store-manager' ),
				__( 'Naar Merken in WooCommerce', 'dsb-store-manager' ),
				admin_url( 'edit-tags.php?taxonomy=product_brand&post_type=product' )
			);
			DSB_SM_UI::card_close();
			return;
		}

		$images = array();
		foreach ( (array) ( $brands['images'] ?? array() ) as $row ) {
			if ( ! empty( $row['brand'] ) ) {
				$images[ (string) $row['brand'] ] = (array) ( $row['image'] ?? array() );
			}
		}

		DSB_SM_Admin::form_open( 'nav_brands', self::PAGE, 'merken' );

		DSB_SM_UI::card_open(
			__( 'Uitgelichte merken', 'dsb-store-manager' ),
			__( 'Deze merken staan bovenaan het merkenmenu, in deze volgorde, met een foto. Alle andere merken volgen op alfabet.', 'dsb-store-manager' ),
			array( 'aside' => '<a class="dsb-btn dsb-btn--small" href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=product_brand&post_type=product' ) ) . '">' . esc_html__( 'Merken beheren in WooCommerce', 'dsb-store-manager' ) . '</a>' )
		);
		DSB_SM_UI::sortable_open();
		$i = 0;
		foreach ( (array) ( $brands['featured'] ?? array() ) as $slug ) {
			$slug = (string) $slug;
			self::brand_row( 'dsb[featured][' . $i . ']', $i, $slug, $images[ $slug ] ?? dsb_sm_empty_image(), $choices );
			++$i;
		}
		DSB_SM_UI::sortable_close(
			array(
				'template'  => 'dsb-tpl-brand',
				'add_label' => __( 'Merk uitlichten', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::card_close();
		DSB_SM_UI::template_open( 'dsb-tpl-brand' );
		self::brand_row( 'dsb[featured][__i__]', 999, '', dsb_sm_empty_image(), $choices );
		DSB_SM_UI::template_close();

		DSB_SM_UI::card_open( __( 'Verborgen merken', 'dsb-store-manager' ), __( 'Vink merken aan die niet in het merkenmenu mogen staan, bijvoorbeeld een merk dat je (even) niet verkoopt. De producten blijven gewoon vindbaar.', 'dsb-store-manager' ) );
		DSB_SM_UI::checklist( 'dsb[hidden]', array_map( 'strval', (array) ( $brands['hidden'] ?? array() ) ), $choices, __( 'Niet tonen in het merkenmenu', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_Admin::form_close();
	}

	public static function save_brands( array $input ) {
		$featured = array();
		$images   = array();
		$invalid  = 0;
		foreach ( dsb_sm_sorted_items( $input['featured'] ?? array() ) as $row ) {
			$slug = sanitize_title( (string) ( $row['brand'] ?? '' ) );
			if ( '' === $slug ) {
				continue;
			}
			if ( in_array( $slug, $featured, true ) || ! taxonomy_exists( 'product_brand' ) || ! term_exists( $slug, 'product_brand' ) ) {
				++$invalid;
				continue;
			}
			$featured[] = $slug;
			$image      = dsb_sm_sanitize_image( $row['image'] ?? array() );
			if ( (int) $image['id'] > 0 ) {
				$images[] = array(
					'brand' => $slug,
					'image' => $image,
				);
			}
			if ( count( $featured ) >= 24 ) {
				break;
			}
		}

		$hidden = array();
		foreach ( (array) ( $input['hidden'] ?? array() ) as $slug ) {
			$slug = sanitize_title( (string) $slug );
			if ( '' === $slug || ! term_exists( $slug, 'product_brand' ) ) {
				continue;
			}
			if ( in_array( $slug, $featured, true ) ) {
				DSB_SM_Admin::notice( __( 'Een merk kan niet tegelijk uitgelicht en verborgen zijn. Het staat nu bij de uitgelichte merken.', 'dsb-store-manager' ), 'warning' );
				continue;
			}
			$hidden[] = $slug;
		}
		if ( $invalid ) {
			DSB_SM_Admin::notice( __( 'Een merk dat dubbel stond of niet (meer) bestaat, is weggelaten.', 'dsb-store-manager' ), 'warning' );
		}

		$nav           = (array) DSB_SM_Settings::get( 'navigation' );
		$nav['brands'] = array(
			'featured' => $featured,
			'hidden'   => array_values( array_unique( $hidden ) ),
			'images'   => $images,
		);
		return array( 'navigation' => $nav );
	}

	/* ------------------------------------------------------------------ */
	/* Announcement bar                                                     */
	/* ------------------------------------------------------------------ */

	private static function message_row( string $prefix, int $order, array $message ): void {
		DSB_SM_UI::sortable_item_open( $prefix, $order, dsb_sm_fill( (string) ( $message['text'] ?? '' ) ), array( 'removable' => true ) );
		echo '<div class="dsb-grid dsb-grid--2">';
		dsb_sm_title_field( $prefix . '[text]', (string) ( $message['text'] ?? '' ), __( 'Tekst', 'dsb-store-manager' ), '', 80 );
		DSB_SM_UI::select( $prefix . '[icon]', dsb_sm_icon( $message['icon'] ?? '' ), dsb_sm_icon_options(), __( 'Icoon', 'dsb-store-manager' ) );
		echo '</div>';
		DSB_SM_UI::sortable_item_close();
	}

	private static function render_announcement(): void {
		$bar = (array) DSB_SM_Settings::get( 'announcement' );

		DSB_SM_Admin::form_open( 'nav_announcement', self::PAGE, 'aankondiging' );

		DSB_SM_UI::card_open( __( 'Aankondigingsbalk', 'dsb-store-manager' ), __( 'De doorlopende balk helemaal bovenaan elke pagina.', 'dsb-store-manager' ) );
		DSB_SM_UI::toggle( 'dsb[enabled]', ! empty( $bar['enabled'] ), __( 'Balk tonen', 'dsb-store-manager' ) );
		echo '<div style="height:12px"></div>';
		dsb_sm_range_field( 'dsb[speed]', (int) ( $bar['speed'] ?? 20 ), __( 'Tijd voor één rondje', 'dsb-store-manager' ), 8, 60, 1, ' s', __( 'Lager is sneller. Rond de 20 seconden blijft alles goed leesbaar.', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Berichten', 'dsb-store-manager' ), DSB_SM_UI::template_hint() );
		echo '<div class="dsb-callout" style="margin-bottom:16px"><strong>' . esc_html__( 'Nu zo:', 'dsb-store-manager' ) . '</strong> ' . esc_html( implode( '  ·  ', array_map( static fn( $m ) => dsb_sm_fill( (string) ( $m['text'] ?? '' ) ), (array) ( $bar['messages'] ?? array() ) ) ) ) . '</div>';
		DSB_SM_UI::sortable_open();
		foreach ( array_values( (array) ( $bar['messages'] ?? array() ) ) as $i => $message ) {
			self::message_row( 'dsb[messages][' . $i . ']', $i, (array) $message );
		}
		DSB_SM_UI::sortable_close(
			array(
				'template'  => 'dsb-tpl-message',
				'add_label' => __( 'Bericht toevoegen', 'dsb-store-manager' ),
			)
		);
		/* translators: %d: maximum number of messages */
		DSB_SM_UI::help( sprintf( __( 'Maximaal %d berichten. Houd ze kort en zet alleen beloftes neer die altijd kloppen.', 'dsb-store-manager' ), self::MAX_MESSAGES ) );
		DSB_SM_UI::card_close();
		DSB_SM_UI::template_open( 'dsb-tpl-message' );
		self::message_row(
			'dsb[messages][__i__]',
			999,
			array(
				'text' => '',
				'icon' => 'star',
			)
		);
		DSB_SM_UI::template_close();

		DSB_SM_Admin::form_close();
	}

	public static function save_announcement( array $input ) {
		$messages = array();
		foreach ( dsb_sm_sorted_items( $input['messages'] ?? array() ) as $row ) {
			$text = dsb_sm_text( $row['text'] ?? '', 80 );
			if ( '' === $text ) {
				continue;
			}
			$messages[] = array(
				'text' => $text,
				'icon' => dsb_sm_icon( $row['icon'] ?? '' ),
			);
			if ( count( $messages ) >= self::MAX_MESSAGES ) {
				break;
			}
		}
		$enabled = dsb_sm_bool( $input['enabled'] ?? false );
		if ( $enabled && ! $messages ) {
			return new WP_Error( 'dsb_bar', __( 'Voeg minstens één bericht toe, of zet de balk uit. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}
		return array(
			'announcement' => array(
				'enabled'  => $enabled,
				'speed'    => dsb_sm_int( $input['speed'] ?? 20, 8, 60, 20 ),
				'messages' => $messages,
			),
		);
	}

	/* ------------------------------------------------------------------ */
	/* Heren | Dames                                                        */
	/* ------------------------------------------------------------------ */

	private static function render_settings(): void {
		$nav     = (array) DSB_SM_Settings::get( 'navigation' );
		$cats    = DSB_SM_UI::term_options( 'product_cat' );
		$genders = array();
		foreach ( (array) ( $nav['genders'] ?? array() ) as $gender ) {
			$genders[ (string) ( $gender['id'] ?? '' ) ] = (array) $gender;
		}

		DSB_SM_Admin::form_open( 'nav_settings', self::PAGE, 'instellingen' );

		DSB_SM_UI::card_open( __( 'Heren | Dames', 'dsb-store-manager' ), __( 'Met de schakelaar in de header kiezen bezoekers een afdeling. De keuze blijft bewaard tijdens het bezoek.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::toggle( 'dsb[gender_switch]', ! empty( $nav['gender_switch'] ), __( 'Schakelaar tonen', 'dsb-store-manager' ), __( 'Uit: iedereen ziet het Herenmenu met de items onder Algemeen.', 'dsb-store-manager' ) );
		DSB_SM_UI::select(
			'dsb[default_gender]',
			(string) ( $nav['default_gender'] ?? 'heren' ),
			array(
				'heren' => (string) ( $genders['heren']['label'] ?? __( 'Heren', 'dsb-store-manager' ) ),
				'dames' => (string) ( $genders['dames']['label'] ?? __( 'Dames', 'dsb-store-manager' ) ),
			),
			__( 'Afdeling bij het eerste bezoek', 'dsb-store-manager' )
		);
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Welke producten horen waar?', 'dsb-store-manager' ), __( 'Een product hoort bij een afdeling als het in een van de aangevinkte categorieën staat. Staat het in categorieën van allebei, dan is het unisex en verschijnt het bij beide. Productnamen worden hiervoor nooit gebruikt.', 'dsb-store-manager' ) );
		if ( ! $cats ) {
			DSB_SM_UI::empty_state( __( 'Nog geen categorieën', 'dsb-store-manager' ), __( 'Maak eerst productcategorieën aan in WooCommerce.', 'dsb-store-manager' ), __( 'Naar categorieën', 'dsb-store-manager' ), admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' ) );
		} else {
			DSB_SM_UI::grid_open( 2 );
			foreach ( array( 'heren', 'dames' ) as $id ) {
				$gender = $genders[ $id ] ?? array(
					'label'      => ucfirst( $id ),
					'categories' => array(),
				);
				echo '<div>';
				DSB_SM_UI::text( 'dsb[genders][' . $id . '][label]', (string) ( $gender['label'] ?? '' ), __( 'Naam van de afdeling', 'dsb-store-manager' ), array( 'maxlength' => 20 ) );
				echo '<div style="height:12px"></div>';
				DSB_SM_UI::checklist(
					'dsb[genders][' . $id . '][categories]',
					array_map( 'strval', (array) ( $gender['categories'] ?? array() ) ),
					$cats,
					/* translators: %s: Heren or Dames */
					sprintf( __( 'Categorieën voor %s', 'dsb-store-manager' ), (string) ( $gender['label'] ?? $id ) )
				);
				echo '</div>';
			}
			DSB_SM_UI::grid_close();
		}
		DSB_SM_UI::card_close();

		DSB_SM_Admin::form_close();
	}

	public static function save_settings( array $input ) {
		$nav     = (array) DSB_SM_Settings::get( 'navigation' );
		$labels  = array(
			'heren' => __( 'Heren', 'dsb-store-manager' ),
			'dames' => __( 'Dames', 'dsb-store-manager' ),
		);
		$genders = array();
		$current = array();
		foreach ( (array) ( $nav['genders'] ?? array() ) as $gender ) {
			$current[ (string) ( $gender['id'] ?? '' ) ] = array_values( array_map( 'strval', (array) ( $gender['categories'] ?? array() ) ) );
		}
		foreach ( $labels as $id => $fallback ) {
			$row  = (array) ( $input['genders'][ $id ] ?? array() );
			$cats = array();
			foreach ( (array) ( $row['categories'] ?? array() ) as $slug ) {
				$slug = sanitize_title( (string) $slug );
				if ( '' !== $slug && term_exists( $slug, 'product_cat' ) && ! in_array( $slug, $cats, true ) ) {
					$cats[] = $slug;
				}
			}
			// Keep the existing order; newly ticked categories go last.
			$order = array_flip( $current[ $id ] ?? array() );
			usort(
				$cats,
				static fn( $a, $b ) => ( $order[ $a ] ?? PHP_INT_MAX ) <=> ( $order[ $b ] ?? PHP_INT_MAX )
			);
			$label = dsb_sm_text( $row['label'] ?? '', 20 );
			if ( ! $cats ) {
				DSB_SM_Admin::notice(
					/* translators: %s: Heren or Dames */
					sprintf( __( '%s heeft geen categorieën. Filteren op deze afdeling toont dan niets.', 'dsb-store-manager' ), '' !== $label ? $label : $fallback ),
					'warning'
				);
			}
			$genders[] = array(
				'id'         => $id,
				'label'      => '' !== $label ? $label : $fallback,
				'categories' => $cats,
			);
		}
		$nav['gender_switch']  = dsb_sm_bool( $input['gender_switch'] ?? false );
		$nav['default_gender'] = in_array( $input['default_gender'] ?? '', array( 'heren', 'dames' ), true ) ? (string) $input['default_gender'] : 'heren';
		$nav['genders']        = $genders;
		return array( 'navigation' => $nav );
	}
}

DSB_SM_Navigation_Page::init();
