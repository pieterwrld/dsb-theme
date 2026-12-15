<?php
/**
 * Collections: a named page that groups WooCommerce categories and/or brands,
 * e.g. "Loafers" = the loafer categories of several brands. The storefront
 * serves it at /collectie/<slug>. Products stay in WooCommerce; a collection
 * only stores which terms it shows.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Collections_Page {

	public const PAGE = 'dsb-sm-collections';

	public static function init(): void {
		DSB_SM_Admin::register_page( self::PAGE, array( self::class, 'render' ) );
		DSB_SM_Admin::register_saver( 'collection', array( self::class, 'save' ) );
		DSB_SM_Admin::register_saver( 'collection_delete', array( self::class, 'delete' ) );
	}

	/** @return array<int, array> */
	private static function all(): array {
		return array_values( array_filter( (array) DSB_SM_Settings::get( 'collections' ), 'is_array' ) );
	}

	private static function find( string $slug ): ?array {
		foreach ( self::all() as $collection ) {
			if ( (string) ( $collection['slug'] ?? '' ) === $slug ) {
				return $collection;
			}
		}
		return null;
	}

	/** Published products in any of the categories or brands (live from WooCommerce). */
	public static function product_count( array $collection ): int {
		static $cache = array();
		$cats   = array_values( array_filter( array_map( 'strval', (array) ( $collection['categories'] ?? array() ) ) ) );
		$brands = array_values( array_filter( array_map( 'strval', (array) ( $collection['brands'] ?? array() ) ) ) );
		if ( ! $cats && ! $brands ) {
			return 0;
		}
		$key = md5( wp_json_encode( array( $cats, $brands ) ) );
		if ( isset( $cache[ $key ] ) ) {
			return $cache[ $key ];
		}
		$tax = array( 'relation' => 'OR' );
		if ( $cats ) {
			$tax[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => $cats,
			);
		}
		if ( $brands && taxonomy_exists( 'product_brand' ) ) {
			$tax[] = array(
				'taxonomy' => 'product_brand',
				'field'    => 'slug',
				'terms'    => $brands,
			);
		}
		if ( count( $tax ) < 2 ) {
			$cache[ $key ] = 0;
			return 0;
		}
		$query         = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'tax_query'              => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$cache[ $key ] = (int) $query->found_posts;
		return $cache[ $key ];
	}

	/** Where a collection is linked from, as area labels. */
	private static function used_in( string $slug ): array {
		$labels = DSB_SM_Admin::area_labels();
		$out    = array();
		foreach ( array_keys( dsb_sm_relink_collection( $slug, $slug ) ) as $area ) {
			$out[] = $labels[ $area ] ?? $area;
		}
		return $out;
	}

	private static function term_names( array $slugs, string $taxonomy ): array {
		$options = DSB_SM_UI::term_options( $taxonomy );
		$out     = array();
		foreach ( $slugs as $slug ) {
			$label = $options[ (string) $slug ] ?? '';
			$out[] = '' !== $label ? (string) preg_replace( '/ \(\d+\)$/', '', $label ) : (string) $slug;
		}
		return $out;
	}

	public static function render(): void {
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'new' === $action || 'edit' === $action ) {
			$slug       = isset( $_GET['slug'] ) ? sanitize_title( wp_unslash( $_GET['slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$collection = 'edit' === $action ? self::find( $slug ) : null;
			if ( 'edit' === $action && null === $collection ) {
				DSB_SM_Admin::notice( __( 'Deze collectie bestaat niet (meer).', 'dsb-store-manager' ), 'error' );
				self::render_list();
				return;
			}
			self::render_form( $collection );
			return;
		}
		self::render_list();
	}

	private static function render_list(): void {
		DSB_SM_Admin::header(
			__( 'Collecties', 'dsb-store-manager' ),
			__( 'Een collectie bundelt categorieën en merken tot één pagina, zoals Loafers of Kleding. Je koppelt collecties aan menu-items en homepagetegels.', 'dsb-store-manager' ),
			array(
				array(
					'label'   => __( 'Nieuwe collectie', 'dsb-store-manager' ),
					'url'     => DSB_SM_Admin::url( self::PAGE, array( 'action' => 'new' ) ),
					'primary' => true,
				),
			)
		);

		$collections = self::all();
		DSB_SM_UI::card_open( __( 'Alle collecties', 'dsb-store-manager' ), __( 'Het aantal producten komt live uit WooCommerce: gepubliceerde producten in een van de gekozen categorieën of merken.', 'dsb-store-manager' ) );
		if ( ! $collections ) {
			DSB_SM_UI::empty_state(
				__( 'Nog geen collecties', 'dsb-store-manager' ),
				__( 'Maak een collectie aan om categorieën of merken samen op één pagina te tonen.', 'dsb-store-manager' ),
				__( 'Nieuwe collectie', 'dsb-store-manager' ),
				DSB_SM_Admin::url( self::PAGE, array( 'action' => 'new' ) )
			);
			DSB_SM_UI::card_close();
			return;
		}

		echo '<div class="dsb-table-wrap"><table class="dsb-table"><thead><tr>';
		echo '<th>' . esc_html__( 'Collectie', 'dsb-store-manager' ) . '</th>';
		echo '<th>' . esc_html__( 'Toont', 'dsb-store-manager' ) . '</th>';
		echo '<th class="num">' . esc_html__( 'Producten', 'dsb-store-manager' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'dsb-store-manager' ) . '</th>';
		echo '<th><span class="screen-reader-text">' . esc_html__( 'Acties', 'dsb-store-manager' ) . '</span></th>';
		echo '</tr></thead><tbody>';
		foreach ( $collections as $collection ) {
			$slug   = (string) ( $collection['slug'] ?? '' );
			$count  = self::product_count( $collection );
			$terms  = array_merge(
				self::term_names( (array) ( $collection['categories'] ?? array() ), 'product_cat' ),
				self::term_names( (array) ( $collection['brands'] ?? array() ), 'product_brand' )
			);
			$status = ! empty( $collection['enabled'] ) ? DSB_SM_UI::badge( __( 'Actief', 'dsb-store-manager' ), 'ok' ) : DSB_SM_UI::badge( __( 'Uit', 'dsb-store-manager' ) );
			if ( term_exists( $slug, 'product_cat' ) ) {
				$status .= ' ' . DSB_SM_UI::badge( __( 'Gaat voor de categorie', 'dsb-store-manager' ), 'warn' );
			}
			if ( 0 === $count ) {
				$status .= ' ' . DSB_SM_UI::badge( __( 'Leeg', 'dsb-store-manager' ), 'warn' );
			}
			$edit = DSB_SM_Admin::url(
				self::PAGE,
				array(
					'action' => 'edit',
					'slug'   => $slug,
				)
			);

			echo '<tr>';
			echo '<td><a class="dsb-table__title" href="' . esc_url( $edit ) . '">' . esc_html( (string) ( $collection['title'] ?? $slug ) ) . '</a><span class="dsb-table__sub">/collectie/' . esc_html( $slug ) . '</span></td>';
			echo '<td><span class="dsb-table__text">' . esc_html( implode( ', ', $terms ) ) . '</span></td>';
			echo '<td class="num">' . esc_html( number_format_i18n( $count ) ) . '</td>';
			echo '<td>' . $status . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.
			echo '<td><div class="dsb-row-actions">';
			echo '<a class="dsb-btn dsb-btn--small" href="' . esc_url( $edit ) . '">' . esc_html__( 'Bewerken', 'dsb-store-manager' ) . '</a>';
			self::delete_button( $collection );
			echo '</div></td></tr>';
		}
		echo '</tbody></table></div>';
		DSB_SM_UI::card_close();
	}

	private static function delete_button( array $collection ): void {
		$slug  = (string) ( $collection['slug'] ?? '' );
		$used  = self::used_in( $slug );
		$title = (string) ( $collection['title'] ?? $slug );
		$ask   = $used
			/* translators: 1: collection title, 2: list of places */
			? sprintf( __( '“%1$s” verwijderen? Hij wordt nog gebruikt in: %2$s. Die links komen op “Geen link” te staan.', 'dsb-store-manager' ), $title, implode( ', ', $used ) )
			/* translators: %s: collection title */
			: sprintf( __( '“%s” verwijderen? De producten blijven gewoon bestaan.', 'dsb-store-manager' ), $title );

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="dsb_sm_save"><input type="hidden" name="dsb_form" value="collection_delete">';
		echo '<input type="hidden" name="_dsb_return" value="' . esc_attr( self::PAGE ) . '"><input type="hidden" name="_dsb_tab" value="">';
		echo '<input type="hidden" name="dsb[slug]" value="' . esc_attr( $slug ) . '">';
		wp_nonce_field( 'dsb_sm_save_collection_delete' );
		echo '<button type="submit" class="dsb-btn dsb-btn--small dsb-btn--quiet" data-dsb-confirm="' . esc_attr( $ask ) . '">' . esc_html__( 'Verwijderen', 'dsb-store-manager' ) . '</button>';
		echo '</form>';
	}

	private static function render_form( ?array $collection ): void {
		$is_new     = null === $collection;
		$collection = array_merge(
			array(
				'slug'       => '',
				'title'      => '',
				'subtitle'   => '',
				'categories' => array(),
				'brands'     => array(),
				'enabled'    => true,
			),
			(array) $collection
		);
		$slug       = (string) $collection['slug'];

		DSB_SM_Admin::header(
			$is_new ? __( 'Nieuwe collectie', 'dsb-store-manager' ) : (string) $collection['title'],
			$is_new ? __( 'Geef de collectie een naam en kies welke categorieën en merken erin horen.', 'dsb-store-manager' ) : '/collectie/' . $slug,
			array(
				array(
					'label' => __( 'Terug naar collecties', 'dsb-store-manager' ),
					'url'   => DSB_SM_Admin::url( self::PAGE ),
				),
			)
		);

		DSB_SM_Admin::form_open( 'collection', self::PAGE );
		echo '<input type="hidden" name="dsb[original]" value="' . esc_attr( $slug ) . '">';
		echo '<div class="dsb-split"><div>';

		DSB_SM_UI::card_open( __( 'Naam en tekst', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[title]', $collection['title'], __( 'Naam', 'dsb-store-manager' ), array( 'maxlength' => 60, 'required' => true ) );
		DSB_SM_UI::text(
			'dsb[slug]',
			$slug,
			__( 'Webadres', 'dsb-store-manager' ),
			array(
				'maxlength'   => 60,
				'placeholder' => __( 'bijvoorbeeld loafers', 'dsb-store-manager' ),
				'help'        => __( 'Wordt /collectie/… op de webshop. Leeg = afgeleid van de naam. Alleen kleine letters, cijfers en streepjes.', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::textarea( 'dsb[subtitle]', $collection['subtitle'], __( 'Korte tekst onder de titel', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 200, 'wide' => true ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Wat staat erin?', 'dsb-store-manager' ), __( 'Een product verschijnt als het in minstens één van de gekozen categorieën óf merken staat.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::checklist( 'dsb[categories]', array_map( 'strval', (array) $collection['categories'] ), DSB_SM_UI::term_options( 'product_cat' ), __( 'Categorieën', 'dsb-store-manager' ) );
		if ( taxonomy_exists( 'product_brand' ) ) {
			DSB_SM_UI::checklist( 'dsb[brands]', array_map( 'strval', (array) $collection['brands'] ), DSB_SM_UI::term_options( 'product_brand' ), __( 'Merken', 'dsb-store-manager' ) );
		}
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();

		echo '</div><aside>';
		DSB_SM_UI::card_open( __( 'Publiceren', 'dsb-store-manager' ) );
		DSB_SM_UI::toggle( 'dsb[enabled]', ! empty( $collection['enabled'] ), __( 'Collectie is actief', 'dsb-store-manager' ), __( 'Uit: de pagina bestaat niet op de webshop en links ernaartoe verdwijnen uit menu’s.', 'dsb-store-manager' ) );
		if ( ! $is_new ) {
			$count = self::product_count( $collection );
			echo '<dl class="dsb-kv" style="margin-top:16px">';
			echo '<dt>' . esc_html__( 'Producten nu', 'dsb-store-manager' ) . '</dt><dd>' . esc_html( number_format_i18n( $count ) ) . '</dd>';
			$used = self::used_in( $slug );
			echo '<dt>' . esc_html__( 'Gebruikt in', 'dsb-store-manager' ) . '</dt><dd>' . esc_html( $used ? implode( ', ', $used ) : __( 'nergens', 'dsb-store-manager' ) ) . '</dd>';
			echo '</dl>';
			if ( term_exists( $slug, 'product_cat' ) ) {
				/* translators: %s: collection address */
				echo '<p class="dsb-callout dsb-callout--warn" style="margin-top:16px">' . esc_html( sprintf( __( 'Er bestaat ook een categorie met dit webadres. Deze collectie gaat voor de categorie: wie /collectie/%s opent, ziet de collectie.', 'dsb-store-manager' ), $slug ) ) . '</p>';
			}
		}
		DSB_SM_UI::card_close();
		echo '</aside></div>';

		DSB_SM_Admin::form_close( $is_new ? __( 'Collectie aanmaken', 'dsb-store-manager' ) : '' );

		// Outside the settings form: forms cannot be nested.
		if ( ! $is_new ) {
			DSB_SM_UI::card_open( __( 'Collectie verwijderen', 'dsb-store-manager' ), __( 'De producten blijven gewoon bestaan; alleen deze collectiepagina verdwijnt.', 'dsb-store-manager' ) );
			self::delete_button( $collection );
			DSB_SM_UI::card_close();
		}
	}

	public static function save( array $input ) {
		$all      = self::all();
		$original = sanitize_title( (string) ( $input['original'] ?? '' ) );
		$title    = dsb_sm_text( $input['title'] ?? '', 60 );
		if ( '' === $title ) {
			return new WP_Error( 'dsb_title', __( 'Geef de collectie een naam. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}
		$slug = sanitize_title( (string) ( $input['slug'] ?? '' ) );
		if ( '' === $slug ) {
			$slug = sanitize_title( $title );
		}
		$slug = substr( $slug, 0, 60 );
		if ( '' === $slug ) {
			return new WP_Error( 'dsb_slug', __( 'Kies een webadres met letters of cijfers.', 'dsb-store-manager' ) );
		}
		foreach ( $all as $other ) {
			if ( (string) ( $other['slug'] ?? '' ) === $slug && $slug !== $original ) {
				return new WP_Error( 'dsb_slug_taken', __( 'Er is al een collectie met dit webadres. Kies een ander. Er is niets opgeslagen.', 'dsb-store-manager' ) );
			}
		}

		$cats = array();
		foreach ( (array) ( $input['categories'] ?? array() ) as $term ) {
			$term = sanitize_title( (string) $term );
			if ( '' !== $term && term_exists( $term, 'product_cat' ) && ! in_array( $term, $cats, true ) ) {
				$cats[] = $term;
			}
		}
		$brands = array();
		foreach ( (array) ( $input['brands'] ?? array() ) as $term ) {
			$term = sanitize_title( (string) $term );
			if ( '' !== $term && taxonomy_exists( 'product_brand' ) && term_exists( $term, 'product_brand' ) && ! in_array( $term, $brands, true ) ) {
				$brands[] = $term;
			}
		}
		if ( ! $cats && ! $brands ) {
			return new WP_Error( 'dsb_terms', __( 'Kies minstens één categorie of merk, anders blijft de collectie leeg. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}

		$entry = array(
			'slug'       => $slug,
			'title'      => $title,
			'subtitle'   => dsb_sm_textarea( $input['subtitle'] ?? '', 200 ),
			'categories' => $cats,
			'brands'     => $brands,
			'enabled'    => dsb_sm_bool( $input['enabled'] ?? false ),
		);

		$replaced = false;
		if ( '' !== $original ) {
			foreach ( $all as $i => $collection ) {
				if ( (string) ( $collection['slug'] ?? '' ) === $original ) {
					$all[ $i ] = $entry;
					$replaced  = true;
					break;
				}
			}
		}
		if ( ! $replaced ) {
			if ( count( $all ) >= 60 ) {
				return new WP_Error( 'dsb_many', __( 'Er kunnen maximaal 60 collecties zijn.', 'dsb-store-manager' ) );
			}
			$all[] = $entry;
		}

		$result = array( 'collections' => array_values( $all ) );

		// A new address: move every link that pointed to the old one.
		if ( $replaced && $slug !== $original ) {
			$moved = dsb_sm_relink_collection( $original, $slug );
			foreach ( $moved as $area => $value ) {
				$result[ $area ] = $value;
			}
			DSB_SM_Admin::notice(
				/* translators: 1: old address, 2: new address */
				sprintf( __( 'Het webadres is veranderd van /collectie/%1$s naar /collectie/%2$s. Links in menu’s en tegels zijn meeverhuisd; links van buitenaf (bijvoorbeeld in advertenties) niet.', 'dsb-store-manager' ), $original, $slug ),
				'warning'
			);
		}
		if ( term_exists( $slug, 'product_cat' ) ) {
			/* translators: %s: address */
			DSB_SM_Admin::notice( sprintf( __( 'Er bestaat ook een categorie “%s”. Deze collectie gaat voor de categorie.', 'dsb-store-manager' ), $slug ), 'info' );
		}
		if ( 0 === self::product_count( $entry ) ) {
			DSB_SM_Admin::notice( __( 'Deze collectie heeft nu geen gepubliceerde producten. Hij is opgeslagen, maar de pagina blijft leeg tot er producten zijn.', 'dsb-store-manager' ), 'warning' );
		}
		return $result;
	}

	public static function delete( array $input ) {
		$slug = sanitize_title( (string) ( $input['slug'] ?? '' ) );
		$all  = self::all();
		$kept = array_values(
			array_filter(
				$all,
				static fn( $collection ) => (string) ( $collection['slug'] ?? '' ) !== $slug
			)
		);
		if ( '' === $slug || count( $kept ) === count( $all ) ) {
			return new WP_Error( 'dsb_missing', __( 'Deze collectie bestaat niet (meer). Er is niets verwijderd.', 'dsb-store-manager' ) );
		}

		$result = array( 'collections' => $kept );
		$moved  = dsb_sm_relink_collection( $slug, '' );
		foreach ( $moved as $area => $value ) {
			$result[ $area ] = $value;
		}
		if ( $moved ) {
			$labels = DSB_SM_Admin::area_labels();
			DSB_SM_Admin::notice(
				/* translators: %s: list of places */
				sprintf( __( 'Collectie verwijderd. Links ernaartoe in %s staan nu op “Geen link”: kies daar een nieuwe bestemming.', 'dsb-store-manager' ), implode( ', ', array_map( static fn( $a ) => $labels[ $a ] ?? $a, array_keys( $moved ) ) ) ),
				'warning'
			);
		}
		return $result;
	}
}

DSB_SM_Collections_Page::init();
