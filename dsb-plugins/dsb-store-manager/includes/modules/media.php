<?php
/**
 * Media & afbeeldingen: every image the storefront uses, on one page, grouped
 * by where it appears. Images live in the WordPress Media Library; settings
 * only keep the attachment ID (plus focal point and alt text), so there is no
 * second copy of any file.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Media_Page {

	public const PAGE = 'dsb-sm-media';

	public static function init(): void {
		DSB_SM_Admin::register_page( self::PAGE, array( self::class, 'render' ) );
		DSB_SM_Admin::register_saver( 'media', array( self::class, 'save' ) );
	}

	private static function menu_labels(): array {
		return array(
			'heren'  => __( 'Herenmenu', 'dsb-store-manager' ),
			'dames'  => __( 'Damesmenu', 'dsb-store-manager' ),
			'common' => __( 'Algemeen menu', 'dsb-store-manager' ),
		);
	}

	private static function group_open( string $id, string $title, string $intro, int $count ): void {
		echo '<div class="dsb-media-group" id="' . esc_attr( $id ) . '">';
		/* translators: 1: group title, 2: number of images */
		echo '<h3 class="dsb-media-group__title">' . esc_html( sprintf( __( '%1$s (%2$d)', 'dsb-store-manager' ), $title, $count ) ) . '</h3>';
		if ( '' !== $intro ) {
			echo '<p class="dsb-media-group__intro">' . esc_html( $intro ) . '</p>';
		}
		echo '<div class="dsb-media-list">';
	}

	private static function group_close(): void {
		echo '</div></div>';
	}

	/** The `_check` field ties a posted image to the item it was rendered for. */
	private static function check_field( string $name, string $value ): void {
		printf( '<input type="hidden" name="%1$s[_check]" value="%2$s">', esc_attr( $name ), esc_attr( $value ) );
	}

	private static function count_products_without_photo(): int {
		$query = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'     => '_thumbnail_id',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'   => '_thumbnail_id',
						'value' => '0',
					),
				),
			)
		);
		return (int) $query->found_posts;
	}

	public static function render(): void {
		$hero  = (array) DSB_SM_Settings::get( 'hero' );
		$hdef  = (array) DSB_SM_Settings::default( 'hero' );
		$life  = (array) DSB_SM_Settings::get( 'lifestyle' );
		$home  = (array) DSB_SM_Settings::get( 'homepage' );
		$nav   = (array) DSB_SM_Settings::get( 'navigation' );
		$menus = (array) ( $nav['menus'] ?? array() );

		$featured = array_values( array_map( 'strval', (array) ( $nav['brands']['featured'] ?? array() ) ) );
		$brand_im = array();
		foreach ( (array) ( $nav['brands']['images'] ?? array() ) as $row ) {
			if ( ! empty( $row['brand'] ) ) {
				$brand_im[ (string) $row['brand'] ] = (array) ( $row['image'] ?? array() );
			}
		}
		$brand_names = DSB_SM_UI::term_options( 'product_brand' );
		$nav_count   = count( $featured );
		foreach ( self::menu_labels() as $key => $unused ) {
			$nav_count += count( (array) ( $menus[ $key ] ?? array() ) );
		}
		$photos = class_exists( 'DSB_SM_Reviews' ) ? DSB_SM_Reviews::photos() : array();

		DSB_SM_Admin::header(
			__( 'Media & afbeeldingen', 'dsb-store-manager' ),
			__( 'Alle foto’s van de webshop op één plek, per plek waar ze staan. Kies een foto uit de Mediabibliotheek, klik op het belangrijkste deel voor het focuspunt en vul een korte alt-tekst in.', 'dsb-store-manager' )
		);

		$toc = array(
			'dsb-media-hero'      => array( __( 'Hero', 'dsb-store-manager' ), 2 + count( (array) $hero['cards'] ) ),
			'dsb-media-lifestyle' => array( __( 'Lifestyle', 'dsb-store-manager' ), 3 ),
			'dsb-media-tiles'     => array( __( 'Tegels', 'dsb-store-manager' ), count( (array) ( $home['brands']['tiles'] ?? array() ) ) + count( (array) ( $home['categories']['tiles'] ?? array() ) ) ),
			'dsb-media-nav'       => array( __( 'Navigatie', 'dsb-store-manager' ), $nav_count ),
			'dsb-media-sale'      => array( __( 'Sale', 'dsb-store-manager' ), 1 ),
			'dsb-media-reviews'   => array( __( 'Klantfoto’s', 'dsb-store-manager' ), count( $photos ) ),
			'dsb-media-products'  => array( __( 'Productfoto’s', 'dsb-store-manager' ), 0 ),
		);
		echo '<nav class="dsb-chiplist" aria-label="' . esc_attr__( 'Ga naar', 'dsb-store-manager' ) . '">';
		foreach ( $toc as $anchor => $entry ) {
			$label = $entry[1] ? sprintf( '%s · %d', $entry[0], $entry[1] ) : $entry[0];
			echo '<a class="dsb-chip" href="#' . esc_attr( $anchor ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';

		DSB_SM_Admin::form_open( 'media', self::PAGE );

		/* Hero ------------------------------------------------------------ */
		DSB_SM_UI::card_open( __( 'Hero', 'dsb-store-manager' ), __( 'De grote foto bovenaan de homepage en de zes merkkaarten erin.', 'dsb-store-manager' ), array( 'id' => 'dsb-media-hero' ) );
		self::group_open( 'dsb-media-hero-bg', __( 'Achtergrond', 'dsb-store-manager' ), __( 'Een liggende foto voor computers en een staande voor telefoons.', 'dsb-store-manager' ), 2 );
		DSB_SM_UI::image(
			'dsb[hero][image_desktop]',
			(array) $hero['image_desktop'],
			__( 'Hero, computer', 'dsb-store-manager' ),
			array(
				'recommended' => __( '2400 × 1350 px, liggend, onder 400 kB', 'dsb-store-manager' ),
				'where'       => __( 'Homepage → hero, computer en tablet', 'dsb-store-manager' ),
				'default'     => (array) $hdef['image_desktop'],
				'auto'        => dsb_sm_auto_label( (array) $hero['image_desktop'], (array) $hdef['image_desktop'], __( 'Geen afbeelding', 'dsb-store-manager' ) ),
			)
		);
		DSB_SM_UI::image(
			'dsb[hero][image_mobile]',
			(array) $hero['image_mobile'],
			__( 'Hero, telefoon (mobiele variant)', 'dsb-store-manager' ),
			array(
				'recommended' => __( '1080 × 1920 px, staand, onder 300 kB', 'dsb-store-manager' ),
				'where'       => __( 'Homepage → hero op telefoons', 'dsb-store-manager' ),
				'default'     => (array) $hdef['image_mobile'],
				'auto'        => dsb_sm_auto_label( (array) $hero['image_mobile'], (array) $hdef['image_mobile'], __( 'Geen afbeelding', 'dsb-store-manager' ) ),
			)
		);
		self::group_close();
		self::group_open( 'dsb-media-hero-cards', __( 'Merkkaarten', 'dsb-store-manager' ), __( 'Naam en bestemming van de kaarten pas je aan bij Homepage → Hero.', 'dsb-store-manager' ), count( (array) $hero['cards'] ) );
		foreach ( array_values( (array) $hero['cards'] ) as $i => $card ) {
			$name = 'dsb[hero][cards][' . $i . ']';
			DSB_SM_UI::image(
				$name,
				(array) ( $card['image'] ?? array() ),
				/* translators: %s: brand */
				sprintf( __( 'Merkkaart: %s', 'dsb-store-manager' ), (string) ( $card['label'] ?? '' ) ),
				array(
					'recommended' => __( '480 × 600 px, staand', 'dsb-store-manager' ),
					'where'       => __( 'Homepage → hero, merkkaart', 'dsb-store-manager' ),
					'default'     => dsb_sm_card_default_image( (array) ( $card['link'] ?? array() ) ),
					'auto'        => dsb_sm_auto_label( (array) ( $card['image'] ?? array() ), dsb_sm_card_default_image( (array) ( $card['link'] ?? array() ) ), __( 'Automatisch: een productfoto', 'dsb-store-manager' ) ),
				)
			);
			self::check_field( $name, (string) ( $card['label'] ?? '' ) );
		}
		self::group_close();
		DSB_SM_UI::card_close();

		/* Lifestyle ------------------------------------------------------- */
		DSB_SM_UI::card_open( __( 'Lifestyle', 'dsb-store-manager' ), __( 'De drie overlappende foto’s onder de bestsellers. Leeg = automatisch de foto’s van de eerste bestsellers.', 'dsb-store-manager' ), array( 'id' => 'dsb-media-lifestyle' ) );
		echo '<div class="dsb-media-list">';
		$names = array( __( 'Achterste foto', 'dsb-store-manager' ), __( 'Middelste foto', 'dsb-store-manager' ), __( 'Voorste foto', 'dsb-store-manager' ) );
		for ( $i = 0; $i < 3; $i++ ) {
			DSB_SM_UI::image(
				'dsb[lifestyle][' . $i . ']',
				(array) ( $life['images'][ $i ] ?? array() ),
				$names[ $i ],
				array(
					'recommended' => __( '1200 × 1500 px, staand', 'dsb-store-manager' ),
					'where'       => __( 'Homepage → lifestyle-sectie', 'dsb-store-manager' ),
					'auto'        => __( 'Automatisch: foto van een bestseller', 'dsb-store-manager' ),
				)
			);
		}
		echo '</div>';
		DSB_SM_UI::card_close();

		/* Tiles ----------------------------------------------------------- */
		DSB_SM_UI::card_open( __( 'Tegels', 'dsb-store-manager' ), __( 'Zonder eigen foto kiest de webshop zelf een productfoto uit de collectie.', 'dsb-store-manager' ), array( 'id' => 'dsb-media-tiles' ) );
		$tile_groups = array(
			'brands'     => array( __( 'Shop jouw favoriete merk', 'dsb-store-manager' ), __( 'Homepage → Shop jouw favoriete merk', 'dsb-store-manager' ) ),
			'categories' => array( __( 'Shop per categorie', 'dsb-store-manager' ), __( 'Homepage → Shop per categorie', 'dsb-store-manager' ) ),
		);
		foreach ( $tile_groups as $key => $meta ) {
			$tiles = array_values( (array) ( $home[ $key ]['tiles'] ?? array() ) );
			self::group_open( 'dsb-media-tiles-' . $key, $meta[0], '', count( $tiles ) );
			foreach ( $tiles as $i => $tile ) {
				$name = 'dsb[tiles][' . $key . '][' . $i . ']';
				DSB_SM_UI::image(
					$name,
					(array) ( $tile['image'] ?? array() ),
					/* translators: %s: tile name */
					sprintf( __( 'Tegel: %s', 'dsb-store-manager' ), (string) ( $tile['label'] ?? '' ) ),
					array(
						'recommended' => __( '1200 × 1500 px, staand', 'dsb-store-manager' ),
						'where'       => $meta[1],
						'auto'        => __( 'Automatisch: productfoto uit deze collectie', 'dsb-store-manager' ),
					)
				);
				self::check_field( $name, (string) ( $tile['label'] ?? '' ) );
			}
			self::group_close();
		}
		DSB_SM_UI::card_close();

		/* Navigation ------------------------------------------------------ */
		DSB_SM_UI::card_open( __( 'Navigatie', 'dsb-store-manager' ), __( 'Foto’s in het uitklapmenu op computer en de thumbnails in het mobiele menu.', 'dsb-store-manager' ), array( 'id' => 'dsb-media-nav' ) );
		foreach ( self::menu_labels() as $key => $label ) {
			$items = array_values( (array) ( $menus[ $key ] ?? array() ) );
			if ( ! $items ) {
				continue;
			}
			self::group_open( 'dsb-media-nav-' . $key, $label, '', count( $items ) );
			foreach ( $items as $i => $item ) {
				$name = 'dsb[nav][' . $key . '][' . $i . ']';
				DSB_SM_UI::image(
					$name,
					(array) ( $item['image'] ?? array() ),
					/* translators: %s: menu item */
					sprintf( __( 'Menu-item: %s', 'dsb-store-manager' ), (string) ( $item['label'] ?? '' ) ),
					array(
						'recommended' => __( '600 × 750 px, staand', 'dsb-store-manager' ),
						/* translators: %s: menu name */
						'where'       => sprintf( __( 'Menu → %s', 'dsb-store-manager' ), $label ),
						'auto'        => __( 'Automatisch: productfoto uit deze categorie', 'dsb-store-manager' ),
					)
				);
				self::check_field( $name, (string) ( $item['label'] ?? '' ) );
			}
			self::group_close();
		}
		if ( $featured ) {
			self::group_open( 'dsb-media-nav-brands', __( 'Uitgelichte merken', 'dsb-store-manager' ), __( 'Welke merken uitgelicht zijn, kies je bij Navigatie → Merken.', 'dsb-store-manager' ), count( $featured ) );
			foreach ( $featured as $i => $slug ) {
				$name  = 'dsb[brand_images][' . $i . ']';
				$title = (string) preg_replace( '/ \(\d+\)$/', '', (string) ( $brand_names[ $slug ] ?? $slug ) );
				DSB_SM_UI::image(
					$name,
					$brand_im[ $slug ] ?? dsb_sm_empty_image(),
					/* translators: %s: brand */
					sprintf( __( 'Merk: %s', 'dsb-store-manager' ), $title ),
					array(
						'recommended' => __( '600 × 750 px, staand', 'dsb-store-manager' ),
						'where'       => __( 'Menu → Merken', 'dsb-store-manager' ),
						'auto'        => __( 'Automatisch: productfoto van dit merk', 'dsb-store-manager' ),
					)
				);
				self::check_field( $name, $slug );
			}
			self::group_close();
		}
		DSB_SM_UI::card_close();

		/* Sale ------------------------------------------------------------ */
		DSB_SM_UI::card_open( __( 'Sale', 'dsb-store-manager' ), __( 'Een optionele banner boven de saleproducten op de homepage. Ook bruikbaar voor een campagne.', 'dsb-store-manager' ), array( 'id' => 'dsb-media-sale' ) );
		DSB_SM_UI::image(
			'dsb[sale_banner]',
			(array) ( $home['sale']['banner'] ?? array() ),
			__( 'Salebanner', 'dsb-store-manager' ),
			array(
				'recommended' => __( '2400 × 900 px, liggend', 'dsb-store-manager' ),
				'where'       => __( 'Homepage → Meer stijl voor minder', 'dsb-store-manager' ),
				'auto'        => __( 'Geen banner', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::card_close();

		DSB_SM_Admin::form_close( __( 'Afbeeldingen opslaan', 'dsb-store-manager' ) );

		/* Customer photos (managed under Reviews) ------------------------- */
		DSB_SM_UI::card_open(
			__( 'Klantfoto’s', 'dsb-store-manager' ),
			__( 'Foto’s bij reviews. Alleen echte foto’s van klanten die toestemming gaven; die toestemming en de foto beheer je per review.', 'dsb-store-manager' ),
			array(
				'id'    => 'dsb-media-reviews',
				'aside' => '<a class="dsb-btn dsb-btn--small dsb-btn--primary" href="' . esc_url( DSB_SM_Admin::url( 'dsb-sm-reviews', array( 'action' => 'new' ) ) ) . '">' . esc_html__( 'Klantfoto toevoegen', 'dsb-store-manager' ) . '</a>',
			)
		);
		if ( ! $photos ) {
			DSB_SM_UI::empty_state( __( 'Nog geen klantfoto’s', 'dsb-store-manager' ), __( 'Voeg een review met foto toe. Zonder foto toont de webshop de review als tekst.', 'dsb-store-manager' ) );
		} else {
			echo '<div class="dsb-photo-grid">';
			foreach ( $photos as $review ) {
				$src = wp_get_attachment_image_url( (int) $review['photo'], 'thumbnail' );
				if ( ! $src ) {
					continue;
				}
				$url   = DSB_SM_Admin::url(
					'dsb-sm-reviews',
					array(
						'action' => 'edit',
						'id'     => (int) $review['id'],
					)
				);
				$state = ! $review['consent'] ? __( 'geen toestemming', 'dsb-store-manager' ) : ( $review['published'] ? __( 'online', 'dsb-store-manager' ) : __( 'concept', 'dsb-store-manager' ) );
				echo '<a href="' . esc_url( $url ) . '"><img src="' . esc_url( $src ) . '" alt="" loading="lazy"><span>' . esc_html( ( '' !== $review['name'] ? $review['name'] : __( 'Zonder naam', 'dsb-store-manager' ) ) . ' · ' . $state ) . '</span></a>';
			}
			echo '</div>';
		}
		DSB_SM_UI::card_close();

		/* Product photos (WooCommerce) ------------------------------------ */
		$missing = self::count_products_without_photo();
		DSB_SM_UI::card_open(
			__( 'Productfoto’s', 'dsb-store-manager' ),
			__( 'Productfoto’s horen bij het product zelf: open een product in WooCommerce en kies de productafbeelding en de productgalerij. De webshop gebruikt ze overal automatisch.', 'dsb-store-manager' ),
			array(
				'id'    => 'dsb-media-products',
				'aside' => '<a class="dsb-btn dsb-btn--small" href="' . esc_url( admin_url( 'edit.php?post_type=product' ) ) . '">' . esc_html__( 'Naar producten', 'dsb-store-manager' ) . '</a>',
			)
		);
		if ( $missing > 0 ) {
			/* translators: %d: number of products */
			echo '<p class="dsb-callout dsb-callout--warn">' . esc_html( sprintf( _n( '%d gepubliceerd product heeft nog geen productafbeelding.', '%d gepubliceerde producten hebben nog geen productafbeelding.', $missing, 'dsb-store-manager' ), $missing ) ) . '</p>';
		} else {
			echo '<p class="dsb-callout">' . esc_html__( 'Elk gepubliceerd product heeft een productafbeelding.', 'dsb-store-manager' ) . '</p>';
		}
		DSB_SM_UI::card_close();
	}

	/**
	 * Writes only image fields back. Lists are matched by position and checked
	 * by label, so an image never lands on an item that changed in between.
	 */
	public static function save( array $input ) {
		$stale  = 0;
		$result = array();

		/* Hero */
		$hero   = (array) DSB_SM_Settings::get( 'hero' );
		$before = $hero;
		$hdef   = (array) DSB_SM_Settings::default( 'hero' );
		$h      = (array) ( $input['hero'] ?? array() );
		if ( isset( $h['image_desktop'] ) ) {
			$hero['image_desktop'] = dsb_sm_sanitize_image( $h['image_desktop'], (array) $hdef['image_desktop'] );
		}
		if ( isset( $h['image_mobile'] ) ) {
			$hero['image_mobile'] = dsb_sm_sanitize_image( $h['image_mobile'], (array) $hdef['image_mobile'] );
		}
		foreach ( (array) ( $h['cards'] ?? array() ) as $i => $raw ) {
			$i = (int) $i;
			if ( ! isset( $hero['cards'][ $i ] ) || (string) ( $raw['_check'] ?? '' ) !== (string) ( $hero['cards'][ $i ]['label'] ?? '' ) ) {
				++$stale;
				continue;
			}
			$hero['cards'][ $i ]['image'] = dsb_sm_sanitize_image( $raw, dsb_sm_card_default_image( (array) ( $hero['cards'][ $i ]['link'] ?? array() ) ) );
		}
		if ( $hero !== $before ) {
			$result['hero'] = $hero;
		}

		/* Lifestyle */
		$life   = (array) DSB_SM_Settings::get( 'lifestyle' );
		$before = $life;
		$images = array_values( (array) ( $life['images'] ?? array() ) );
		for ( $i = 0; $i < 3; $i++ ) {
			if ( isset( $input['lifestyle'][ $i ] ) ) {
				$images[ $i ] = dsb_sm_sanitize_image( $input['lifestyle'][ $i ] );
			} elseif ( ! isset( $images[ $i ] ) ) {
				$images[ $i ] = dsb_sm_empty_image();
			}
		}
		$life['images'] = array_slice( $images, 0, 3 );
		if ( $life !== $before ) {
			$result['lifestyle'] = $life;
		}

		/* Homepage tiles + sale banner */
		$home   = (array) DSB_SM_Settings::get( 'homepage' );
		$before = $home;
		foreach ( array( 'brands', 'categories' ) as $key ) {
			foreach ( (array) ( $input['tiles'][ $key ] ?? array() ) as $i => $raw ) {
				$i = (int) $i;
				if ( ! isset( $home[ $key ]['tiles'][ $i ] ) || (string) ( $raw['_check'] ?? '' ) !== (string) ( $home[ $key ]['tiles'][ $i ]['label'] ?? '' ) ) {
					++$stale;
					continue;
				}
				$home[ $key ]['tiles'][ $i ]['image'] = dsb_sm_sanitize_image( $raw );
			}
		}
		if ( isset( $input['sale_banner'] ) ) {
			$home['sale']['banner'] = dsb_sm_sanitize_image( $input['sale_banner'] );
		}
		if ( $home !== $before ) {
			$result['homepage'] = $home;
		}

		/* Navigation: menu images + featured brand images */
		$nav    = (array) DSB_SM_Settings::get( 'navigation' );
		$before = $nav;
		foreach ( array( 'heren', 'dames', 'common' ) as $key ) {
			foreach ( (array) ( $input['nav'][ $key ] ?? array() ) as $i => $raw ) {
				$i = (int) $i;
				if ( ! isset( $nav['menus'][ $key ][ $i ] ) || (string) ( $raw['_check'] ?? '' ) !== (string) ( $nav['menus'][ $key ][ $i ]['label'] ?? '' ) ) {
					++$stale;
					continue;
				}
				$nav['menus'][ $key ][ $i ]['image'] = dsb_sm_sanitize_image( $raw );
			}
		}
		if ( isset( $input['brand_images'] ) ) {
			$featured = array_values( array_map( 'strval', (array) ( $nav['brands']['featured'] ?? array() ) ) );
			$kept     = array();
			foreach ( (array) ( $nav['brands']['images'] ?? array() ) as $row ) {
				if ( ! empty( $row['brand'] ) ) {
					$kept[ (string) $row['brand'] ] = $row;
				}
			}
			foreach ( (array) $input['brand_images'] as $i => $raw ) {
				$slug = (string) ( $featured[ (int) $i ] ?? '' );
				if ( '' === $slug || (string) ( $raw['_check'] ?? '' ) !== $slug ) {
					++$stale;
					continue;
				}
				$image = dsb_sm_sanitize_image( $raw );
				if ( (int) $image['id'] > 0 ) {
					$kept[ $slug ] = array(
						'brand' => $slug,
						'image' => $image,
					);
				} else {
					unset( $kept[ $slug ] );
				}
			}
			$nav['brands']['images'] = array_values( $kept );
		}
		if ( $nav !== $before ) {
			$result['navigation'] = $nav;
		}

		if ( $stale ) {
			DSB_SM_Admin::notice( __( 'Een deel van de pagina was intussen elders aangepast (bijvoorbeeld een menu-item hernoemd). Die afbeeldingen zijn niet opgeslagen: kies ze opnieuw.', 'dsb-store-manager' ), 'warning' );
		}
		return $result;
	}
}

DSB_SM_Media_Page::init();
