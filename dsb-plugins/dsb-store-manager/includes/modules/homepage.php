<?php
/**
 * Homepage builder: not a page builder, but one form per part of the existing
 * DSB homepage. Every tab edits a slice of the 'hero', 'homepage',
 * 'lifestyle' or 'faq' settings areas and keeps the rest of the area as is.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Homepage_Page {

	public const PAGE = 'dsb-sm-homepage';

	public static function init(): void {
		DSB_SM_Admin::register_page( self::PAGE, array( self::class, 'render' ) );
		DSB_SM_Admin::register_saver( 'home_hero', array( self::class, 'save_hero' ) );
		DSB_SM_Admin::register_saver( 'home_sections', array( self::class, 'save_sections' ) );
		DSB_SM_Admin::register_saver( 'home_products', array( self::class, 'save_products' ) );
		DSB_SM_Admin::register_saver( 'home_lifestyle', array( self::class, 'save_lifestyle' ) );
		DSB_SM_Admin::register_saver( 'home_tiles', array( self::class, 'save_tiles' ) );
		DSB_SM_Admin::register_saver( 'home_reviews_sale', array( self::class, 'save_reviews_sale' ) );
		DSB_SM_Admin::register_saver( 'home_faq', array( self::class, 'save_faq' ) );
		DSB_SM_Admin::register_saver( 'home_final', array( self::class, 'save_final' ) );
		DSB_SM_Admin::register_saver( 'home_extra', array( self::class, 'save_extra' ) );
	}

	public static function tabs(): array {
		return array(
			'hero'         => __( 'Hero', 'dsb-store-manager' ),
			'secties'      => __( 'Secties', 'dsb-store-manager' ),
			'producten'    => __( 'Bestsellers & nieuw', 'dsb-store-manager' ),
			'lifestyle'    => __( 'Lifestyle', 'dsb-store-manager' ),
			'tegels'       => __( 'Merken & categorieën', 'dsb-store-manager' ),
			'reviews-sale' => __( 'Reviews & sale', 'dsb-store-manager' ),
			'faq'          => __( 'FAQ', 'dsb-store-manager' ),
			'afsluiter'    => __( 'Afsluiter', 'dsb-store-manager' ),
			'extra'        => __( 'Extra secties', 'dsb-store-manager' ),
		);
	}

	/** Every homepage section, in the default order, with a plain explanation. */
	public static function sections(): array {
		return array(
			'hero'        => array( __( 'Hero', 'dsb-store-manager' ), __( 'Campagnefoto met de zes merkkaarten. Staat altijd bovenaan.', 'dsb-store-manager' ) ),
			'bestsellers' => array( __( 'Onze bestsellers', 'dsb-store-manager' ), __( 'Productcarrousel met filter op merk.', 'dsb-store-manager' ) ),
			'lifestyle'   => array( __( 'Lifestyle & voordelen', 'dsb-store-manager' ), __( 'Drie overlappende foto’s met jullie voordelen en twee knoppen.', 'dsb-store-manager' ) ),
			'brands'      => array( __( 'Shop jouw favoriete merk', 'dsb-store-manager' ), __( 'Tegels per merk of collectie.', 'dsb-store-manager' ) ),
			'new'         => array( __( 'Nieuw binnen', 'dsb-store-manager' ), __( 'Productcarrousel met de nieuwste items.', 'dsb-store-manager' ) ),
			'categories'  => array( __( 'Shop per categorie', 'dsb-store-manager' ), __( 'Tegels voor sneakers, loafers, kleding en meer.', 'dsb-store-manager' ) ),
			'reviews'     => array( __( 'Gedragen door onze klanten', 'dsb-store-manager' ), __( 'Klantfoto’s en reviews uit Reviews.', 'dsb-store-manager' ) ),
			'sale'        => array( __( 'Meer stijl voor minder', 'dsb-store-manager' ), __( 'Saleproducten, met een optionele banner.', 'dsb-store-manager' ) ),
			'faq'         => array( __( 'Veelgestelde vragen', 'dsb-store-manager' ), __( 'De vragen uit het tabblad FAQ.', 'dsb-store-manager' ) ),
			'final_cta'   => array( __( 'Afsluiter', 'dsb-store-manager' ), __( 'De laatste oproep onderaan de pagina.', 'dsb-store-manager' ) ),
			'spotlight'   => array( __( 'Uitgelicht model', 'dsb-store-manager' ), __( 'Eén schoen die rond draait, met een korte tekst.', 'dsb-store-manager' ) ),
			'comparison'  => array( __( 'Vergelijking', 'dsb-store-manager' ), __( 'Waarom bij DripStoreBro: een vergelijking in twee kolommen.', 'dsb-store-manager' ) ),
			'steps'       => array( __( 'Van bestelling tot voordeur', 'dsb-store-manager' ), __( 'Vier stappen: kiezen, bestellen, bezorgen, service.', 'dsb-store-manager' ) ),
		);
	}

	public static function render(): void {
		$tab = DSB_SM_Admin::current_tab( 'hero' );
		if ( ! array_key_exists( $tab, self::tabs() ) ) {
			$tab = 'hero';
		}

		DSB_SM_Admin::header(
			__( 'Homepage', 'dsb-store-manager' ),
			__( 'Pas teksten, foto’s, knoppen en de volgorde van de homepage aan. Wat je opslaat staat na het bijwerken direct op de webshop.', 'dsb-store-manager' )
		);
		DSB_SM_Admin::tabs( self::PAGE, self::tabs(), $tab );

		switch ( $tab ) {
			case 'secties':
				self::render_sections();
				break;
			case 'producten':
				self::render_products();
				break;
			case 'lifestyle':
				self::render_lifestyle();
				break;
			case 'tegels':
				self::render_tiles();
				break;
			case 'reviews-sale':
				self::render_reviews_sale();
				break;
			case 'faq':
				self::render_faq();
				break;
			case 'afsluiter':
				self::render_final();
				break;
			case 'extra':
				self::render_extra();
				break;
			default:
				self::render_hero();
		}
	}

	/* ------------------------------------------------------------------ */
	/* Hero                                                                 */
	/* ------------------------------------------------------------------ */

	private static function render_hero(): void {
		$hero = (array) DSB_SM_Settings::get( 'hero' );
		$def  = (array) DSB_SM_Settings::default( 'hero' );

		DSB_SM_Admin::form_open( 'home_hero', self::PAGE, 'hero' );
		echo '<div class="dsb-hero-layout"><div>';

		DSB_SM_UI::card_open( __( 'Achtergrondfoto', 'dsb-store-manager' ), __( 'Eén foto voor computers (liggend) en één voor telefoons (staand). Kies met het focuspunt welk deel altijd in beeld blijft.', 'dsb-store-manager' ) );
		DSB_SM_UI::image(
			'dsb[image_desktop]',
			(array) $hero['image_desktop'],
			__( 'Computer', 'dsb-store-manager' ),
			array(
				'recommended' => __( '2400 × 1350 px, liggend, onder 400 kB', 'dsb-store-manager' ),
				'where'       => __( 'Homepage → hero, schermen breder dan een tablet', 'dsb-store-manager' ),
				'default'     => (array) $def['image_desktop'],
				'auto'        => dsb_sm_auto_label( (array) $hero['image_desktop'], (array) $def['image_desktop'], __( 'Geen afbeelding', 'dsb-store-manager' ) ),
			)
		);
		echo '<div style="height:20px"></div>';
		DSB_SM_UI::image(
			'dsb[image_mobile]',
			(array) $hero['image_mobile'],
			__( 'Telefoon', 'dsb-store-manager' ),
			array(
				'recommended' => __( '1080 × 1920 px, staand, onder 300 kB', 'dsb-store-manager' ),
				'where'       => __( 'Homepage → hero op telefoons', 'dsb-store-manager' ),
				'default'     => (array) $def['image_mobile'],
				'auto'        => dsb_sm_auto_label( (array) $hero['image_mobile'], (array) $def['image_mobile'], __( 'Geen afbeelding', 'dsb-store-manager' ) ),
			)
		);
		echo '<div style="height:20px"></div>';
		echo '<div class="dsb-field"><span class="dsb-field__label">' . esc_html__( 'Tekstkleur', 'dsb-store-manager' ) . '</span><div class="dsb-radio-cards">';
		foreach ( array(
			'dark'  => array( __( 'Donkere tekst op een lichte foto', 'dsb-store-manager' ), __( 'Voor lichte foto’s, zoals een gevel bij daglicht.', 'dsb-store-manager' ) ),
			'light' => array( __( 'Lichte tekst op een donkere foto', 'dsb-store-manager' ), __( 'Voor donkere of avondfoto’s, zoals de huidige boetiekfoto.', 'dsb-store-manager' ) ),
		) as $val => $text ) {
			printf(
				'<label><input type="radio" name="dsb[tone]" value="%1$s"%2$s><span><strong>%3$s</strong><span>%4$s</span></span></label>',
				esc_attr( $val ),
				checked( (string) $hero['tone'], $val, false ),
				esc_html( $text[0] ),
				esc_html( $text[1] )
			);
		}
		echo '</div></div><div style="height:16px"></div>';
		dsb_sm_range_field( 'dsb[overlay]', (int) $hero['overlay'], __( 'Overlay achter de tekst', 'dsb-store-manager' ), 0, 80, 5, '%', __( 'Een zachte waas achter de tekst voor leesbaarheid. Zo laag mogelijk, zo hoog als nodig.', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Kop en tekst', 'dsb-store-manager' ), __( 'De tweede regel krijgt de glanzende bordeauxkleur.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[headline_1]', $hero['headline_1'], __( 'Kop, eerste regel', 'dsb-store-manager' ), array( 'maxlength' => 60, 'required' => true ) );
		DSB_SM_UI::text( 'dsb[headline_2]', $hero['headline_2'], __( 'Kop, tweede regel', 'dsb-store-manager' ), array( 'maxlength' => 60, 'required' => true ) );
		DSB_SM_UI::textarea( 'dsb[subheadline]', $hero['subheadline'], __( 'Subkop', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 220, 'wide' => true, 'help' => __( 'Eén of twee korte zinnen.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:16px"></div>';
		DSB_SM_UI::grid_open( 4 );
		DSB_SM_UI::color( 'dsb[highlight_from]', (string) $hero['highlight_from'], __( 'Glans: begin', 'dsb-store-manager' ) );
		DSB_SM_UI::color( 'dsb[highlight_to]', (string) $hero['highlight_to'], __( 'Glans: eind', 'dsb-store-manager' ) );
		DSB_SM_UI::color( 'dsb[highlight_glint]', (string) $hero['highlight_glint'], __( 'Glans: lichtpunt', 'dsb-store-manager' ) );
		DSB_SM_UI::toggle( 'dsb[shimmer]', (bool) $hero['shimmer'], __( 'Glans beweegt', 'dsb-store-manager' ), __( 'Langzaam; staat stil voor bezoekers die minder beweging willen.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Knoppen', 'dsb-store-manager' ), __( 'De eerste knop is de belangrijkste en valt het meest op.', 'dsb-store-manager' ) );
		dsb_sm_cta_fields( 'dsb[cta_primary]', (array) $hero['cta_primary'], __( 'Hoofdknop', 'dsb-store-manager' ) );
		dsb_sm_cta_fields( 'dsb[cta_secondary]', (array) $hero['cta_secondary'], __( 'Tweede knop', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Voordelen onder de knoppen', 'dsb-store-manager' ), __( 'Maximaal drie korte regels met een klein icoon.', 'dsb-store-manager' ) );
		dsb_sm_usp_fields( 'dsb[usps]', (array) $hero['usps'], 3, DSB_SM_UI::template_hint() . ' ' . __( 'Laat een regel leeg om hem weg te laten.', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Merkkaarten', 'dsb-store-manager' ), __( 'Zes kaarten, drie naast elkaar in twee rijen, op elk scherm. Sleep om de volgorde te veranderen.', 'dsb-store-manager' ) );
		echo '<div data-dsb-cards>';
		DSB_SM_UI::sortable_open();
		foreach ( array_values( (array) $hero['cards'] ) as $i => $card ) {
			$card   = (array) $card;
			$prefix = 'dsb[cards][' . $i . ']';
			$on     = ! empty( $card['enabled'] );
			DSB_SM_UI::sortable_item_open(
				$prefix,
				$i,
				(string) ( $card['label'] ?? '' ),
				array(
					'thumb' => dsb_sm_image_preview_src( (array) ( $card['image'] ?? array() ), 'thumbnail' ),
					'meta'  => $on ? '' : DSB_SM_UI::badge( __( 'Verborgen', 'dsb-store-manager' ) ),
				)
			);
			DSB_SM_UI::toggle( $prefix . '[enabled]', $on, __( 'Tonen op de homepage', 'dsb-store-manager' ) );
			DSB_SM_UI::grid_open( 2 );
			dsb_sm_title_field( $prefix . '[label]', (string) ( $card['label'] ?? '' ), __( 'Naam op de kaart', 'dsb-store-manager' ), __( 'Kort: de merknaam.', 'dsb-store-manager' ), 24 );
			DSB_SM_UI::text( $prefix . '[title]', $card['title'] ?? '', __( 'Volledige titel', 'dsb-store-manager' ), array( 'maxlength' => 60, 'help' => __( 'Voor schermlezers en grote schermen, bijvoorbeeld “Shop Nike”.', 'dsb-store-manager' ) ) );
			DSB_SM_UI::grid_close();
			echo '<div style="height:12px"></div>';
			DSB_SM_UI::link( $prefix . '[link]', (array) ( $card['link'] ?? array() ), __( 'Gaat naar', 'dsb-store-manager' ), array( 'help' => __( 'Kies bij voorkeur een merk of collectie: dan hoef je geen link te kopiëren.', 'dsb-store-manager' ) ) );
			echo '<div style="height:12px"></div>';
			DSB_SM_UI::image(
				$prefix . '[image]',
				(array) ( $card['image'] ?? array() ),
				__( 'Foto', 'dsb-store-manager' ),
				array(
					'recommended' => __( '480 × 600 px, staand, product goed in beeld', 'dsb-store-manager' ),
					'where'       => __( 'Homepage → hero, merkkaart', 'dsb-store-manager' ),
					'default'     => dsb_sm_card_default_image( (array) ( $card['link'] ?? array() ) ),
					'auto'        => dsb_sm_auto_label( (array) ( $card['image'] ?? array() ), dsb_sm_card_default_image( (array) ( $card['link'] ?? array() ) ), __( 'Automatisch: een productfoto', 'dsb-store-manager' ) ),
				)
			);
			DSB_SM_UI::sortable_item_close();
		}
		DSB_SM_UI::sortable_close();
		echo '</div>';
		DSB_SM_UI::card_close();

		echo '</div><aside class="dsb-hero-layout__aside">';
		DSB_SM_UI::card_open( __( 'Voorbeeld', 'dsb-store-manager' ), __( 'Zo staan de kaarten in de hero.', 'dsb-store-manager' ) );
		echo '<div class="dsb-preview-grid" data-dsb-card-preview aria-hidden="true">';
		foreach ( (array) $hero['cards'] as $card ) {
			$src = dsb_sm_image_preview_src( (array) ( $card['image'] ?? array() ) );
			echo '<div class="dsb-preview-card' . ( empty( $card['enabled'] ) ? ' is-off' : '' ) . '">';
			if ( '' !== $src ) {
				$img = (array) ( $card['image'] ?? array() );
				printf( '<img src="%1$s" alt="" style="object-position:%2$d%% %3$d%%">', esc_url( $src ), (int) ( $img['focal_x'] ?? 50 ), (int) ( $img['focal_y'] ?? 50 ) );
			}
			echo '<span>' . esc_html( (string) ( $card['label'] ?? '' ) ) . '</span></div>';
		}
		echo '</div><p class="dsb-preview-caption">' . esc_html__( 'Verborgen kaarten zijn doorzichtig. De webshop toont alleen de zichtbare.', 'dsb-store-manager' ) . '</p>';
		if ( '' === (string) get_option( 'dsb_sm_storefront_url', '' ) ) {
			echo '<p class="dsb-help">' . esc_html__( 'Standaardfoto’s staan op de webshop. Vul onder Winkelinstellingen → Koppeling het webshopadres in om ze hier te zien.', 'dsb-store-manager' ) . '</p>';
		}
		DSB_SM_UI::card_close();
		echo '</aside></div>';

		DSB_SM_Admin::form_close();
	}

	public static function save_hero( array $input ) {
		$out = (array) DSB_SM_Settings::get( 'hero' );
		$def = (array) DSB_SM_Settings::default( 'hero' );

		$h1 = dsb_sm_text( $input['headline_1'] ?? '', 60 );
		$h2 = dsb_sm_text( $input['headline_2'] ?? '', 60 );
		if ( '' === $h1 || '' === $h2 ) {
			return new WP_Error( 'dsb_headline', __( 'Vul beide regels van de kop in. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}

		$out['image_desktop']   = dsb_sm_sanitize_image( $input['image_desktop'] ?? array(), (array) $def['image_desktop'] );
		$out['image_mobile']    = dsb_sm_sanitize_image( $input['image_mobile'] ?? array(), (array) $def['image_mobile'] );
		$out['tone']            = 'light' === ( $input['tone'] ?? '' ) ? 'light' : 'dark';
		$out['overlay']         = dsb_sm_int( $input['overlay'] ?? 40, 0, 80, 40 );
		$out['headline_1']      = $h1;
		$out['headline_2']      = $h2;
		$out['subheadline']     = dsb_sm_textarea( $input['subheadline'] ?? '', 220 );
		$out['highlight_from']  = strtoupper( dsb_sm_color( $input['highlight_from'] ?? '', (string) $def['highlight_from'] ) );
		$out['highlight_to']    = strtoupper( dsb_sm_color( $input['highlight_to'] ?? '', (string) $def['highlight_to'] ) );
		$out['highlight_glint'] = strtoupper( dsb_sm_color( $input['highlight_glint'] ?? '', (string) $def['highlight_glint'] ) );
		$out['shimmer']         = dsb_sm_bool( $input['shimmer'] ?? false );
		$out['cta_primary']     = dsb_sm_sanitize_cta( $input['cta_primary'] ?? array(), (array) $def['cta_primary'] );
		$out['cta_secondary']   = dsb_sm_sanitize_cta( $input['cta_secondary'] ?? array(), (array) $def['cta_secondary'] );
		$out['usps']            = dsb_sm_sanitize_usps( $input['usps'] ?? array(), 3 );

		$cards = array();
		foreach ( dsb_sm_sorted_items( $input['cards'] ?? array() ) as $card ) {
			$label = dsb_sm_text( $card['label'] ?? '', 24 );
			if ( '' === $label ) {
				continue;
			}
			$link    = dsb_sm_link( $card['link'] ?? array() );
			$title   = dsb_sm_text( $card['title'] ?? '', 60 );
			$cards[] = array(
				'enabled' => dsb_sm_bool( $card['enabled'] ?? false ),
				'label'   => $label,
				/* translators: %s: brand name */
				'title'   => '' !== $title ? $title : sprintf( __( 'Shop %s', 'dsb-store-manager' ), $label ),
				'link'    => $link,
				'image'   => dsb_sm_sanitize_image( $card['image'] ?? array(), dsb_sm_card_default_image( $link ) ),
			);
			if ( count( $cards ) >= 6 ) {
				break;
			}
		}
		if ( count( $cards ) < 6 ) {
			DSB_SM_Admin::notice( __( 'Een merkkaart zonder naam is weggelaten. De hero werkt het mooist met zes kaarten.', 'dsb-store-manager' ), 'warning' );
		}
		$out['cards'] = $cards;

		dsb_sm_warn_dropped_links();
		return array( 'hero' => $out );
	}

	/* ------------------------------------------------------------------ */
	/* Sections                                                             */
	/* ------------------------------------------------------------------ */

	private static function render_sections(): void {
		$home     = (array) DSB_SM_Settings::get( 'homepage' );
		$labels   = self::sections();
		$sections = array();
		foreach ( (array) $home['sections'] as $section ) {
			$id = (string) ( $section['id'] ?? '' );
			if ( isset( $labels[ $id ] ) && 'hero' !== $id ) {
				$sections[ $id ] = ! empty( $section['enabled'] );
			}
		}
		foreach ( array_keys( $labels ) as $id ) {
			if ( 'hero' !== $id && ! isset( $sections[ $id ] ) ) {
				$sections[ $id ] = false;
			}
		}

		DSB_SM_Admin::form_open( 'home_sections', self::PAGE, 'secties' );
		DSB_SM_UI::card_open( __( 'Volgorde en zichtbaarheid', 'dsb-store-manager' ), __( 'Sleep de secties in de gewenste volgorde en zet uit wat je (even) niet wilt tonen. De header, de aankondigingsbalk en de footer staan altijd op hun plek.', 'dsb-store-manager' ) );

		echo '<div class="dsb-section-fixed"><span class="dsb-sort__handle" aria-hidden="true" style="visibility:hidden">⠿</span><span><span class="dsb-section-fixed__title">' . esc_html( $labels['hero'][0] ) . '</span><p class="dsb-section-desc">' . esc_html( $labels['hero'][1] ) . '</p></span><span style="margin-left:auto">' . DSB_SM_UI::badge( __( 'Altijd eerst', 'dsb-store-manager' ), 'accent' ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.

		echo '<div class="dsb-sort" data-dsb-sort><ol class="dsb-sort__list" data-dsb-sort-list>';
		$i = 0;
		foreach ( $sections as $id => $on ) {
			$name = 'dsb[sections][' . $i . ']';
			echo '<li class="dsb-sort__item' . ( $on ? '' : ' is-disabled' ) . '" data-dsb-sort-item><div class="dsb-sort__bar">';
			echo '<span class="dsb-sort__handle" data-dsb-drag draggable="true" title="' . esc_attr__( 'Sleep om te verplaatsen', 'dsb-store-manager' ) . '" aria-hidden="true">⠿</span>';
			echo '<span style="flex:1 1 auto;min-width:0"><span class="dsb-sort__title" style="display:block">' . esc_html( $labels[ $id ][0] ) . '</span><p class="dsb-section-desc">' . esc_html( $labels[ $id ][1] ) . '</p></span>';
			DSB_SM_UI::toggle( $name . '[enabled]', $on, __( 'Tonen', 'dsb-store-manager' ) );
			echo '<span class="dsb-sort__tools">';
			echo '<button type="button" class="dsb-icon-btn" data-dsb-move="up" aria-label="' . esc_attr( sprintf( /* translators: %s: section */ __( '%s omhoog', 'dsb-store-manager' ), $labels[ $id ][0] ) ) . '">↑</button>';
			echo '<button type="button" class="dsb-icon-btn" data-dsb-move="down" aria-label="' . esc_attr( sprintf( /* translators: %s: section */ __( '%s omlaag', 'dsb-store-manager' ), $labels[ $id ][0] ) ) . '">↓</button>';
			echo '</span></div>';
			printf( '<input type="hidden" name="%1$s[_order]" value="%2$d" data-dsb-order><input type="hidden" name="%1$s[id]" value="%3$s">', esc_attr( $name ), (int) $i, esc_attr( $id ) );
			echo '</li>';
			++$i;
		}
		echo '</ol></div>';
		DSB_SM_UI::card_close();
		DSB_SM_Admin::form_close();
	}

	public static function save_sections( array $input ) {
		$known = array_keys( self::sections() );
		$out   = array(
			array(
				'id'      => 'hero',
				'enabled' => true,
			),
		);
		$seen  = array( 'hero' );
		foreach ( dsb_sm_sorted_items( $input['sections'] ?? array() ) as $item ) {
			$id = sanitize_key( (string) ( $item['id'] ?? '' ) );
			if ( ! in_array( $id, $known, true ) || in_array( $id, $seen, true ) ) {
				continue;
			}
			$seen[] = $id;
			$out[]  = array(
				'id'      => $id,
				'enabled' => dsb_sm_bool( $item['enabled'] ?? false ),
			);
		}
		foreach ( $known as $id ) {
			if ( ! in_array( $id, $seen, true ) ) {
				$out[] = array(
					'id'      => $id,
					'enabled' => false,
				);
			}
		}
		$home             = (array) DSB_SM_Settings::get( 'homepage' );
		$home['sections'] = $out;
		dsb_sm_warn_dropped_links();
		return array( 'homepage' => $home );
	}

	/* ------------------------------------------------------------------ */
	/* Bestsellers & nieuw                                                  */
	/* ------------------------------------------------------------------ */

	private static function render_products(): void {
		$home = (array) DSB_SM_Settings::get( 'homepage' );
		$best = (array) $home['bestsellers'];
		$new  = (array) $home['new'];

		DSB_SM_Admin::form_open( 'home_products', self::PAGE, 'producten' );

		DSB_SM_UI::card_open( __( 'Onze bestsellers', 'dsb-store-manager' ), __( 'Gebruik deze sectie alleen voor producten die echt het best verkopen.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[bestsellers][title]', $best['title'], __( 'Titel', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		DSB_SM_UI::select( 'dsb[bestsellers][category]', $best['category'], dsb_sm_category_choices( __( '— Geen categorie —', 'dsb-store-manager' ) ), __( 'Categorie met bestsellers', 'dsb-store-manager' ) );
		DSB_SM_UI::textarea( 'dsb[bestsellers][text]', $best['text'], __( 'Korte tekst', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 200, 'wide' => true ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:16px"></div>';
		dsb_sm_product_search_field( 'dsb[bestsellers][product_ids]', array_map( 'intval', (array) $best['product_ids'] ), __( 'Of kies zelf de producten', 'dsb-store-manager' ), true, __( 'Kies je hier producten, dan toont de sectie precies deze, in deze volgorde. Leeg = de categorie hierboven.', 'dsb-store-manager' ) );
		echo '<div style="height:16px"></div>';
		DSB_SM_UI::toggle( 'dsb[bestsellers][brand_filter]', (bool) $best['brand_filter'], __( 'Filter op merk tonen', 'dsb-store-manager' ), __( 'Knoppen boven de carrousel om op merk te filteren.', 'dsb-store-manager' ) );
		echo '<div style="height:16px"></div>';
		dsb_sm_cta_fields( 'dsb[bestsellers][cta]', (array) $best['cta'], __( 'Link onder de sectie', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Nieuw binnen', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[new][title]', $new['title'], __( 'Titel', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		DSB_SM_UI::select( 'dsb[new][category]', $new['category'], dsb_sm_category_choices( __( '— Nieuwste producten van de hele winkel —', 'dsb-store-manager' ) ), __( 'Categorie', 'dsb-store-manager' ) );
		DSB_SM_UI::textarea( 'dsb[new][text]', $new['text'], __( 'Korte tekst', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 200, 'wide' => true ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:16px"></div>';
		dsb_sm_cta_fields( 'dsb[new][cta]', (array) $new['cta'], __( 'Link onder de sectie', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_Admin::form_close();
	}

	public static function save_products( array $input ) {
		$home = (array) DSB_SM_Settings::get( 'homepage' );
		$def  = (array) DSB_SM_Settings::default( 'homepage' );
		$b    = (array) ( $input['bestsellers'] ?? array() );
		$n    = (array) ( $input['new'] ?? array() );

		$best_cat = dsb_sm_sanitize_category( $b['category'] ?? '' );
		$best_ids = dsb_sm_sanitize_product_ids( $b['product_ids'] ?? array(), 24 );
		if ( '' === $best_cat && ! $best_ids ) {
			return new WP_Error( 'dsb_best', __( 'Kies voor de bestsellers een categorie of zelf een paar producten.', 'dsb-store-manager' ) );
		}

		$home['bestsellers'] = array(
			'title'        => self::text_or( $b['title'] ?? '', $def['bestsellers']['title'], 60 ),
			'text'         => dsb_sm_textarea( $b['text'] ?? '', 200 ),
			'category'     => $best_cat,
			'product_ids'  => $best_ids,
			'brand_filter' => dsb_sm_bool( $b['brand_filter'] ?? false ),
			'cta'          => dsb_sm_sanitize_cta( $b['cta'] ?? array(), (array) $def['bestsellers']['cta'] ),
		);
		$home['new']         = array(
			'title'    => self::text_or( $n['title'] ?? '', $def['new']['title'], 60 ),
			'text'     => dsb_sm_textarea( $n['text'] ?? '', 200 ),
			'category' => dsb_sm_sanitize_category( $n['category'] ?? '' ),
			'cta'      => dsb_sm_sanitize_cta( $n['cta'] ?? array(), (array) $def['new']['cta'] ),
		);
		dsb_sm_warn_dropped_links();
		return array( 'homepage' => $home );
	}

	private static function text_or( $value, $fallback, int $max ): string {
		$value = dsb_sm_text( $value, $max );
		return '' !== $value ? $value : (string) $fallback;
	}

	/* ------------------------------------------------------------------ */
	/* Lifestyle                                                            */
	/* ------------------------------------------------------------------ */

	private static function render_lifestyle(): void {
		$life = (array) DSB_SM_Settings::get( 'lifestyle' );

		DSB_SM_Admin::form_open( 'home_lifestyle', self::PAGE, 'lifestyle' );

		DSB_SM_UI::card_open( __( 'Tekst', 'dsb-store-manager' ), __( 'De sectie met drie overlappende foto’s, onder de bestsellers.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[headline_1]', $life['headline_1'], __( 'Kop, eerste regel', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		DSB_SM_UI::text( 'dsb[headline_2]', $life['headline_2'], __( 'Kop, tweede regel (cursief)', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		DSB_SM_UI::textarea( 'dsb[text]', $life['text'], __( 'Introductie', 'dsb-store-manager' ), array( 'rows' => 3, 'maxlength' => 300, 'wide' => true ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Voordelen', 'dsb-store-manager' ), __( 'Drie of vier korte voordelen. Laat een regel leeg om hem weg te laten.', 'dsb-store-manager' ) );
		dsb_sm_usp_fields( 'dsb[usps]', (array) $life['usps'], 4 );
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Knoppen', 'dsb-store-manager' ) );
		dsb_sm_cta_fields( 'dsb[cta_primary]', (array) $life['cta_primary'], __( 'Hoofdknop', 'dsb-store-manager' ) );
		dsb_sm_cta_fields( 'dsb[cta_secondary]', (array) $life['cta_secondary'], __( 'Tweede knop', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Foto’s', 'dsb-store-manager' ), __( 'Drie foto’s die over elkaar heen liggen. Leeg = automatisch de foto’s van de eerste bestsellers.', 'dsb-store-manager' ) );
		$names = array( __( 'Achterste foto', 'dsb-store-manager' ), __( 'Middelste foto', 'dsb-store-manager' ), __( 'Voorste foto', 'dsb-store-manager' ) );
		for ( $i = 0; $i < 3; $i++ ) {
			DSB_SM_UI::image(
				'dsb[images][' . $i . ']',
				(array) ( $life['images'][ $i ] ?? array() ),
				$names[ $i ],
				array(
					'recommended' => __( '1200 × 1500 px, staand', 'dsb-store-manager' ),
					'where'       => __( 'Homepage → lifestyle-sectie', 'dsb-store-manager' ),
					'auto'        => __( 'Automatisch: foto van een bestseller', 'dsb-store-manager' ),
				)
			);
			echo '<div style="height:16px"></div>';
		}
		$customers = (string) ( DSB_SM_Settings::get( 'commerce' )['customers_served'] ?? '' );
		DSB_SM_UI::toggle(
			'dsb[show_badge]',
			(bool) $life['show_badge'],
			__( 'Toon de beker met het aantal klanten', 'dsb-store-manager' ),
			/* translators: %s: number of customers, e.g. 6.500+ */
			sprintf( __( 'Toont “%s tevreden klanten” op de foto’s. Het getal pas je aan bij Winkelinstellingen.', 'dsb-store-manager' ), $customers )
		);
		DSB_SM_UI::card_close();

		DSB_SM_Admin::form_close();
	}

	public static function save_lifestyle( array $input ) {
		$life = (array) DSB_SM_Settings::get( 'lifestyle' );
		$def  = (array) DSB_SM_Settings::default( 'lifestyle' );

		$life['headline_1']    = self::text_or( $input['headline_1'] ?? '', $def['headline_1'], 60 );
		$life['headline_2']    = dsb_sm_text( $input['headline_2'] ?? '', 60 );
		$life['text']          = dsb_sm_textarea( $input['text'] ?? '', 300 );
		$life['usps']          = dsb_sm_sanitize_usps( $input['usps'] ?? array(), 4 );
		$life['cta_primary']   = dsb_sm_sanitize_cta( $input['cta_primary'] ?? array(), (array) $def['cta_primary'] );
		$life['cta_secondary'] = dsb_sm_sanitize_cta( $input['cta_secondary'] ?? array(), (array) $def['cta_secondary'] );
		$images                = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$images[] = dsb_sm_sanitize_image( $input['images'][ $i ] ?? array() );
		}
		$life['images']     = $images;
		$life['show_badge'] = dsb_sm_bool( $input['show_badge'] ?? false );
		dsb_sm_warn_dropped_links();
		return array( 'lifestyle' => $life );
	}

	/* ------------------------------------------------------------------ */
	/* Brand and category tiles                                             */
	/* ------------------------------------------------------------------ */

	/** One tile in a sortable list (also used as the template with __i__). */
	public static function tile_item( string $prefix, int $order, array $tile, string $where ): void {
		$on = ! empty( $tile['enabled'] );
		DSB_SM_UI::sortable_item_open(
			$prefix,
			$order,
			(string) ( $tile['label'] ?? '' ),
			array(
				'thumb'     => dsb_sm_image_preview_src( (array) ( $tile['image'] ?? array() ), 'thumbnail' ),
				'meta'      => $on ? '' : DSB_SM_UI::badge( __( 'Verborgen', 'dsb-store-manager' ) ),
				'removable' => true,
			)
		);
		DSB_SM_UI::toggle( $prefix . '[enabled]', $on, __( 'Tonen', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		dsb_sm_title_field( $prefix . '[label]', (string) ( $tile['label'] ?? '' ), __( 'Naam op de tegel', 'dsb-store-manager' ), '', 40 );
		DSB_SM_UI::link( $prefix . '[link]', (array) ( $tile['link'] ?? array() ), __( 'Gaat naar', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:12px"></div>';
		DSB_SM_UI::image(
			$prefix . '[image]',
			(array) ( $tile['image'] ?? array() ),
			__( 'Foto', 'dsb-store-manager' ),
			array(
				'recommended' => __( '1200 × 1500 px, staand', 'dsb-store-manager' ),
				'where'       => $where,
				'auto'        => __( 'Automatisch: productfoto uit deze collectie', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::sortable_item_close();
	}

	private static function tile_list( string $base, array $tiles, string $tpl, string $where ): void {
		DSB_SM_UI::sortable_open();
		foreach ( array_values( $tiles ) as $i => $tile ) {
			self::tile_item( $base . '[' . $i . ']', $i, (array) $tile, $where );
		}
		DSB_SM_UI::sortable_close(
			array(
				'template'  => $tpl,
				'add_label' => __( 'Tegel toevoegen', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::template_open( $tpl );
		self::tile_item(
			$base . '[__i__]',
			999,
			array(
				'enabled' => true,
				'label'   => '',
				'link'    => array( 'type' => 'brand' ),
				'image'   => dsb_sm_empty_image(),
			),
			$where
		);
		DSB_SM_UI::template_close();
	}

	private static function render_tiles(): void {
		$home   = (array) DSB_SM_Settings::get( 'homepage' );
		$brands = (array) $home['brands'];
		$cats   = (array) $home['categories'];

		DSB_SM_Admin::form_open( 'home_tiles', self::PAGE, 'tegels' );

		DSB_SM_UI::card_open( __( 'Shop jouw favoriete merk', 'dsb-store-manager' ), __( 'Tegels per merk of collectie. Zonder eigen foto kiest de webshop zelf een productfoto.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[brands][title]', $brands['title'], __( 'Titel', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		DSB_SM_UI::textarea( 'dsb[brands][text]', $brands['text'], __( 'Korte tekst', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 200 ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:16px"></div>';
		self::tile_list( 'dsb[brands][tiles]', (array) $brands['tiles'], 'dsb-tpl-brand-tile', __( 'Homepage → Shop jouw favoriete merk', 'dsb-store-manager' ) );
		echo '<div style="height:16px"></div>';
		dsb_sm_cta_fields( 'dsb[brands][cta]', (array) $brands['cta'], __( 'Link onder de sectie', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Shop per categorie', 'dsb-store-manager' ), __( 'Tegels per soort product. Koppel ze bij voorkeur aan een collectie (Collecties).', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[categories][title]', $cats['title'], __( 'Titel', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		DSB_SM_UI::textarea( 'dsb[categories][text]', $cats['text'], __( 'Korte tekst (optioneel)', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 200 ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:16px"></div>';
		self::tile_list( 'dsb[categories][tiles]', (array) $cats['tiles'], 'dsb-tpl-cat-tile', __( 'Homepage → Shop per categorie', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_Admin::form_close();
	}

	public static function save_tiles( array $input ) {
		$home = (array) DSB_SM_Settings::get( 'homepage' );
		$def  = (array) DSB_SM_Settings::default( 'homepage' );
		$b    = (array) ( $input['brands'] ?? array() );
		$c    = (array) ( $input['categories'] ?? array() );

		$brand_tiles = dsb_sm_sanitize_tiles( $b['tiles'] ?? array(), 12 );
		$cat_tiles   = dsb_sm_sanitize_tiles( $c['tiles'] ?? array(), 12 );
		if ( ! $brand_tiles || ! $cat_tiles ) {
			return new WP_Error( 'dsb_tiles', __( 'Beide secties hebben minstens één tegel met een naam nodig. Zet een sectie liever uit bij Secties.', 'dsb-store-manager' ) );
		}

		$home['brands']     = array(
			'title' => self::text_or( $b['title'] ?? '', $def['brands']['title'], 60 ),
			'text'  => dsb_sm_textarea( $b['text'] ?? '', 200 ),
			'tiles' => $brand_tiles,
			'cta'   => dsb_sm_sanitize_cta( $b['cta'] ?? array(), (array) $def['brands']['cta'] ),
		);
		$home['categories'] = array(
			'title' => self::text_or( $c['title'] ?? '', $def['categories']['title'], 60 ),
			'text'  => dsb_sm_textarea( $c['text'] ?? '', 200 ),
			'tiles' => $cat_tiles,
		);
		dsb_sm_warn_dropped_links();
		return array( 'homepage' => $home );
	}

	/* ------------------------------------------------------------------ */
	/* Reviews & sale                                                       */
	/* ------------------------------------------------------------------ */

	private static function render_reviews_sale(): void {
		$home    = (array) DSB_SM_Settings::get( 'homepage' );
		$reviews = (array) $home['reviews'];
		$sale    = (array) $home['sale'];

		DSB_SM_Admin::form_open( 'home_reviews_sale', self::PAGE, 'reviews-sale' );

		DSB_SM_UI::card_open(
			__( 'Gedragen door onze klanten', 'dsb-store-manager' ),
			__( 'De foto’s en teksten zelf beheer je onder Reviews.', 'dsb-store-manager' ),
			array( 'aside' => '<a class="dsb-btn dsb-btn--small" href="' . esc_url( DSB_SM_Admin::url( 'dsb-sm-reviews' ) ) . '">' . esc_html__( 'Naar Reviews', 'dsb-store-manager' ) . '</a>' )
		);
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[reviews][title]', $reviews['title'], __( 'Titel', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		DSB_SM_UI::textarea( 'dsb[reviews][text]', $reviews['text'], __( 'Korte tekst', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 200 ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Meer stijl voor minder', 'dsb-store-manager' ), __( 'De salesectie. Gebruik geen kunstmatige schaarste: toon alleen echte kortingen.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[sale][title]', $sale['title'], __( 'Titel', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		DSB_SM_UI::select( 'dsb[sale][category]', $sale['category'], dsb_sm_category_choices( __( '— Alle producten in de aanbieding —', 'dsb-store-manager' ) ), __( 'Categorie', 'dsb-store-manager' ) );
		DSB_SM_UI::textarea( 'dsb[sale][text]', $sale['text'], __( 'Korte tekst', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 200, 'wide' => true ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:16px"></div>';
		DSB_SM_UI::image(
			'dsb[sale][banner]',
			(array) $sale['banner'],
			__( 'Salebanner (optioneel)', 'dsb-store-manager' ),
			array(
				'recommended' => __( '2400 × 900 px, liggend', 'dsb-store-manager' ),
				'where'       => __( 'Homepage → boven de saleproducten', 'dsb-store-manager' ),
				'auto'        => __( 'Geen banner', 'dsb-store-manager' ),
			)
		);
		echo '<div style="height:16px"></div>';
		dsb_sm_cta_fields( 'dsb[sale][cta]', (array) $sale['cta'], __( 'Knop', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_Admin::form_close();
	}

	public static function save_reviews_sale( array $input ) {
		$home = (array) DSB_SM_Settings::get( 'homepage' );
		$def  = (array) DSB_SM_Settings::default( 'homepage' );
		$r    = (array) ( $input['reviews'] ?? array() );
		$s    = (array) ( $input['sale'] ?? array() );

		$home['reviews'] = array(
			'title' => self::text_or( $r['title'] ?? '', $def['reviews']['title'], 60 ),
			'text'  => dsb_sm_textarea( $r['text'] ?? '', 200 ),
		);
		$home['sale']    = array(
			'title'    => self::text_or( $s['title'] ?? '', $def['sale']['title'], 60 ),
			'text'     => dsb_sm_textarea( $s['text'] ?? '', 200 ),
			'category' => dsb_sm_sanitize_category( $s['category'] ?? '' ),
			'banner'   => dsb_sm_sanitize_image( $s['banner'] ?? array() ),
			'cta'      => dsb_sm_sanitize_cta( $s['cta'] ?? array(), (array) $def['sale']['cta'] ),
		);
		dsb_sm_warn_dropped_links();
		return array( 'homepage' => $home );
	}

	/* ------------------------------------------------------------------ */
	/* FAQ                                                                  */
	/* ------------------------------------------------------------------ */

	private static function faq_item( string $prefix, int $order, array $item ): void {
		DSB_SM_UI::sortable_item_open(
			$prefix,
			$order,
			(string) ( $item['q'] ?? '' ),
			array( 'removable' => true )
		);
		printf( '<input type="hidden" name="%1$s[id]" value="%2$s">', esc_attr( $prefix ), esc_attr( (string) ( $item['id'] ?? '' ) ) );
		dsb_sm_title_field( $prefix . '[q]', (string) ( $item['q'] ?? '' ), __( 'Vraag', 'dsb-store-manager' ), '', 160 );
		echo '<div style="height:12px"></div>';
		DSB_SM_UI::textarea( $prefix . '[a]', (string) ( $item['a'] ?? '' ), __( 'Antwoord', 'dsb-store-manager' ), array( 'rows' => 4, 'maxlength' => 1200 ) );
		DSB_SM_UI::sortable_item_close();
	}

	private static function render_faq(): void {
		$faq = (array) DSB_SM_Settings::get( 'faq' );

		DSB_SM_Admin::form_open( 'home_faq', self::PAGE, 'faq' );
		DSB_SM_UI::card_open( __( 'Veelgestelde vragen', 'dsb-store-manager' ), __( 'Staat op de homepage en op elke productpagina. Houd antwoorden kort en juist.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[title]', $faq['title'], __( 'Titel', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		DSB_SM_UI::textarea( 'dsb[text]', $faq['text'], __( 'Korte tekst', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 200 ) );
		DSB_SM_UI::grid_close();
		echo '<div class="dsb-callout" style="margin:16px 0">';
		echo '<p style="margin:0 0 6px">' . esc_html( DSB_SM_UI::template_hint() ) . '</p>';
		echo '<p style="margin:0">' . esc_html__( 'Een link naar een beleidspagina maak je zo: [retourbeleid](page:returns). Andere pagina’s: page:shipping, page:terms, page:privacy, page:contact, page:about.', 'dsb-store-manager' ) . '</p>';
		echo '</div>';
		DSB_SM_UI::sortable_open();
		foreach ( array_values( (array) $faq['items'] ) as $i => $item ) {
			self::faq_item( 'dsb[items][' . $i . ']', $i, (array) $item );
		}
		DSB_SM_UI::sortable_close(
			array(
				'template'  => 'dsb-tpl-faq',
				'add_label' => __( 'Vraag toevoegen', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::template_open( 'dsb-tpl-faq' );
		self::faq_item( 'dsb[items][__i__]', 999, array() );
		DSB_SM_UI::template_close();
		DSB_SM_UI::card_close();
		DSB_SM_Admin::form_close();
	}

	public static function save_faq( array $input ) {
		$faq = (array) DSB_SM_Settings::get( 'faq' );
		$def = (array) DSB_SM_Settings::default( 'faq' );

		$items   = array();
		$ids     = array();
		$dropped = 0;
		foreach ( dsb_sm_sorted_items( $input['items'] ?? array() ) as $item ) {
			$q = dsb_sm_text( $item['q'] ?? '', 160 );
			$a = dsb_sm_textarea( $item['a'] ?? '', 1200 );
			if ( '' === $q || '' === $a ) {
				if ( '' !== $q || '' !== $a ) {
					++$dropped;
				}
				continue;
			}
			$id = sanitize_key( (string) ( $item['id'] ?? '' ) );
			if ( '' === $id ) {
				$id = sanitize_title( $q );
			}
			$base = '' !== $id ? $id : 'vraag';
			$id   = $base;
			$n    = 2;
			while ( in_array( $id, $ids, true ) ) {
				$id = $base . '-' . $n++;
			}
			$ids[]   = $id;
			$items[] = array(
				'id' => substr( $id, 0, 60 ),
				'q'  => $q,
				'a'  => $a,
			);
			if ( count( $items ) >= 20 ) {
				break;
			}
		}
		if ( $dropped ) {
			DSB_SM_Admin::notice( __( 'Een vraag zonder antwoord (of andersom) is niet opgeslagen.', 'dsb-store-manager' ), 'warning' );
		}

		$faq['title'] = self::text_or( $input['title'] ?? '', $def['title'], 60 );
		$faq['text']  = dsb_sm_textarea( $input['text'] ?? '', 200 );
		$faq['items'] = $items;
		dsb_sm_warn_dropped_links();
		return array( 'faq' => $faq );
	}

	/* ------------------------------------------------------------------ */
	/* Final CTA                                                            */
	/* ------------------------------------------------------------------ */

	private static function render_final(): void {
		$final = (array) ( DSB_SM_Settings::get( 'homepage' )['final_cta'] ?? array() );

		DSB_SM_Admin::form_open( 'home_final', self::PAGE, 'afsluiter' );
		DSB_SM_UI::card_open( __( 'Afsluiter', 'dsb-store-manager' ), __( 'Het laatste blok boven de footer.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[headline_1]', $final['headline_1'] ?? '', __( 'Kop, eerste regel', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		DSB_SM_UI::text( 'dsb[headline_2]', $final['headline_2'] ?? '', __( 'Kop, tweede regel (cursief)', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		DSB_SM_UI::textarea( 'dsb[text]', $final['text'] ?? '', __( 'Tekst', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 220, 'wide' => true ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:16px"></div>';
		dsb_sm_cta_fields( 'dsb[cta_primary]', (array) ( $final['cta_primary'] ?? array() ), __( 'Hoofdknop', 'dsb-store-manager' ) );
		dsb_sm_cta_fields( 'dsb[cta_secondary]', (array) ( $final['cta_secondary'] ?? array() ), __( 'Tweede knop', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();
		DSB_SM_Admin::form_close();
	}

	public static function save_final( array $input ) {
		$home = (array) DSB_SM_Settings::get( 'homepage' );
		$def  = (array) DSB_SM_Settings::default( 'homepage' )['final_cta'];

		$home['final_cta'] = array(
			'headline_1'    => self::text_or( $input['headline_1'] ?? '', $def['headline_1'], 60 ),
			'headline_2'    => dsb_sm_text( $input['headline_2'] ?? '', 60 ),
			'text'          => dsb_sm_textarea( $input['text'] ?? '', 220 ),
			'cta_primary'   => dsb_sm_sanitize_cta( $input['cta_primary'] ?? array(), (array) $def['cta_primary'] ),
			'cta_secondary' => dsb_sm_sanitize_cta( $input['cta_secondary'] ?? array(), (array) $def['cta_secondary'] ),
		);
		dsb_sm_warn_dropped_links();
		return array( 'homepage' => $home );
	}

	/* ------------------------------------------------------------------ */
	/* Extra sections: spotlight, comparison, steps                         */
	/* ------------------------------------------------------------------ */

	private static function render_extra(): void {
		$home = (array) DSB_SM_Settings::get( 'homepage' );
		$def  = (array) DSB_SM_Settings::default( 'homepage' );
		$sp   = (array) ( $home['spotlight'] ?? $def['spotlight'] ?? array() );
		$cp   = (array) ( $home['comparison'] ?? $def['comparison'] ?? array() );
		$st   = (array) ( $home['steps'] ?? $def['steps'] ?? array() );

		DSB_SM_Admin::form_open( 'home_extra', self::PAGE, 'extra' );

		/* Spotlight — the rotating shoe. */
		DSB_SM_UI::card_open( __( 'Uitgelicht model', 'dsb-store-manager' ), __( 'De sectie met de schoen die ronddraait. De datums ernaast komen automatisch uit je winkelinstellingen.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[spotlight][title]', $sp['title'] ?? '', __( 'Titel', 'dsb-store-manager' ), array( 'maxlength' => 80 ) );
		DSB_SM_UI::text( 'dsb[spotlight][title_em]', $sp['title_em'] ?? '', __( 'Woorden in de titel die cursief/bordeaux mogen', 'dsb-store-manager' ), array( 'maxlength' => 40, 'help' => __( 'Bijv. “elke kant”. Laat leeg om het laatste woord te accentueren.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::textarea( 'dsb[spotlight][text]', $sp['text'] ?? '', __( 'Tekst', 'dsb-store-manager' ), array( 'rows' => 3, 'maxlength' => 260, 'wide' => true ) );
		DSB_SM_UI::text( 'dsb[spotlight][cta_label]', $sp['cta_label'] ?? '', __( 'Knoptekst', 'dsb-store-manager' ), array( 'maxlength' => 40 ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();

		/* Comparison table. */
		DSB_SM_UI::card_open( __( 'Vergelijking', 'dsb-store-manager' ), __( 'Waarom klanten bij jou kopen, in twee kolommen. Vergelijk eerlijk met “wat je vaak elders tegenkomt”, nooit met een specifieke winkel.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[comparison][title]', $cp['title'] ?? '', __( 'Titel', 'dsb-store-manager' ), array( 'maxlength' => 80 ) );
		DSB_SM_UI::textarea( 'dsb[comparison][text]', $cp['text'] ?? '', __( 'Introductie', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 200, 'wide' => true ) );
		DSB_SM_UI::text( 'dsb[comparison][col_us]', $cp['col_us'] ?? '', __( 'Kop linkerkolom (jouw winkel)', 'dsb-store-manager' ), array( 'maxlength' => 40 ) );
		DSB_SM_UI::text( 'dsb[comparison][col_them]', $cp['col_them'] ?? '', __( 'Kop rechterkolom', 'dsb-store-manager' ), array( 'maxlength' => 40 ) );
		DSB_SM_UI::text( 'dsb[comparison][cta_label]', $cp['cta_label'] ?? '', __( 'Knoptekst (WhatsApp)', 'dsb-store-manager' ), array( 'maxlength' => 40 ) );
		DSB_SM_UI::textarea( 'dsb[comparison][footnote]', $cp['footnote'] ?? '', __( 'Voetnoot', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 240, 'wide' => true ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:16px"></div>';
		echo '<p class="description" style="margin:0 0 10px">' . esc_html__( 'Laat bij Levering en Verzendkosten de kolom van jouw winkel leeg om daar automatisch je bezorg- en verzendtekst uit de instellingen te tonen.', 'dsb-store-manager' ) . '</p>';
		$cp_rows = (array) ( $cp['rows'] ?? array() );
		$cp_def  = (array) ( $def['comparison']['rows'] ?? array() );
		foreach ( $cp_def as $i => $drow ) {
			$row = (array) ( $cp_rows[ $i ] ?? $drow );
			DSB_SM_UI::grid_open( 3 );
			DSB_SM_UI::text( 'dsb[comparison][rows][' . $i . '][label]', $row['label'] ?? '', __( 'Onderwerp', 'dsb-store-manager' ), array( 'maxlength' => 40 ) );
			DSB_SM_UI::text( 'dsb[comparison][rows][' . $i . '][us]', $row['us'] ?? '', __( 'Bij jou', 'dsb-store-manager' ), array( 'maxlength' => 120 ) );
			DSB_SM_UI::text( 'dsb[comparison][rows][' . $i . '][them]', $row['them'] ?? '', __( 'Vaak elders', 'dsb-store-manager' ), array( 'maxlength' => 120 ) );
			DSB_SM_UI::grid_close();
		}
		DSB_SM_UI::card_close();

		/* Steps. */
		DSB_SM_UI::card_open( __( 'Van bestelling tot voordeur', 'dsb-store-manager' ), __( 'Vier stappen. De iconen (schoen, kaart, vrachtwagen, chat) staan vast.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[steps][eyebrow]', $st['eyebrow'] ?? '', __( 'Bovenkopje', 'dsb-store-manager' ), array( 'maxlength' => 40 ) );
		DSB_SM_UI::text( 'dsb[steps][title]', $st['title'] ?? '', __( 'Titel', 'dsb-store-manager' ), array( 'maxlength' => 80 ) );
		DSB_SM_UI::textarea( 'dsb[steps][text]', $st['text'] ?? '', __( 'Introductie', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 200, 'wide' => true ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:16px"></div>';
		echo '<p class="description" style="margin:0 0 10px">' . esc_html__( 'Laat de tekst bij de bezorgstap leeg om daar automatisch je bezorgbelofte uit de instellingen te tonen.', 'dsb-store-manager' ) . '</p>';
		$st_items = (array) ( $st['items'] ?? array() );
		$st_def   = (array) ( $def['steps']['items'] ?? array() );
		foreach ( $st_def as $i => $ditem ) {
			$item = (array) ( $st_items[ $i ] ?? $ditem );
			DSB_SM_UI::grid_open( 2 );
			DSB_SM_UI::text( 'dsb[steps][items][' . $i . '][label]', $item['label'] ?? '', sprintf( /* translators: %d: step number */ __( 'Stap %d — titel', 'dsb-store-manager' ), $i + 1 ), array( 'maxlength' => 48 ) );
			DSB_SM_UI::text( 'dsb[steps][items][' . $i . '][text]', $item['text'] ?? '', __( 'Stap — tekst', 'dsb-store-manager' ), array( 'maxlength' => 160 ) );
			DSB_SM_UI::grid_close();
		}
		DSB_SM_UI::card_close();

		DSB_SM_Admin::form_close();
	}

	public static function save_extra( array $input ) {
		$home = (array) DSB_SM_Settings::get( 'homepage' );
		$def  = (array) DSB_SM_Settings::default( 'homepage' );

		$sp  = (array) ( $input['spotlight'] ?? array() );
		$spd = (array) ( $def['spotlight'] ?? array() );
		$home['spotlight'] = array(
			'title'     => self::text_or( $sp['title'] ?? '', $spd['title'] ?? '', 80 ),
			'title_em'  => dsb_sm_text( $sp['title_em'] ?? '', 40 ),
			'text'      => dsb_sm_textarea( $sp['text'] ?? '', 260 ),
			'cta_label' => self::text_or( $sp['cta_label'] ?? '', $spd['cta_label'] ?? '', 40 ),
		);

		$cp   = (array) ( $input['comparison'] ?? array() );
		$cpd  = (array) ( $def['comparison'] ?? array() );
		$rows = array();
		foreach ( (array) ( $cpd['rows'] ?? array() ) as $i => $drow ) {
			$in     = (array) ( $cp['rows'][ $i ] ?? array() );
			$rows[] = array(
				'label' => self::text_or( $in['label'] ?? '', $drow['label'] ?? '', 40 ),
				'us'    => dsb_sm_text( $in['us'] ?? '', 120 ),
				'them'  => self::text_or( $in['them'] ?? '', $drow['them'] ?? '', 120 ),
			);
		}
		$home['comparison'] = array(
			'title'     => self::text_or( $cp['title'] ?? '', $cpd['title'] ?? '', 80 ),
			'text'      => dsb_sm_textarea( $cp['text'] ?? '', 200 ),
			'col_us'    => self::text_or( $cp['col_us'] ?? '', $cpd['col_us'] ?? '', 40 ),
			'col_them'  => self::text_or( $cp['col_them'] ?? '', $cpd['col_them'] ?? '', 40 ),
			'cta_label' => self::text_or( $cp['cta_label'] ?? '', $cpd['cta_label'] ?? '', 40 ),
			'footnote'  => dsb_sm_textarea( $cp['footnote'] ?? '', 240 ),
			'rows'      => $rows,
		);

		$st    = (array) ( $input['steps'] ?? array() );
		$std   = (array) ( $def['steps'] ?? array() );
		$items = array();
		foreach ( (array) ( $std['items'] ?? array() ) as $i => $ditem ) {
			$in      = (array) ( $st['items'][ $i ] ?? array() );
			$items[] = array(
				'label' => self::text_or( $in['label'] ?? '', $ditem['label'] ?? '', 48 ),
				'text'  => dsb_sm_text( $in['text'] ?? '', 160 ),
			);
		}
		$home['steps'] = array(
			'eyebrow' => self::text_or( $st['eyebrow'] ?? '', $std['eyebrow'] ?? '', 40 ),
			'title'   => self::text_or( $st['title'] ?? '', $std['title'] ?? '', 80 ),
			'text'    => dsb_sm_textarea( $st['text'] ?? '', 200 ),
			'items'   => $items,
		);

		dsb_sm_warn_dropped_links();
		return array( 'homepage' => $home );
	}
}

DSB_SM_Homepage_Page::init();
