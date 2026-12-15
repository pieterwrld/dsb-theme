<?php
/**
 * Customer reviews and customer photos.
 *
 * Stored as a private post type (dsb_review) that is only managed from the
 * DSB Store Manager → Reviews page. A review is either about the shop
 * (store) or about one product (product); a product review must point to a
 * real product. Nothing is published without the customer's consent, and the
 * "Geverifieerde aankoop" label is only shown when the owner ticked it after
 * checking the order. The public REST route only ever returns published,
 * consented reviews.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Reviews {

	public const CPT      = 'dsb_review';
	public const PAGE     = 'dsb-sm-reviews';
	public const PER_PAGE = 20;
	public const VERSION  = 'dsb_sm_reviews_ver';

	public static function init(): void {
		add_action( 'init', array( self::class, 'register_type' ) );
		add_action( 'admin_post_dsb_sm_review_save', array( self::class, 'handle_save' ) );
		add_action( 'admin_post_dsb_sm_review_delete', array( self::class, 'handle_delete' ) );
		DSB_SM_Admin::register_page( self::PAGE, array( self::class, 'render' ) );
	}

	public static function register_type(): void {
		register_post_type(
			self::CPT,
			array(
				'label'               => __( 'Reviews', 'dsb-store-manager' ),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title', 'editor' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Data                                                                 */
	/* ------------------------------------------------------------------ */

	/** One review as a plain array (admin view). */
	public static function get( int $id ): ?array {
		$post = get_post( $id );
		if ( ! $post || self::CPT !== $post->post_type ) {
			return null;
		}
		return array(
			'id'        => $post->ID,
			'name'      => (string) get_post_meta( $post->ID, '_dsb_review_name', true ),
			'rating'    => (int) get_post_meta( $post->ID, '_dsb_review_rating', true ),
			'text'      => (string) $post->post_content,
			'photo'     => (int) get_post_meta( $post->ID, '_dsb_review_photo', true ),
			'type'      => 'product' === get_post_meta( $post->ID, '_dsb_review_type', true ) ? 'product' : 'store',
			'product'   => (int) get_post_meta( $post->ID, '_dsb_review_product', true ),
			'date'      => (string) get_post_meta( $post->ID, '_dsb_review_date', true ),
			'verified'  => '1' === get_post_meta( $post->ID, '_dsb_review_verified', true ),
			'consent'   => '1' === get_post_meta( $post->ID, '_dsb_review_consent', true ),
			'published' => 'publish' === $post->post_status,
		);
	}

	private static function blank(): array {
		return array(
			'id'        => 0,
			'name'      => '',
			'rating'    => 0,
			'text'      => '',
			'photo'     => 0,
			'type'      => 'store',
			'product'   => 0,
			'date'      => wp_date( 'Y-m-d' ),
			'verified'  => false,
			'consent'   => false,
			'published' => false,
		);
	}

	/**
	 * Published, consented reviews for the storefront.
	 *
	 * @param string $type    store | product | all
	 * @param int    $product Only reviews about this product (implies product type).
	 */
	public static function public_reviews( string $type, int $product, int $limit ): array {
		$type  = in_array( $type, array( 'store', 'product', 'all' ), true ) ? $type : 'all';
		$limit = max( 1, min( 100, $limit ) );
		if ( $product > 0 && 'product' !== get_post_type( $product ) ) {
			return array();
		}
		$key   = 'dsb_sm_reviews_' . md5( wp_json_encode( array( (int) get_option( self::VERSION, 1 ), $type, $product, $limit ) ) );

		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$meta = array(
			'relation' => 'AND',
			array(
				'key'   => '_dsb_review_consent',
				'value' => '1',
			),
		);
		if ( $product > 0 ) {
			$meta[] = array(
				'key'   => '_dsb_review_type',
				'value' => 'product',
			);
			$meta[] = array(
				'key'   => '_dsb_review_product',
				'value' => (string) $product,
			);
		} elseif ( 'all' !== $type ) {
			$meta[] = array(
				'key'   => '_dsb_review_type',
				'value' => $type,
			);
		}

		$query = new WP_Query(
			array(
				'post_type'           => self::CPT,
				'post_status'         => 'publish',
				'posts_per_page'      => $limit,
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'meta_query'          => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'orderby'             => 'date',
				'order'               => 'DESC',
			)
		);

		$out = array();
		foreach ( $query->posts as $post ) {
			$r = self::get( (int) $post->ID );
			if ( ! $r || ! $r['consent'] || ( '' === trim( $r['text'] ) && ! $r['photo'] ) ) {
				continue;
			}

			$product_out = null;
			if ( 'product' === $r['type'] && $r['product'] && function_exists( 'wc_get_product' ) ) {
				$p = wc_get_product( $r['product'] );
				if ( $p && 'publish' === $p->get_status() ) {
					$product_out = array(
						'id'   => $p->get_id(),
						'name' => wp_strip_all_tags( $p->get_name() ),
						'slug' => $p->get_slug(),
					);
				}
			}
			// A product review whose product is gone is not shown at all:
			// it must never drift onto another product.
			if ( 'product' === $r['type'] && ! $product_out ) {
				continue;
			}

			$photo = null;
			if ( $r['photo'] && wp_attachment_is_image( $r['photo'] ) ) {
				$photo = dsb_sm_resolve_image(
					array(
						'id'  => $r['photo'],
						'alt' => '',
					)
				);
				if ( '' === $photo['alt'] ) {
					$photo['alt'] = $product_out
						/* translators: %s: product name */
						? sprintf( __( 'Klantfoto van %s', 'dsb-store-manager' ), $product_out['name'] )
						: __( 'Klantfoto', 'dsb-store-manager' );
				}
			}

			$out[] = array(
				'id'       => $r['id'],
				'type'     => $r['type'],
				'name'     => $r['name'],
				'rating'   => $r['rating'] >= 1 && $r['rating'] <= 5 ? $r['rating'] : null,
				'text'     => $r['text'],
				'date'     => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $r['date'] ) ? $r['date'] : null,
				'verified' => (bool) $r['verified'],
				'photo'    => $photo,
				'product'  => $product_out,
			);
		}

		set_transient( $key, $out, HOUR_IN_SECONDS );
		return $out;
	}

	/** Every review photo, for the Media page. */
	public static function photos(): array {
		$ids = get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'meta_key'       => '_dsb_review_photo', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_compare'   => '>',
				'meta_value'     => '0', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'meta_type'      => 'NUMERIC',
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$r = self::get( (int) $id );
			if ( $r && $r['photo'] ) {
				$out[] = $r;
			}
		}
		return $out;
	}

	private static function changed( string $message, int $id, array $context = array() ): void {
		update_option( self::VERSION, (int) get_option( self::VERSION, 1 ) + 1, false );
		DSB_SM_Log::add( 'review', $message, $context, $id );
		dsb_sm_storefront_changed( array( 'dsb-reviews' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Saving                                                               */
	/* ------------------------------------------------------------------ */

	public static function handle_save(): void {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang om dit op te slaan.', 'dsb-store-manager' ), 403 );
		}
		check_admin_referer( 'dsb_sm_review_save' );

		$raw = isset( $_POST['review'] ) && is_array( $_POST['review'] ) ? wp_unslash( $_POST['review'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
		$id  = absint( $raw['id'] ?? 0 );
		if ( $id && ! self::get( $id ) ) {
			wp_die( esc_html__( 'Deze review bestaat niet meer.', 'dsb-store-manager' ), 404 );
		}

		$photo = absint( $raw['photo']['id'] ?? 0 );
		if ( $photo && ! wp_attachment_is_image( $photo ) ) {
			$photo = 0;
		}
		$date = sanitize_text_field( (string) ( $raw['date'] ?? '' ) );
		if ( '' !== $date ) {
			$dt = DateTime::createFromFormat( 'Y-m-d', $date );
			if ( ! $dt || $dt->format( 'Y-m-d' ) !== $date ) {
				$date = '';
			}
		}

		$review = array(
			'id'        => $id,
			'name'      => dsb_sm_text( $raw['name'] ?? '', 60 ),
			'rating'    => dsb_sm_int( $raw['rating'] ?? 0, 0, 5, 0 ),
			'text'      => dsb_sm_textarea( $raw['text'] ?? '', 2000 ),
			'photo'     => $photo,
			'type'      => 'product' === ( $raw['type'] ?? '' ) ? 'product' : 'store',
			'product'   => absint( $raw['product'] ?? 0 ),
			'date'      => $date,
			'verified'  => dsb_sm_bool( $raw['verified'] ?? false ),
			'consent'   => dsb_sm_bool( $raw['consent'] ?? false ),
			'published' => dsb_sm_bool( $raw['published'] ?? false ),
		);

		$errors = array();
		if ( '' === trim( $review['text'] ) && ! $review['photo'] ) {
			$errors[] = __( 'Een review heeft een foto of een tekst nodig.', 'dsb-store-manager' );
		}
		if ( 'product' === $review['type'] ) {
			$product = $review['product'] && function_exists( 'wc_get_product' ) ? wc_get_product( $review['product'] ) : null;
			if ( ! $product || 'trash' === $product->get_status() ) {
				$errors[] = __( 'Kies het product waar deze review over gaat, of maak er een winkelreview van.', 'dsb-store-manager' );
			} elseif ( $product->get_parent_id() ) {
				$review['product'] = $product->get_parent_id(); // A variation counts for its product.
			}
		} else {
			$review['product'] = 0;
		}

		if ( $errors ) {
			set_transient( 'dsb_sm_review_old_' . get_current_user_id(), $review, 120 );
			DSB_SM_Admin::notice( implode( ' ', $errors ), 'error' );
			wp_safe_redirect( DSB_SM_Admin::url( self::PAGE, $id ? array( 'action' => 'edit', 'id' => $id ) : array( 'action' => 'new' ) ) );
			exit;
		}

		$publish = $review['published'];
		if ( $publish && ! $review['consent'] ) {
			$publish = false;
			DSB_SM_Admin::notice( __( 'De review is als concept bewaard: zonder toestemming van de klant mag hij niet online.', 'dsb-store-manager' ), 'warning' );
		}

		$title = $review['name'] ? $review['name'] : ( 'product' === $review['type'] ? get_the_title( $review['product'] ) : __( 'Winkelreview', 'dsb-store-manager' ) );
		$post  = array(
			'post_type'    => self::CPT,
			'post_status'  => $publish ? 'publish' : 'draft',
			'post_title'   => wp_strip_all_tags( (string) $title ),
			'post_content' => $review['text'],
		);
		if ( $id ) {
			$post['ID'] = $id;
			$result     = wp_update_post( wp_slash( $post ), true );
		} else {
			$result = wp_insert_post( wp_slash( $post ), true );
		}
		if ( is_wp_error( $result ) ) {
			DSB_SM_Admin::notice( $result->get_error_message(), 'error' );
			wp_safe_redirect( DSB_SM_Admin::url( self::PAGE ) );
			exit;
		}
		$id = (int) $result;

		// The alt text lives on the attachment, where every use of the photo
		// reads it. An empty field never wipes an alt text written elsewhere.
		$alt = $review['photo'] ? dsb_sm_text( $raw['photo']['alt'] ?? '', 200 ) : '';
		if ( '' !== $alt ) {
			update_post_meta( $review['photo'], '_wp_attachment_image_alt', $alt );
		}

		update_post_meta( $id, '_dsb_review_name', $review['name'] );
		update_post_meta( $id, '_dsb_review_rating', $review['rating'] );
		update_post_meta( $id, '_dsb_review_photo', $review['photo'] );
		update_post_meta( $id, '_dsb_review_type', $review['type'] );
		update_post_meta( $id, '_dsb_review_product', $review['product'] );
		update_post_meta( $id, '_dsb_review_date', $review['date'] );
		update_post_meta( $id, '_dsb_review_verified', $review['verified'] ? '1' : '0' );
		update_post_meta( $id, '_dsb_review_consent', $review['consent'] ? '1' : '0' );

		self::changed(
			empty( $raw['id'] ) ? __( 'Review toegevoegd', 'dsb-store-manager' ) : __( 'Review bijgewerkt', 'dsb-store-manager' ),
			$id,
			array(
				'type'      => $review['type'],
				'product'   => $review['product'],
				'published' => $publish,
			)
		);

		DSB_SM_Admin::notice( $publish ? __( 'Opgeslagen en gepubliceerd.', 'dsb-store-manager' ) : __( 'Opgeslagen als concept.', 'dsb-store-manager' ), 'success' );
		wp_safe_redirect( DSB_SM_Admin::url( self::PAGE ) );
		exit;
	}

	public static function handle_delete(): void {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang.', 'dsb-store-manager' ), 403 );
		}
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		check_admin_referer( 'dsb_sm_review_delete_' . $id );

		$review = self::get( $id );
		if ( ! $review ) {
			wp_safe_redirect( DSB_SM_Admin::url( self::PAGE ) );
			exit;
		}

		$delete_photo = ! empty( $_POST['delete_photo'] ) && $review['photo'];
		wp_delete_post( $id, true );
		if ( $delete_photo ) {
			wp_delete_attachment( $review['photo'], true );
		}

		self::changed(
			__( 'Review verwijderd', 'dsb-store-manager' ),
			$id,
			array( 'photo_deleted' => (bool) $delete_photo )
		);
		DSB_SM_Admin::notice( $delete_photo ? __( 'Review en foto verwijderd.', 'dsb-store-manager' ) : __( 'Review verwijderd. De foto staat nog in de Mediabibliotheek.', 'dsb-store-manager' ), 'success' );
		wp_safe_redirect( DSB_SM_Admin::url( self::PAGE ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Screens                                                              */
	/* ------------------------------------------------------------------ */

	public static function render(): void {
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'new' === $action || ( 'edit' === $action && $id ) ) {
			self::render_form( 'edit' === $action ? $id : 0 );
			return;
		}
		if ( 'delete' === $action && $id ) {
			self::render_delete( $id );
			return;
		}
		self::render_list();
	}

	private static function stars( int $rating ): string {
		if ( $rating < 1 ) {
			return '';
		}
		/* translators: %d: rating out of five */
		return '<span class="dsb-stars" aria-label="' . esc_attr( sprintf( __( '%d van 5 sterren', 'dsb-store-manager' ), $rating ) ) . '">' . str_repeat( '★', $rating ) . '<span style="opacity:.25">' . str_repeat( '★', 5 - $rating ) . '</span></span>';
	}

	private static function render_list(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$type   = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable

		DSB_SM_Admin::header(
			__( 'Reviews', 'dsb-store-manager' ),
			__( 'Klantfoto’s en reviews die op de webshop staan. Alleen reviews met toestemming van de klant gaan online.', 'dsb-store-manager' ),
			array(
				array(
					'label'   => __( 'Review toevoegen', 'dsb-store-manager' ),
					'url'     => DSB_SM_Admin::url( self::PAGE, array( 'action' => 'new' ) ),
					'primary' => true,
				),
			)
		);

		$args = array(
			'post_type'      => self::CPT,
			'post_status'    => in_array( $status, array( 'publish', 'draft' ), true ) ? $status : array( 'publish', 'draft' ),
			'posts_per_page' => self::PER_PAGE,
			'paged'          => $paged,
			's'              => $search,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( in_array( $type, array( 'store', 'product' ), true ) ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'   => '_dsb_review_type',
					'value' => $type,
				),
			);
		}
		$query = new WP_Query( $args );

		echo '<div class="dsb-toolbar"><form method="get" role="search">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '">';
		echo '<label class="screen-reader-text" for="dsb-review-search">' . esc_html__( 'Zoek in reviews', 'dsb-store-manager' ) . '</label>';
		echo '<input class="dsb-input" type="search" id="dsb-review-search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Zoek op naam of tekst…', 'dsb-store-manager' ) . '">';
		echo '<select class="dsb-input dsb-select" name="type" aria-label="' . esc_attr__( 'Soort', 'dsb-store-manager' ) . '">';
		foreach ( array(
			''        => __( 'Alle soorten', 'dsb-store-manager' ),
			'store'   => __( 'Winkelreviews', 'dsb-store-manager' ),
			'product' => __( 'Productreviews', 'dsb-store-manager' ),
		) as $val => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $val ), selected( $type, $val, false ), esc_html( $label ) );
		}
		echo '</select><select class="dsb-input dsb-select" name="status" aria-label="' . esc_attr__( 'Status', 'dsb-store-manager' ) . '">';
		foreach ( array(
			''        => __( 'Alle statussen', 'dsb-store-manager' ),
			'publish' => __( 'Online', 'dsb-store-manager' ),
			'draft'   => __( 'Concept', 'dsb-store-manager' ),
		) as $val => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $val ), selected( $status, $val, false ), esc_html( $label ) );
		}
		echo '</select><button class="dsb-btn dsb-btn--small" type="submit">' . esc_html__( 'Filteren', 'dsb-store-manager' ) . '</button></form>';
		/* translators: %d: number of reviews */
		echo '<span class="dsb-help">' . esc_html( sprintf( _n( '%d review', '%d reviews', (int) $query->found_posts, 'dsb-store-manager' ), (int) $query->found_posts ) ) . '</span></div>';

		if ( ! $query->have_posts() ) {
			DSB_SM_UI::empty_state(
				'' !== $search || '' !== $type || '' !== $status ? __( 'Geen reviews gevonden', 'dsb-store-manager' ) : __( 'Nog geen reviews', 'dsb-store-manager' ),
				__( 'Voeg een klantfoto of review toe. Gebruik alleen echte foto’s en teksten van klanten die toestemming gaven.', 'dsb-store-manager' ),
				__( 'Review toevoegen', 'dsb-store-manager' ),
				DSB_SM_Admin::url( self::PAGE, array( 'action' => 'new' ) )
			);
			return;
		}

		echo '<div class="dsb-table-wrap"><table class="dsb-table"><thead><tr>';
		echo '<th>' . esc_html__( 'Foto', 'dsb-store-manager' ) . '</th><th>' . esc_html__( 'Review', 'dsb-store-manager' ) . '</th><th>' . esc_html__( 'Over', 'dsb-store-manager' ) . '</th><th>' . esc_html__( 'Datum', 'dsb-store-manager' ) . '</th><th>' . esc_html__( 'Status', 'dsb-store-manager' ) . '</th><th><span class="screen-reader-text">' . esc_html__( 'Acties', 'dsb-store-manager' ) . '</span></th>';
		echo '</tr></thead><tbody>';
		foreach ( $query->posts as $post ) {
			$r = self::get( (int) $post->ID );
			if ( ! $r ) {
				continue;
			}
			$thumb = $r['photo'] ? wp_get_attachment_image_url( $r['photo'], 'thumbnail' ) : '';
			echo '<tr><td>';
			if ( $thumb ) {
				echo '<img class="dsb-table__thumb" src="' . esc_url( $thumb ) . '" alt="">';
			} else {
				echo '<span class="dsb-table__thumb" aria-hidden="true"></span>';
			}
			echo '</td><td><span class="dsb-table__title">' . esc_html( $r['name'] ? $r['name'] : __( 'Zonder naam', 'dsb-store-manager' ) ) . '</span> ' . self::stars( $r['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- stars() escapes.
			if ( '' !== $r['text'] ) {
				echo '<span class="dsb-table__sub dsb-table__text">' . esc_html( $r['text'] ) . '</span>';
			}
			echo '</td><td>';
			if ( 'product' === $r['type'] ) {
				echo DSB_SM_UI::badge( __( 'Product', 'dsb-store-manager' ), 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				$name = $r['product'] ? get_the_title( $r['product'] ) : '';
				echo '<span class="dsb-table__sub">' . esc_html( $name ? $name : __( 'Product ontbreekt', 'dsb-store-manager' ) ) . '</span>';
			} else {
				echo DSB_SM_UI::badge( __( 'Winkel', 'dsb-store-manager' ), 'neutral' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</td><td class="num">' . esc_html( $r['date'] ? wp_date( 'j M Y', strtotime( $r['date'] ) ) : '—' ) . '</td><td><span class="dsb-chiplist">';
			echo $r['published'] ? DSB_SM_UI::badge( __( 'Online', 'dsb-store-manager' ), 'ok' ) : DSB_SM_UI::badge( __( 'Concept', 'dsb-store-manager' ), 'neutral' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			if ( ! $r['consent'] ) {
				echo DSB_SM_UI::badge( __( 'Geen toestemming', 'dsb-store-manager' ), 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			if ( $r['verified'] ) {
				echo DSB_SM_UI::badge( __( 'Geverifieerd', 'dsb-store-manager' ), 'accent' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</span></td><td><span class="dsb-row-actions">';
			echo '<a class="dsb-btn dsb-btn--small" href="' . esc_url( DSB_SM_Admin::url( self::PAGE, array( 'action' => 'edit', 'id' => $r['id'] ) ) ) . '">' . esc_html__( 'Bewerken', 'dsb-store-manager' ) . '</a>';
			echo '<a class="dsb-btn dsb-btn--small dsb-btn--quiet" href="' . esc_url( wp_nonce_url( DSB_SM_Admin::url( self::PAGE, array( 'action' => 'delete', 'id' => $r['id'] ) ), 'dsb_sm_review_confirm_' . $r['id'] ) ) . '">' . esc_html__( 'Verwijderen', 'dsb-store-manager' ) . '</a>';
			echo '</span></td></tr>';
		}
		echo '</tbody></table></div>';

		$pages = (int) $query->max_num_pages;
		if ( $pages > 1 ) {
			echo '<nav class="dsb-toolbar" aria-label="' . esc_attr__( 'Paginering', 'dsb-store-manager' ) . '" style="margin-top:12px"><span class="dsb-help">';
			/* translators: 1: current page, 2: total pages */
			echo esc_html( sprintf( __( 'Pagina %1$d van %2$d', 'dsb-store-manager' ), $paged, $pages ) );
			echo '</span><span class="dsb-row-actions">';
			$base = array_filter(
				array(
					's'      => $search,
					'type'   => $type,
					'status' => $status,
				)
			);
			if ( $paged > 1 ) {
				echo '<a class="dsb-btn dsb-btn--small" href="' . esc_url( DSB_SM_Admin::url( self::PAGE, $base + array( 'paged' => $paged - 1 ) ) ) . '">' . esc_html__( 'Vorige', 'dsb-store-manager' ) . '</a>';
			}
			if ( $paged < $pages ) {
				echo '<a class="dsb-btn dsb-btn--small" href="' . esc_url( DSB_SM_Admin::url( self::PAGE, $base + array( 'paged' => $paged + 1 ) ) ) . '">' . esc_html__( 'Volgende', 'dsb-store-manager' ) . '</a>';
			}
			echo '</span></nav>';
		}
	}

	private static function render_form( int $id ): void {
		$review = $id ? self::get( $id ) : self::blank();
		if ( ! $review ) {
			DSB_SM_Admin::header( __( 'Review niet gevonden', 'dsb-store-manager' ) );
			DSB_SM_UI::empty_state( __( 'Deze review bestaat niet meer', 'dsb-store-manager' ), __( 'Misschien is hij al verwijderd.', 'dsb-store-manager' ), __( 'Terug naar reviews', 'dsb-store-manager' ), DSB_SM_Admin::url( self::PAGE ) );
			return;
		}
		$old = get_transient( 'dsb_sm_review_old_' . get_current_user_id() );
		if ( is_array( $old ) && (int) ( $old['id'] ?? 0 ) === $id ) {
			$review = array_merge( $review, $old );
		}
		delete_transient( 'dsb_sm_review_old_' . get_current_user_id() );

		DSB_SM_Admin::header(
			$id ? __( 'Review bewerken', 'dsb-store-manager' ) : __( 'Review toevoegen', 'dsb-store-manager' ),
			__( 'Gebruik alleen echte foto’s en teksten van klanten. Een review gaat pas online als de klant toestemming gaf.', 'dsb-store-manager' ),
			array(
				array(
					'label' => __( 'Terug naar reviews', 'dsb-store-manager' ),
					'url'   => DSB_SM_Admin::url( self::PAGE ),
				),
			)
		);

		echo '<form class="dsb-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-dsb-form>';
		echo '<input type="hidden" name="action" value="dsb_sm_review_save">';
		echo '<input type="hidden" name="review[id]" value="' . (int) $id . '">';
		wp_nonce_field( 'dsb_sm_review_save' );

		echo '<div class="dsb-split"><div>';

		DSB_SM_UI::card_open( __( 'Foto en tekst', 'dsb-store-manager' ), __( 'Een review heeft een foto, een tekst of allebei.', 'dsb-store-manager' ) );
		DSB_SM_UI::image(
			'review[photo]',
			array(
				'id'  => $review['photo'],
				'url' => '',
				'alt' => $review['photo'] ? (string) get_post_meta( $review['photo'], '_wp_attachment_image_alt', true ) : '',
			),
			__( 'Klantfoto', 'dsb-store-manager' ),
			array(
				'focal'       => false,
				'recommended' => __( 'minstens 1080 × 1350 px, staand', 'dsb-store-manager' ),
				'where'       => __( 'Homepage → Gedragen door onze klanten, en bij het product als het een productreview is', 'dsb-store-manager' ),
			)
		);
		echo '<div style="height:16px"></div>';
		DSB_SM_UI::textarea( 'review[text]', $review['text'], __( 'Wat schreef de klant?', 'dsb-store-manager' ), array( 'rows' => 4, 'maxlength' => 2000, 'help' => __( 'Neem de tekst letterlijk over. Laat leeg als er alleen een foto is.', 'dsb-store-manager' ) ) );
		echo '<div style="height:16px"></div>';
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'review[name]', $review['name'], __( 'Naam zoals de klant die wil tonen', 'dsb-store-manager' ), array( 'maxlength' => 60, 'placeholder' => __( 'Bijvoorbeeld: Daan, Amsterdam', 'dsb-store-manager' ), 'help' => __( 'Optioneel. Alleen een naam die de klant zelf heeft goedgekeurd.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::text( 'review[date]', $review['date'], __( 'Datum', 'dsb-store-manager' ), array( 'type' => 'date' ) );
		DSB_SM_UI::grid_close();

		echo '<div class="dsb-field" style="margin-top:16px"><span class="dsb-field__label">' . esc_html__( 'Beoordeling', 'dsb-store-manager' ) . '</span><div class="dsb-rating">';
		for ( $i = 0; $i <= 5; $i++ ) {
			printf(
				'<label><input type="radio" name="review[rating]" value="%1$d"%2$s> %3$s</label>',
				(int) $i,
				checked( (int) $review['rating'], $i, false ),
				esc_html( 0 === $i ? __( 'Geen', 'dsb-store-manager' ) : str_repeat( '★', $i ) )
			);
		}
		echo '</div>';
		DSB_SM_UI::help( __( 'Alleen invullen als de klant zelf sterren gaf.', 'dsb-store-manager' ) );
		echo '</div>';
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Waar gaat de review over?', 'dsb-store-manager' ), __( 'Een productreview staat bij dat product. Een winkelreview gaat over de bestelling of de service.', 'dsb-store-manager' ) );
		echo '<div class="dsb-radio-cards" data-dsb-review-type>';
		foreach ( array(
			'store'   => array( __( 'Over de winkel', 'dsb-store-manager' ), __( 'Service, levering, de bestelling in het algemeen.', 'dsb-store-manager' ) ),
			'product' => array( __( 'Over één product', 'dsb-store-manager' ), __( 'Komt bij dat product te staan, nooit bij een ander product.', 'dsb-store-manager' ) ),
		) as $val => $text ) {
			printf(
				'<label><input type="radio" name="review[type]" value="%1$s"%2$s><span><strong>%3$s</strong><span>%4$s</span></span></label>',
				esc_attr( $val ),
				checked( $review['type'], $val, false ),
				esc_html( $text[0] ),
				esc_html( $text[1] )
			);
		}
		echo '</div><div style="height:16px"></div>';
		dsb_sm_product_search_field( 'review[product]', $review['product'] ? array( $review['product'] ) : array(), __( 'Product (alleen bij een productreview)', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		echo '</div><div>';

		DSB_SM_UI::card_open( __( 'Publiceren', 'dsb-store-manager' ) );
		printf(
			'<label class="dsb-check"><input type="checkbox" name="review[consent]" value="1"%1$s><span><strong>%2$s</strong><span>%3$s</span></span></label>',
			checked( $review['consent'], true, false ),
			esc_html__( 'De klant gaf toestemming om dit te publiceren', 'dsb-store-manager' ),
			esc_html__( 'Verplicht om online te zetten. Trekt de klant toestemming in, haal de review dan weg.', 'dsb-store-manager' )
		);
		echo '<div style="height:10px"></div>';
		printf(
			'<label class="dsb-check"><input type="checkbox" name="review[verified]" value="1"%1$s><span><strong>%2$s</strong><span>%3$s</span></span></label>',
			checked( $review['verified'], true, false ),
			esc_html__( 'Geverifieerde aankoop', 'dsb-store-manager' ),
			esc_html__( 'Alleen aanvinken als je de bestelling van deze klant hebt gecontroleerd.', 'dsb-store-manager' )
		);
		echo '<div style="height:14px"></div>';
		DSB_SM_UI::toggle( 'review[published]', (bool) $review['published'], __( 'Online zetten', 'dsb-store-manager' ), __( 'Uit = concept, alleen zichtbaar hier.', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		if ( $id ) {
			echo '<p><a class="dsb-btn dsb-btn--danger dsb-btn--small" href="' . esc_url( wp_nonce_url( DSB_SM_Admin::url( self::PAGE, array( 'action' => 'delete', 'id' => $id ) ), 'dsb_sm_review_confirm_' . $id ) ) . '">' . esc_html__( 'Review verwijderen', 'dsb-store-manager' ) . '</a></p>';
		}
		echo '</div></div>';

		DSB_SM_Admin::form_close( $id ? __( 'Review opslaan', 'dsb-store-manager' ) : __( 'Review toevoegen', 'dsb-store-manager' ) );
	}

	private static function render_delete( int $id ): void {
		check_admin_referer( 'dsb_sm_review_confirm_' . $id );
		$review = self::get( $id );
		DSB_SM_Admin::header( __( 'Review verwijderen', 'dsb-store-manager' ) );
		if ( ! $review ) {
			DSB_SM_UI::empty_state( __( 'Deze review bestaat niet meer', 'dsb-store-manager' ), __( 'Misschien is hij al verwijderd.', 'dsb-store-manager' ), __( 'Terug naar reviews', 'dsb-store-manager' ), DSB_SM_Admin::url( self::PAGE ) );
			return;
		}

		DSB_SM_UI::card_open( __( 'Weet je het zeker?', 'dsb-store-manager' ), __( 'De review verdwijnt van de webshop. Dit kun je niet ongedaan maken.', 'dsb-store-manager' ) );
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="dsb_sm_review_delete"><input type="hidden" name="id" value="' . (int) $id . '">';
		wp_nonce_field( 'dsb_sm_review_delete_' . $id );
		if ( $review['photo'] ) {
			$thumb = wp_get_attachment_image_url( $review['photo'], 'thumbnail' );
			if ( $thumb ) {
				echo '<p><img class="dsb-table__thumb" style="width:96px;height:96px" src="' . esc_url( $thumb ) . '" alt=""></p>';
			}
			printf(
				'<label class="dsb-check"><input type="checkbox" name="delete_photo" value="1"><span><strong>%1$s</strong><span>%2$s</span></span></label>',
				esc_html__( 'Ook de foto uit de Mediabibliotheek verwijderen', 'dsb-store-manager' ),
				esc_html__( 'Doe dit als de klant vroeg om de foto weg te halen. Laat dit uit als je de foto ergens anders nog gebruikt.', 'dsb-store-manager' )
			);
			echo '<div style="height:16px"></div>';
		}
		echo '<p class="dsb-row-actions" style="justify-content:flex-start"><button type="submit" class="dsb-btn dsb-btn--danger">' . esc_html__( 'Definitief verwijderen', 'dsb-store-manager' ) . '</button>';
		echo '<a class="dsb-btn dsb-btn--quiet" href="' . esc_url( DSB_SM_Admin::url( self::PAGE ) ) . '">' . esc_html__( 'Annuleren', 'dsb-store-manager' ) . '</a></p>';
		echo '</form>';
		DSB_SM_UI::card_close();
	}
}

DSB_SM_Reviews::init();
