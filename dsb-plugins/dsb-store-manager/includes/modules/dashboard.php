<?php
/**
 * Dashboard: the first screen. Only real numbers, each linking to where it can
 * be fixed. Pre-order and campaign figures come from those modules; when one
 * is not loaded the card says so instead of showing a made-up zero.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Dashboard_Page {

	public const PAGE = 'dsb-sm';

	public static function init(): void {
		DSB_SM_Admin::register_page( self::PAGE, array( self::class, 'render' ) );
	}

	/** @return array|null Stats from another module, or null when it is not available. */
	private static function module_stats( string $class ): ?array {
		if ( class_exists( $class ) && method_exists( $class, 'stats' ) ) {
			$stats = call_user_func( array( $class, 'stats' ) );
			return is_array( $stats ) ? $stats : null;
		}
		return null;
	}

	/** Published products whose price is empty or zero (they show "Prijs op aanvraag"). */
	public static function products_without_price( int $limit = 10 ): array {
		global $wpdb;
		$base  = "FROM {$wpdb->posts} p
			WHERE p.post_type = 'product' AND p.post_status = 'publish'
			AND NOT EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} pm
				WHERE pm.post_id = p.ID AND pm.meta_key = '_price' AND pm.meta_value <> '' AND pm.meta_value + 0 > 0
			)";
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) {$base}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows  = $total ? (array) $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_title {$base} ORDER BY p.post_title ASC LIMIT %d", $limit ) ) : array(); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array(
			'total' => $total,
			'rows'  => $rows,
		);
	}

	/** Image fields that have neither an own image nor a built-in default. */
	public static function missing_images(): array {
		$hero    = (array) DSB_SM_Settings::get( 'hero' );
		$missing = array();
		foreach ( array(
			'image_desktop' => __( 'Hero, computer', 'dsb-store-manager' ),
			'image_mobile'  => __( 'Hero, telefoon', 'dsb-store-manager' ),
		) as $key => $label ) {
			$image = (array) ( $hero[ $key ] ?? array() );
			if ( (int) ( $image['id'] ?? 0 ) <= 0 && '' === (string) ( $image['url'] ?? '' ) ) {
				$missing[] = $label;
			}
		}
		foreach ( (array) ( $hero['cards'] ?? array() ) as $card ) {
			$image = (array) ( $card['image'] ?? array() );
			if ( ! empty( $card['enabled'] ) && (int) ( $image['id'] ?? 0 ) <= 0 && '' === (string) ( $image['url'] ?? '' ) ) {
				/* translators: %s: brand */
				$missing[] = sprintf( __( 'Merkkaart %s', 'dsb-store-manager' ), (string) ( $card['label'] ?? '' ) );
			}
		}
		// An own image that was deleted from the Media Library.
		foreach ( array( 'image_desktop', 'image_mobile' ) as $key ) {
			$id = (int) ( $hero[ $key ]['id'] ?? 0 );
			if ( $id > 0 && ! wp_attachment_is_image( $id ) ) {
				/* translators: %s: image field */
				$missing[] = sprintf( __( '%s (foto verwijderd uit de Mediabibliotheek)', 'dsb-store-manager' ), 'image_desktop' === $key ? __( 'Hero, computer', 'dsb-store-manager' ) : __( 'Hero, telefoon', 'dsb-store-manager' ) );
			}
		}
		return $missing;
	}

	/** Recent saves of storefront content (hero, homepage, navigation…). */
	private static function content_changes( int $limit ): array {
		$areas = array( 'hero', 'homepage', 'lifestyle', 'faq', 'navigation', 'announcement', 'collections' );
		$out   = array();
		foreach ( DSB_SM_Log::recent( 200, 'settings' ) as $row ) {
			$context = json_decode( (string) $row->context, true );
			if ( is_array( $context ) && in_array( $context['area'] ?? '', $areas, true ) ) {
				$out[] = $row;
				if ( count( $out ) >= $limit ) {
					break;
				}
			}
		}
		return $out;
	}

	private static function stat( string $label, string $value, string $note = '', string $url = '', string $tone = '' ): void {
		$tag   = '' !== $url ? 'a' : 'div';
		$class = 'dsb-stat' . ( '' !== $tone ? ' dsb-stat--' . $tone : '' );
		echo '<' . $tag . ' class="' . esc_attr( $class ) . '"' . ( '' !== $url ? ' href="' . esc_url( $url ) . '"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $tag is a or div.
		echo '<p class="dsb-stat__label">' . esc_html( $label ) . '</p>';
		echo '<p class="dsb-stat__value">' . esc_html( $value ) . '</p>';
		if ( '' !== $note ) {
			echo '<p class="dsb-stat__note">' . esc_html( $note ) . '</p>';
		}
		echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	private static function log_list( array $rows, string $empty ): void {
		if ( ! $rows ) {
			echo '<p class="dsb-help">' . esc_html( $empty ) . '</p>';
			return;
		}
		echo '<ul class="dsb-log">';
		foreach ( $rows as $row ) {
			echo '<li><span>' . esc_html( (string) $row->message ) . '</span><span class="dsb-log__who">' . esc_html( DSB_SM_Log::describe_actor( $row ) ) . '</span></li>';
		}
		echo '</ul>';
	}

	public static function render(): void {
		$pre      = self::module_stats( 'DSB_SM_Preorders' );
		$sales    = self::module_stats( 'DSB_SM_Sales' );
		$collect  = array_filter( (array) DSB_SM_Settings::get( 'collections' ), static fn( $c ) => is_array( $c ) && ! empty( $c['enabled'] ) );
		$prices   = self::products_without_price( 10 );
		$missing  = self::missing_images();
		$changes  = self::content_changes( 5 );
		$recent   = DSB_SM_Log::recent( 10 );
		$na       = '—';
		$na_note  = __( 'Onderdeel nog niet actief', 'dsb-store-manager' );
		$reviews  = class_exists( 'DSB_SM_Reviews' ) ? count( DSB_SM_Reviews::public_reviews( 'all', 0, 100 ) ) : null;
		$linked   = class_exists( 'DSB_SM_Revalidate' ) && DSB_SM_Revalidate::is_configured();
		$products = (int) ( wp_count_posts( 'product' )->publish ?? 0 );

		DSB_SM_Admin::header(
			__( 'Dashboard', 'dsb-store-manager' ),
			__( 'Hoe de winkel ervoor staat. Klik op een getal om het aan te passen.', 'dsb-store-manager' )
		);

		/* Quick actions */
		echo '<div class="dsb-row-actions" style="justify-content:flex-start;margin-bottom:20px">';
		foreach ( array(
			array( __( 'Hero aanpassen', 'dsb-store-manager' ), DSB_SM_Admin::url( 'dsb-sm-homepage', array( 'tab' => 'hero' ) ), true ),
			array( __( 'Nieuwe sale aanmaken', 'dsb-store-manager' ), DSB_SM_Admin::url( 'dsb-sm-sales', array( 'action' => 'new' ) ), false ),
			array( __( 'Pre-orders beheren', 'dsb-store-manager' ), DSB_SM_Admin::url( 'dsb-sm-preorders' ), false ),
			array( __( 'Klantfoto toevoegen', 'dsb-store-manager' ), DSB_SM_Admin::url( 'dsb-sm-reviews', array( 'action' => 'new' ) ), false ),
			array( __( 'Navigatie aanpassen', 'dsb-store-manager' ), DSB_SM_Admin::url( 'dsb-sm-navigation' ), false ),
		) as $action ) {
			echo '<a class="dsb-btn ' . ( $action[2] ? 'dsb-btn--primary' : 'dsb-btn--ghost' ) . '" href="' . esc_url( $action[1] ) . '">' . esc_html( $action[0] ) . '</a>';
		}
		echo '</div>';

		/* Numbers */
		echo '<div class="dsb-stats">';
		self::stat(
			__( 'Producten met pre-order', 'dsb-store-manager' ),
			null === $pre ? $na : number_format_i18n( (int) ( $pre['products'] ?? 0 ) ),
			null === $pre ? $na_note : sprintf( /* translators: %d: number of sizes */ _n( '%d maat als pre-order', '%d maten als pre-order', (int) ( $pre['variations'] ?? 0 ), 'dsb-store-manager' ), (int) ( $pre['variations'] ?? 0 ) ),
			DSB_SM_Admin::url( 'dsb-sm-preorders' )
		);
		$no_lead = null === $pre ? null : (int) ( $pre['missing_lead_time'] ?? 0 );
		self::stat(
			__( 'Pre-orders zonder levertijd', 'dsb-store-manager' ),
			null === $no_lead ? $na : number_format_i18n( $no_lead ),
			null === $no_lead ? $na_note : ( $no_lead ? __( 'Worden niet aangeboden tot er een levertijd is', 'dsb-store-manager' ) : __( 'Alles heeft een levertijd', 'dsb-store-manager' ) ),
			DSB_SM_Admin::url( 'dsb-sm-preorders' ),
			$no_lead ? 'warn' : ''
		);
		if ( null !== $pre && isset( $pre['blocked_by_sale'] ) ) {
			self::stat(
				__( 'Pre-orders geblokkeerd door sale', 'dsb-store-manager' ),
				number_format_i18n( (int) $pre['blocked_by_sale'] ),
				__( 'Gaan weer open als de korting stopt', 'dsb-store-manager' ),
				DSB_SM_Admin::url( 'dsb-sm-preorders' )
			);
		}
		self::stat(
			__( 'Actieve sales', 'dsb-store-manager' ),
			null === $sales ? $na : number_format_i18n( (int) ( $sales['active'] ?? 0 ) ),
			null === $sales ? $na_note : sprintf( /* translators: 1: scheduled, 2: drafts */ __( '%1$d gepland · %2$d concept', 'dsb-store-manager' ), (int) ( $sales['scheduled'] ?? 0 ), (int) ( $sales['draft'] ?? 0 ) ),
			DSB_SM_Admin::url( 'dsb-sm-sales' )
		);
		self::stat(
			__( 'Actieve collecties', 'dsb-store-manager' ),
			number_format_i18n( count( $collect ) ),
			/* translators: %d: published products */
			sprintf( __( '%d gepubliceerde producten in de winkel', 'dsb-store-manager' ), $products ),
			DSB_SM_Admin::url( 'dsb-sm-collections' )
		);
		self::stat(
			__( 'Reviews online', 'dsb-store-manager' ),
			null === $reviews ? $na : number_format_i18n( $reviews ),
			null === $reviews ? $na_note : __( 'Met toestemming van de klant', 'dsb-store-manager' ),
			DSB_SM_Admin::url( 'dsb-sm-reviews' )
		);
		self::stat(
			__( 'Producten zonder prijs', 'dsb-store-manager' ),
			number_format_i18n( (int) $prices['total'] ),
			$prices['total'] ? __( 'Tonen “Prijs op aanvraag”', 'dsb-store-manager' ) : __( 'Alles heeft een prijs', 'dsb-store-manager' ),
			'#dsb-dash-prices',
			$prices['total'] ? 'bad' : ''
		);
		self::stat(
			__( 'Ontbrekende afbeeldingen', 'dsb-store-manager' ),
			number_format_i18n( count( $missing ) ),
			$missing ? implode( ', ', array_slice( $missing, 0, 3 ) ) : __( 'Alles heeft een foto', 'dsb-store-manager' ),
			DSB_SM_Admin::url( 'dsb-sm-media' ),
			$missing ? 'warn' : ''
		);
		echo '</div>';

		if ( ! $linked ) {
			echo '<p class="dsb-callout dsb-callout--warn" style="margin-bottom:20px">' . esc_html__( 'De webshop krijgt nog geen seintje bij wijzigingen. Stel de koppeling in, anders duurt het tot een uur voor een wijziging zichtbaar is.', 'dsb-store-manager' ) . ' <a href="' . esc_url( DSB_SM_Admin::url( 'dsb-sm-settings', array( 'tab' => 'koppeling' ) ) ) . '">' . esc_html__( 'Koppeling instellen', 'dsb-store-manager' ) . '</a></p>';
		}

		echo '<div class="dsb-split"><div>';

		if ( $prices['total'] ) {
			DSB_SM_UI::card_open(
				__( 'Producten zonder prijs', 'dsb-store-manager' ),
				__( 'Deze producten hebben in WooCommerce geen prijs (vaak: een variabel product zonder varianten). Vul de prijs in bij het product; de plugin verzint nooit een prijs.', 'dsb-store-manager' ),
				array( 'id' => 'dsb-dash-prices' )
			);
			echo '<ul class="dsb-log">';
			foreach ( $prices['rows'] as $row ) {
				echo '<li><span>' . esc_html( (string) $row->post_title ) . '</span><a class="dsb-btn dsb-btn--small" href="' . esc_url( (string) get_edit_post_link( (int) $row->ID ) ) . '">' . esc_html__( 'Prijs invullen', 'dsb-store-manager' ) . '</a></li>';
			}
			echo '</ul>';
			if ( $prices['total'] > count( $prices['rows'] ) ) {
				/* translators: %d: number of products */
				echo '<p class="dsb-help">' . esc_html( sprintf( __( 'En nog %d andere.', 'dsb-store-manager' ), $prices['total'] - count( $prices['rows'] ) ) ) . '</p>';
			}
			DSB_SM_UI::card_close();
		}

		DSB_SM_UI::card_open( __( 'Laatste wijzigingen', 'dsb-store-manager' ), __( 'Alles wat in de plugin is aangepast: prijzen, sales, pre-orders, reviews en instellingen.', 'dsb-store-manager' ) );
		self::log_list( $recent, __( 'Nog niets gewijzigd.', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		echo '</div><aside>';
		DSB_SM_UI::card_open( __( 'Homepage en navigatie', 'dsb-store-manager' ), __( 'De laatste keren dat de inhoud van de webshop is aangepast.', 'dsb-store-manager' ) );
		self::log_list( $changes, __( 'De homepage staat nog op de standaardinhoud.', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		if ( $missing ) {
			DSB_SM_UI::card_open( __( 'Afbeeldingen nakijken', 'dsb-store-manager' ) );
			echo '<ul class="dsb-log">';
			foreach ( $missing as $label ) {
				echo '<li><span>' . esc_html( $label ) . '</span></li>';
			}
			echo '</ul><p><a class="dsb-btn dsb-btn--small" href="' . esc_url( DSB_SM_Admin::url( 'dsb-sm-media' ) ) . '">' . esc_html__( 'Naar Media & afbeeldingen', 'dsb-store-manager' ) . '</a></p>';
			DSB_SM_UI::card_close();
		}
		echo '</aside></div>';
	}
}

DSB_SM_Dashboard_Page::init();
