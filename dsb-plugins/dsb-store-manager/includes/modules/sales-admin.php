<?php
/**
 * Sale Manager screens: overview per status, the campaign form, the preview
 * (nothing changes until it is confirmed there), the item list and the
 * margin setting. Every mutation is a nonce-checked admin-post request.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Sales_Admin {

	private const PAGE = 'dsb-sm-sales';

	public static function init(): void {
		add_action( 'admin_post_dsb_sm_campaign', array( self::class, 'handle' ) );
		add_action( 'admin_post_dsb_sm_sales_settings', array( self::class, 'handle_settings' ) );
	}

	private static function status_labels(): array {
		return array(
			'draft'     => array( __( 'Concept', 'dsb-store-manager' ), 'neutral' ),
			'scheduled' => array( __( 'Gepland', 'dsb-store-manager' ), 'info' ),
			'active'    => array( __( 'Actief', 'dsb-store-manager' ), 'ok' ),
			'paused'    => array( __( 'Gepauzeerd', 'dsb-store-manager' ), 'warn' ),
			'ended'     => array( __( 'Afgelopen', 'dsb-store-manager' ), 'neutral' ),
		);
	}

	private static function item_labels(): array {
		return array(
			'pending'    => array( __( 'Wordt verwerkt', 'dsb-store-manager' ), 'info' ),
			'applied'    => array( __( 'Afgeprijsd', 'dsb-store-manager' ), 'ok' ),
			'skipped'    => array( __( 'Overgeslagen', 'dsb-store-manager' ), 'warn' ),
			'waiting'    => array( __( 'Wacht op voorrang', 'dsb-store-manager' ), 'info' ),
			'superseded' => array( __( 'Overgenomen', 'dsb-store-manager' ), 'neutral' ),
			'restored'   => array( __( 'Teruggezet', 'dsb-store-manager' ), 'neutral' ),
			'conflict'   => array( __( 'Handmatig aangepast', 'dsb-store-manager' ), 'bad' ),
			'cancelled'  => array( __( 'Vervallen', 'dsb-store-manager' ), 'neutral' ),
		);
	}

	private static function action_url( string $op, int $id ): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'dsb_sm_campaign',
					'op'     => $op,
					'id'     => $id,
				),
				admin_url( 'admin-post.php' )
			),
			'dsb_sm_campaign_' . $op . '_' . $id
		);
	}

	private static function money( ?float $amount ): string {
		return null === $amount ? '—' : wp_strip_all_tags( wc_price( $amount ) );
	}

	private static function discount_label( object $c ): string {
		return 'percent' === $c->discount_type
			? rtrim( rtrim( number_format( $c->discount_value, 2, ',', '' ), '0' ), ',' ) . '%'
			: self::money( $c->discount_value );
	}

	/** "15 dec 2026, 20:57 → geen einddatum"; a draft without a start says when it would start. */
	private static function period_label( object $c ): string {
		$end = $c->ends_at ? DSB_SM_Sales::human( $c->ends_at ) : __( 'geen einddatum', 'dsb-store-manager' );
		if ( $c->starts_at ) {
			return DSB_SM_Sales::human( $c->starts_at ) . ' → ' . $end;
		}
		/* translators: %s: end date or "geen einddatum" */
		return sprintf( __( 'Start na de preview · %s', 'dsb-store-manager' ), $c->ends_at ? sprintf( /* translators: %s: end date */ __( 'tot %s', 'dsb-store-manager' ), $end ) : $end );
	}

	private static function term_names( array $slugs, string $taxonomy ): string {
		$names = array();
		foreach ( $slugs as $slug ) {
			$term    = get_term_by( 'slug', $slug, $taxonomy );
			$names[] = $term ? $term->name : $slug;
		}
		return implode( ', ', $names );
	}

	private static function scope_label( object $c ): string {
		$s = $c->scope_data;
		switch ( $s['type'] ) {
			case 'all':
				$text = __( 'Hele winkel', 'dsb-store-manager' );
				break;
			case 'brands':
				$text = self::term_names( $s['brands'], 'product_brand' );
				break;
			case 'categories':
				$text = self::term_names( $s['categories'], 'product_cat' );
				break;
			case 'variations':
				/* translators: %d: number of sizes */
				$text = sprintf( _n( '%d maat', '%d maten', count( $s['variations'] ), 'dsb-store-manager' ), count( $s['variations'] ) );
				break;
			default:
				/* translators: %d: number of products */
				$text = sprintf( _n( '%d product', '%d producten', count( $s['products'] ), 'dsb-store-manager' ), count( $s['products'] ) );
		}
		$extra = array();
		if ( '' !== $c->gender ) {
			foreach ( (array) ( DSB_SM_Settings::get( 'navigation' )['genders'] ?? array() ) as $g ) {
				if ( ( $g['id'] ?? '' ) === $c->gender ) {
					$extra[] = (string) $g['label'];
				}
			}
		}
		if ( $c->in_stock_only ) {
			$extra[] = __( 'alleen op voorraad', 'dsb-store-manager' );
		}
		$excluded = count( $c->exclusion_data['products'] ) + count( $c->exclusion_data['brands'] ) + count( $c->exclusion_data['categories'] );
		if ( $excluded ) {
			/* translators: %d: number of exclusions */
			$extra[] = sprintf( __( '%d uitgesloten', 'dsb-store-manager' ), $excluded );
		}
		return $text . ( $extra ? ' · ' . implode( ' · ', $extra ) : '' );
	}

	/* ------------------------------------------------------------------ */
	/* Router                                                               */
	/* ------------------------------------------------------------------ */

	public static function render(): void {
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'list'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		switch ( $view ) {
			case 'edit':
				self::render_edit( $id );
				break;
			case 'preview':
				self::render_preview( $id );
				break;
			case 'items':
				self::render_items( $id );
				break;
			case 'settings':
				self::render_settings();
				break;
			default:
				self::render_list();
		}
	}

	private static function inline_css(): void {
		echo '<style>
.dsb-stats--fit { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
.dsb-sale-product { color: inherit; font-weight: 600; text-decoration: none; }
.dsb-sale-product:hover, .dsb-sale-product:focus { text-decoration: underline; }
.dsb-btn.dsb-sale-delete { color: var(--dsb-bad); }
.dsb-sale-name { font-weight: 700; display: block; }
.dsb-sale-sub { color: var(--dsb-muted); font-size: 12px; }
.dsb-row-actions { display: flex; flex-wrap: wrap; gap: 6px; }
.dsb-notes { display: flex; flex-direction: column; align-items: flex-start; gap: 4px; min-width: 220px; }
.dsb-notes .dsb-badge { white-space: normal; text-align: left; line-height: 1.35; }
.dsb-preview-actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-top: 14px; }
.dsb-confirm-floor { display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; border: 1px solid #f3c7c1; border-radius: 10px; background: var(--dsb-bad-bg); margin-top: 12px; }
.dsb-confirm-floor input { margin-top: 3px; }
.dsb-scope-panel[hidden] { display: none !important; }
.dsb .select2-container { min-width: 100%; }
.dsb-radio-row { display: flex; flex-wrap: wrap; gap: 8px; }
.dsb-radio-row label { display: inline-flex; gap: 8px; align-items: center; padding: 8px 12px; border: 1px solid var(--dsb-line); border-radius: 10px; background: #fff; cursor: pointer; }
.dsb-radio-row input:checked + span { font-weight: 700; color: var(--dsb-accent); }
.dsb-pager { display: flex; gap: 8px; align-items: center; justify-content: flex-end; margin-top: 12px; }
</style>';
	}

	/* ------------------------------------------------------------------ */
	/* Overview                                                             */
	/* ------------------------------------------------------------------ */

	private static function render_list(): void {
		self::inline_css();
		DSB_SM_Admin::header(
			__( 'Sale Manager', 'dsb-store-manager' ),
			__( 'Zet een sale op zonder CSV: kies producten, merken of categorieën, bekijk eerst wat er verandert en start of plan de campagne. Na afloop komen de oude prijzen vanzelf terug.', 'dsb-store-manager' ),
			array(
				array(
					'label' => __( 'Marge-instelling', 'dsb-store-manager' ),
					'url'   => DSB_SM_Admin::url( self::PAGE, array( 'view' => 'settings' ) ),
				),
				array(
					'label'   => __( 'Nieuwe campagne', 'dsb-store-manager' ),
					'url'     => DSB_SM_Admin::url( self::PAGE, array( 'view' => 'edit' ) ),
					'primary' => true,
				),
			)
		);

		$counts = DSB_SM_Sales::counts();
		$tab    = DSB_SM_Admin::current_tab( 'all' );
		$labels = self::status_labels();
		$tabs   = array( 'all' => sprintf( '%s (%d)', __( 'Alle', 'dsb-store-manager' ), array_sum( $counts ) ) );
		foreach ( array( 'active', 'scheduled', 'draft', 'paused', 'ended' ) as $status ) {
			$tabs[ $status ] = sprintf( '%s (%d)', $labels[ $status ][0], $counts[ $status ] );
		}
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'all';
		}
		DSB_SM_Admin::tabs( self::PAGE, $tabs, $tab );

		$campaigns = DSB_SM_Sales::all( 'all' === $tab ? '' : $tab );
		if ( ! $campaigns ) {
			DSB_SM_UI::empty_state(
				__( 'Nog geen campagnes', 'dsb-store-manager' ),
				__( 'Maak een campagne aan, bijvoorbeeld 20% korting op een merk. Je ziet eerst een preview van alle prijzen voordat er iets verandert.', 'dsb-store-manager' ),
				__( 'Nieuwe campagne', 'dsb-store-manager' ),
				DSB_SM_Admin::url( self::PAGE, array( 'view' => 'edit' ) )
			);
		} else {
			echo '<div class="dsb-table-wrap"><table class="dsb-table"><thead><tr>';
			foreach ( array( __( 'Campagne', 'dsb-store-manager' ), __( 'Status', 'dsb-store-manager' ), __( 'Korting', 'dsb-store-manager' ), __( 'Bereik', 'dsb-store-manager' ), __( 'Prioriteit', 'dsb-store-manager' ), __( 'Artikelen', 'dsb-store-manager' ), '' ) as $th ) {
				echo '<th>' . esc_html( $th ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $campaigns as $c ) {
				$items = DSB_SM_Sales::item_counts( $c->id );
				echo '<tr><td>';
				echo '<span class="dsb-sale-name">' . esc_html( $c->name ) . '</span>';
				echo '<span class="dsb-sale-sub">' . esc_html( self::period_label( $c ) ) . '</span>';
				echo '</td><td>' . DSB_SM_UI::badge( $labels[ $c->status ][0] ?? $c->status, $labels[ $c->status ][1] ?? 'neutral' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<td class="num">' . esc_html( self::discount_label( $c ) ) . '</td>';
				echo '<td>' . esc_html( self::scope_label( $c ) ) . '</td>';
				echo '<td class="num">' . esc_html( (string) $c->priority ) . '</td>';
				echo '<td class="num">';
				if ( $items ) {
					/* translators: 1: applied count, 2: total */
					echo esc_html( sprintf( __( '%1$d van %2$d afgeprijsd', 'dsb-store-manager' ), $items['applied'] ?? 0, array_sum( $items ) ) );
				} else {
					echo '—';
				}
				echo '</td><td><div class="dsb-row-actions">';
				self::row_actions( $c );
				echo '</div></td></tr>';
			}
			echo '</tbody></table></div>';
		}

		$log = array_merge( DSB_SM_Log::recent( 8, 'campaign' ), DSB_SM_Log::recent( 4, 'price' ) );
		usort( $log, static fn( $a, $b ) => (int) $b->id <=> (int) $a->id );
		if ( $log ) {
			echo '<div style="height:20px"></div>';
			DSB_SM_UI::card_open( __( 'Laatste wijzigingen', 'dsb-store-manager' ), __( 'Elke prijswijziging van een campagne staat in het wijzigingslog, met de oude en nieuwe prijs.', 'dsb-store-manager' ) );
			echo '<ul class="dsb-log">';
			foreach ( array_slice( $log, 0, 10 ) as $row ) {
				echo '<li><span>' . esc_html( $row->message ) . '</span><span class="dsb-log__who">' . esc_html( DSB_SM_Log::describe_actor( $row ) ) . '</span></li>';
			}
			echo '</ul>';
			DSB_SM_UI::card_close();
		}
	}

	private static function row_actions( object $c ): void {
		$btn = static function ( string $label, string $url, string $class = 'dsb-btn--ghost', string $confirm = '' ) {
			printf(
				'<a class="dsb-btn dsb-btn--small %1$s" href="%2$s"%4$s>%3$s</a>',
				esc_attr( $class ),
				esc_url( $url ),
				esc_html( $label ),
				'' !== $confirm ? ' data-dsb-confirm="' . esc_attr( $confirm ) . '"' : ''
			);
		};
		switch ( $c->status ) {
			case 'draft':
				$btn( __( 'Preview & starten', 'dsb-store-manager' ), DSB_SM_Admin::url( self::PAGE, array( 'view' => 'preview', 'id' => $c->id ) ), 'dsb-btn--primary' );
				$btn( __( 'Bewerken', 'dsb-store-manager' ), DSB_SM_Admin::url( self::PAGE, array( 'view' => 'edit', 'id' => $c->id ) ) );
				$btn( __( 'Dupliceren', 'dsb-store-manager' ), self::action_url( 'duplicate', $c->id ), 'dsb-btn--quiet' );
				$btn( __( 'Verwijderen', 'dsb-store-manager' ), self::action_url( 'delete', $c->id ), 'dsb-btn--quiet dsb-sale-delete', __( 'Dit concept verwijderen?', 'dsb-store-manager' ) );
				break;
			case 'scheduled':
				$btn( __( 'Preview', 'dsb-store-manager' ), DSB_SM_Admin::url( self::PAGE, array( 'view' => 'preview', 'id' => $c->id ) ) );
				$btn( __( 'Bewerken', 'dsb-store-manager' ), DSB_SM_Admin::url( self::PAGE, array( 'view' => 'edit', 'id' => $c->id ) ) );
				$btn( __( 'Annuleren', 'dsb-store-manager' ), self::action_url( 'stop', $c->id ), 'dsb-btn--danger', __( 'De geplande campagne annuleren? Er zijn nog geen prijzen veranderd.', 'dsb-store-manager' ) );
				break;
			case 'active':
				$btn( __( 'Artikelen', 'dsb-store-manager' ), DSB_SM_Admin::url( self::PAGE, array( 'view' => 'items', 'id' => $c->id ) ) );
				$btn( __( 'Pauzeren', 'dsb-store-manager' ), self::action_url( 'pause', $c->id ), 'dsb-btn--ghost', __( 'Pauzeren zet alle prijzen van deze campagne terug tot je hem hervat. Doorgaan?', 'dsb-store-manager' ) );
				$btn( __( 'Stoppen', 'dsb-store-manager' ), self::action_url( 'stop', $c->id ), 'dsb-btn--danger', __( 'De campagne stoppen en alle prijzen terugzetten? Dit kun je niet hervatten.', 'dsb-store-manager' ) );
				break;
			case 'paused':
				$btn( __( 'Hervatten', 'dsb-store-manager' ), self::action_url( 'resume', $c->id ), 'dsb-btn--primary', __( 'De campagne hervatten? De kortingen worden opnieuw toegepast.', 'dsb-store-manager' ) );
				$btn( __( 'Bewerken', 'dsb-store-manager' ), DSB_SM_Admin::url( self::PAGE, array( 'view' => 'edit', 'id' => $c->id ) ) );
				$btn( __( 'Stoppen', 'dsb-store-manager' ), self::action_url( 'stop', $c->id ), 'dsb-btn--danger', __( 'De campagne definitief stoppen?', 'dsb-store-manager' ) );
				break;
			default:
				$btn( __( 'Artikelen', 'dsb-store-manager' ), DSB_SM_Admin::url( self::PAGE, array( 'view' => 'items', 'id' => $c->id ) ) );
		}
		if ( 'draft' !== $c->status ) {
			$btn( __( 'Dupliceren', 'dsb-store-manager' ), self::action_url( 'duplicate', $c->id ), 'dsb-btn--quiet' );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Form                                                                 */
	/* ------------------------------------------------------------------ */

	private static function product_select( string $name, array $ids, string $action, string $placeholder ): void {
		printf(
			'<select class="wc-product-search" multiple="multiple" style="width:100%%" name="%1$s[]" data-placeholder="%2$s" data-action="%3$s" data-allow_clear="true">',
			esc_attr( $name ),
			esc_attr( $placeholder ),
			esc_attr( $action )
		);
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				printf( '<option value="%1$d" selected="selected">%2$s</option>', (int) $id, esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) );
			}
		}
		echo '</select>';
	}

	private static function render_edit( int $id ): void {
		self::inline_css();
		$c = $id ? DSB_SM_Sales::get( $id ) : null;
		if ( $id && ! $c ) {
			DSB_SM_Admin::header( __( 'Campagne niet gevonden', 'dsb-store-manager' ) );
			return;
		}
		if ( $c && ! in_array( $c->status, array( 'draft', 'scheduled', 'paused' ), true ) ) {
			DSB_SM_Admin::header( $c->name, __( 'Een actieve of afgelopen campagne kun je niet bewerken. Dupliceer hem om een nieuwe te maken.', 'dsb-store-manager' ), array( array( 'label' => __( 'Terug naar overzicht', 'dsb-store-manager' ), 'url' => DSB_SM_Admin::url( self::PAGE ) ) ) );
			return;
		}

		// After a validation error the form comes back with what was typed.
		$kept = get_transient( 'dsb_sm_campaign_form_' . get_current_user_id() );
		delete_transient( 'dsb_sm_campaign_form_' . get_current_user_id() );
		$v = is_array( $kept ) && (int) ( $kept['_id'] ?? -1 ) === $id ? $kept : array(
			'name'               => $c ? $c->name : '',
			'discount_type'      => $c ? $c->discount_type : 'percent',
			'discount_value'     => $c ? rtrim( rtrim( (string) $c->discount_value, '0' ), '.' ) : '',
			'starts_at'          => $c ? DSB_SM_Sales::utc_to_local( $c->starts_at ) : '',
			'ends_at'            => $c ? DSB_SM_Sales::utc_to_local( $c->ends_at ) : '',
			'scope_type'         => $c ? $c->scope_data['type'] : 'brands',
			'products'           => $c ? $c->scope_data['products'] : array(),
			'variations'         => $c ? $c->scope_data['variations'] : array(),
			'brands'             => $c ? $c->scope_data['brands'] : array(),
			'categories'         => $c ? $c->scope_data['categories'] : array(),
			'exclude_products'   => $c ? $c->exclusion_data['products'] : array(),
			'exclude_brands'     => $c ? $c->exclusion_data['brands'] : array(),
			'exclude_categories' => $c ? $c->exclusion_data['categories'] : array(),
			'gender'             => $c ? $c->gender : '',
			'in_stock_only'      => $c ? (bool) $c->in_stock_only : false,
			'priority'           => $c ? $c->priority : 10,
		);

		DSB_SM_Admin::header(
			$c ? $c->name : __( 'Nieuwe campagne', 'dsb-store-manager' ),
			$c && 'draft' !== $c->status
				? __( 'Na opslaan staat de campagne weer in concept. Bekijk daarna de preview en plan hem opnieuw in.', 'dsb-store-manager' )
				: __( 'Er verandert nog niets: na opslaan zie je eerst een preview van alle prijzen.', 'dsb-store-manager' ),
			array( array( 'label' => __( 'Terug naar overzicht', 'dsb-store-manager' ), 'url' => DSB_SM_Admin::url( self::PAGE ) ) )
		);

		echo '<form class="dsb-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-dsb-form>';
		echo '<input type="hidden" name="action" value="dsb_sm_campaign"><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="' . esc_attr( (string) $id ) . '">';
		wp_nonce_field( 'dsb_sm_campaign_save_' . $id );

		DSB_SM_UI::card_open( __( 'Campagne', 'dsb-store-manager' ), __( 'Naam, korting en periode. Tijden zijn Nederlandse tijd.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'campaign[name]', $v['name'], __( 'Naam', 'dsb-store-manager' ), array( 'required' => true, 'maxlength' => 190, 'placeholder' => __( 'Bijvoorbeeld: Winter sale Loro Piana', 'dsb-store-manager' ) ) );
		echo '<div class="dsb-field"><span class="dsb-field__label">' . esc_html__( 'Soort korting', 'dsb-store-manager' ) . '</span><div class="dsb-radio-row">';
		foreach ( array( 'percent' => __( 'Percentage', 'dsb-store-manager' ), 'fixed' => __( 'Vast bedrag', 'dsb-store-manager' ) ) as $val => $label ) {
			printf( '<label><input type="radio" name="campaign[discount_type]" value="%1$s"%2$s data-dsb-discount-type> <span>%3$s</span></label>', esc_attr( $val ), checked( $v['discount_type'], $val, false ), esc_html( $label ) );
		}
		echo '</div></div>';
		DSB_SM_UI::number(
			'campaign[discount_value]',
			$v['discount_value'],
			__( 'Korting', 'dsb-store-manager' ),
			array(
				'min'    => 0,
				'max'    => 100000,
				'step'   => 0.01,
				'suffix' => 'fixed' === $v['discount_type'] ? get_woocommerce_currency_symbol() : '%',
				'help'   => __( 'Altijd gerekend vanaf de normale prijs. Kortingen worden nooit bij elkaar opgeteld.', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::number( 'campaign[priority]', $v['priority'], __( 'Prioriteit', 'dsb-store-manager' ), array( 'min' => 0, 'max' => 100, 'help' => __( 'Bij overlap wint de hoogste prioriteit; bij gelijke prioriteit de campagne die het eerst begon. Kortingen worden nooit opgeteld.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::text( 'campaign[starts_at]', $v['starts_at'], __( 'Start', 'dsb-store-manager' ), array( 'type' => 'datetime-local', 'help' => __( 'Leeg laten als je de campagne direct na de preview wilt starten.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::text( 'campaign[ends_at]', $v['ends_at'], __( 'Einde', 'dsb-store-manager' ), array( 'type' => 'datetime-local', 'help' => __( 'Op dit moment komen de oude prijzen vanzelf terug. Leeg = loopt door tot je hem stopt.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Welke artikelen', 'dsb-store-manager' ), __( 'Kies wat in de sale gaat. Elke maat van een product telt mee, tenzij je specifieke maten kiest.', 'dsb-store-manager' ) );
		$scopes = array(
			'brands'     => __( 'Merken', 'dsb-store-manager' ),
			'categories' => __( 'Categorieën', 'dsb-store-manager' ),
			'products'   => __( 'Specifieke producten', 'dsb-store-manager' ),
			'variations' => __( 'Specifieke maten', 'dsb-store-manager' ),
			'all'        => __( 'Hele winkel', 'dsb-store-manager' ),
		);
		echo '<div class="dsb-field"><span class="dsb-field__label">' . esc_html__( 'Bereik', 'dsb-store-manager' ) . '</span><div class="dsb-radio-row">';
		foreach ( $scopes as $val => $label ) {
			printf( '<label><input type="radio" name="campaign[scope_type]" value="%1$s"%2$s data-dsb-scope> <span>%3$s</span></label>', esc_attr( $val ), checked( $v['scope_type'], $val, false ), esc_html( $label ) );
		}
		echo '</div></div>';

		echo '<div class="dsb-scope-panel" data-dsb-scope-panel="brands">';
		DSB_SM_UI::checklist( 'campaign[brands]', (array) $v['brands'], DSB_SM_UI::term_options( 'product_brand' ), __( 'Merken', 'dsb-store-manager' ) );
		echo '</div><div class="dsb-scope-panel" data-dsb-scope-panel="categories">';
		DSB_SM_UI::checklist( 'campaign[categories]', (array) $v['categories'], DSB_SM_UI::term_options( 'product_cat' ), __( 'Categorieën', 'dsb-store-manager' ), array( 'help' => __( 'Subcategorieën tellen mee.', 'dsb-store-manager' ) ) );
		echo '</div><div class="dsb-scope-panel" data-dsb-scope-panel="products"><div class="dsb-field dsb-field--wide"><span class="dsb-field__label">' . esc_html__( 'Producten', 'dsb-store-manager' ) . '</span>';
		self::product_select( 'campaign[products]', array_map( 'absint', (array) $v['products'] ), 'woocommerce_json_search_products', __( 'Zoek een product…', 'dsb-store-manager' ) );
		echo '</div></div><div class="dsb-scope-panel" data-dsb-scope-panel="variations"><div class="dsb-field dsb-field--wide"><span class="dsb-field__label">' . esc_html__( 'Maten', 'dsb-store-manager' ) . '</span>';
		self::product_select( 'campaign[variations]', array_map( 'absint', (array) $v['variations'] ), 'woocommerce_json_search_products_and_variations', __( 'Zoek een product en kies de maat…', 'dsb-store-manager' ) );
		DSB_SM_UI::help( __( 'Kies de regels met een maat erachter, bijvoorbeeld "… – 42".', 'dsb-store-manager' ) );
		echo '</div></div><div class="dsb-scope-panel" data-dsb-scope-panel="all">';
		echo '<div class="dsb-callout dsb-callout--warn">' . esc_html__( 'Alle gepubliceerde producten doen mee. Sluit hieronder uit wat niet in de sale mag.', 'dsb-store-manager' ) . '</div>';
		echo '</div>';

		DSB_SM_UI::grid_open( 2 );
		$genders = array( '' => __( 'Iedereen', 'dsb-store-manager' ) );
		foreach ( (array) ( DSB_SM_Settings::get( 'navigation' )['genders'] ?? array() ) as $g ) {
			if ( ! empty( $g['id'] ) ) {
				$genders[ (string) $g['id'] ] = (string) $g['label'];
			}
		}
		DSB_SM_UI::select( 'campaign[gender]', $v['gender'], $genders, __( 'Doelgroep', 'dsb-store-manager' ), array( 'help' => __( 'Volgt de Heren/Dames-indeling van de navigatie. Unisexproducten tellen voor allebei.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::toggle( 'campaign[in_stock_only]', (bool) $v['in_stock_only'], __( 'Alleen maten die op voorraad zijn', 'dsb-store-manager' ), __( 'Uitverkochte maten krijgen dan geen sale-prijs.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Uitsluiten', 'dsb-store-manager' ), __( 'Wat hier staat, doet nooit mee, ook niet als het binnen het bereik valt.', 'dsb-store-manager' ) );
		echo '<div class="dsb-field dsb-field--wide"><span class="dsb-field__label">' . esc_html__( 'Producten of maten', 'dsb-store-manager' ) . '</span>';
		self::product_select( 'campaign[exclude_products]', array_map( 'absint', (array) $v['exclude_products'] ), 'woocommerce_json_search_products_and_variations', __( 'Zoek een product…', 'dsb-store-manager' ) );
		echo '</div>';
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::checklist( 'campaign[exclude_brands]', (array) $v['exclude_brands'], DSB_SM_UI::term_options( 'product_brand' ), __( 'Merken', 'dsb-store-manager' ) );
		DSB_SM_UI::checklist( 'campaign[exclude_categories]', (array) $v['exclude_categories'], DSB_SM_UI::term_options( 'product_cat' ), __( 'Categorieën', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();

		echo '<div class="dsb-savebar" data-dsb-savebar><span class="dsb-savebar__state" data-dsb-dirty-label>' . esc_html__( 'Er verandert nog geen enkele prijs', 'dsb-store-manager' ) . '</span>';
		echo '<button type="submit" name="next" value="list" class="dsb-btn dsb-btn--ghost">' . esc_html__( 'Opslaan als concept', 'dsb-store-manager' ) . '</button>';
		echo '<button type="submit" name="next" value="preview" class="dsb-btn dsb-btn--primary">' . esc_html__( 'Opslaan en preview bekijken', 'dsb-store-manager' ) . '</button></div>';
		echo '</form>';

		?>
		<script>
		( function () {
			function sync() {
				var picked = document.querySelector( '[data-dsb-scope]:checked' );
				var value = picked ? picked.value : '';
				document.querySelectorAll( '[data-dsb-scope-panel]' ).forEach( function ( panel ) {
					panel.hidden = panel.getAttribute( 'data-dsb-scope-panel' ) !== value;
				} );
				var type = document.querySelector( '[data-dsb-discount-type]:checked' );
				var suffix = document.querySelector( '#dsb-campaign-discount-value' );
				if ( type && suffix && suffix.parentNode.querySelector( '.dsb-input-affix__suffix' ) ) {
					suffix.parentNode.querySelector( '.dsb-input-affix__suffix' ).textContent = type.value === 'fixed' ? <?php echo wp_json_encode( html_entity_decode( get_woocommerce_currency_symbol() ) ); ?> : '%';
				}
			}
			document.addEventListener( 'change', function ( e ) {
				if ( e.target.matches( '[data-dsb-scope], [data-dsb-discount-type]' ) ) { sync(); }
			} );
			sync();
		} )();
		</script>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Preview                                                              */
	/* ------------------------------------------------------------------ */

	private static function render_preview( int $id ): void {
		self::inline_css();
		$c = DSB_SM_Sales::get( $id );
		if ( ! $c ) {
			DSB_SM_Admin::header( __( 'Campagne niet gevonden', 'dsb-store-manager' ) );
			return;
		}
		$preview = DSB_SM_Sales::preview( $c );
		$s       = $preview['summary'];
		$labels  = self::status_labels();

		DSB_SM_Admin::header(
			/* translators: %s: campaign name */
			sprintf( __( 'Preview: %s', 'dsb-store-manager' ), $c->name ),
			sprintf(
				/* translators: 1: discount, 2: scope, 3: start, 4: end */
				__( '%1$s korting op %2$s · %3$s → %4$s. Er verandert pas iets als je hieronder start of inplant.', 'dsb-store-manager' ),
				self::discount_label( $c ),
				self::scope_label( $c ),
				$c->starts_at ? DSB_SM_Sales::human( $c->starts_at ) : __( 'direct', 'dsb-store-manager' ),
				$c->ends_at ? DSB_SM_Sales::human( $c->ends_at ) : __( 'geen einddatum', 'dsb-store-manager' )
			),
			array(
				array(
					'label' => __( 'Terug naar overzicht', 'dsb-store-manager' ),
					'url'   => DSB_SM_Admin::url( self::PAGE ),
				),
			)
		);

		$stat = static function ( string $label, int $value, string $note = '', string $tone = '' ) {
			printf(
				'<div class="dsb-stat%1$s"><p class="dsb-stat__label">%2$s</p><p class="dsb-stat__value">%3$s</p>%4$s</div>',
				$tone ? ' dsb-stat--' . esc_attr( $tone ) : '',
				esc_html( $label ),
				esc_html( number_format_i18n( $value ) ),
				'' !== $note ? '<p class="dsb-stat__note">' . esc_html( $note ) . '</p>' : ''
			);
		};
		echo '<div class="dsb-stats dsb-stats--fit">';
		$no_size = max( 0, (int) $s['items'] - (int) $s['variations'] );
		$sizes   = sprintf( /* translators: %d: sizes */ _n( '%d maat', '%d maten', $s['variations'], 'dsb-store-manager' ), $s['variations'] );
		if ( $no_size ) {
			/* translators: 1: "5 maten", 2: count of products without sizes */
			$sizes = sprintf( __( '%1$s · %2$d zonder maat', 'dsb-store-manager' ), $sizes, $no_size );
		}
		$stat( __( 'Producten', 'dsb-store-manager' ), $s['products'], $sizes );
		$stat( __( 'Prijzen die veranderen', 'dsb-store-manager' ), $s['change'] );
		$stat( __( 'Overgeslagen', 'dsb-store-manager' ), $s['skipped'] + $s['loses'], __( 'lagere eigen prijs, voorrang of geen prijs', 'dsb-store-manager' ) );
		$stat( __( 'Onder minimumprijs', 'dsb-store-manager' ), $s['below_floor'], __( 'blokkeert starten', 'dsb-store-manager' ), $s['below_floor'] ? 'bad' : '' );
		$stat( __( 'Marge niet te controleren', 'dsb-store-manager' ), $s['no_cost'], __( 'geen inkoopprijs bekend', 'dsb-store-manager' ), $s['no_cost'] ? 'warn' : '' );
		$stat( __( 'Overlap met campagnes', 'dsb-store-manager' ), $s['conflicts'], '', $s['conflicts'] ? 'warn' : '' );
		$stat( __( 'Pre-orders geblokkeerd', 'dsb-store-manager' ), $s['preorder'], __( 'zolang de sale loopt', 'dsb-store-manager' ), $s['preorder'] ? 'warn' : '' );
		echo '</div>';

		if ( $s['below_floor'] ) {
			echo '<div class="dsb-callout dsb-callout--bad"><strong>' . esc_html__( 'Let op: verlies mogelijk.', 'dsb-store-manager' ) . '</strong> ' . esc_html(
				sprintf(
					/* translators: %d: count */
					_n( '%d prijs komt onder de ingestelde minimumprijs of marge. Starten is geblokkeerd tot een beheerder dit bewust bevestigt.', '%d prijzen komen onder de ingestelde minimumprijs of marge. Starten is geblokkeerd tot een beheerder dit bewust bevestigt.', $s['below_floor'], 'dsb-store-manager' ),
					$s['below_floor']
				)
			) . '</div><div style="height:10px"></div>';
		}
		if ( $s['preorder'] ) {
			echo '<div class="dsb-callout dsb-callout--warn">' . esc_html(
				sprintf(
					/* translators: %d: count */
					_n( '%d maat heeft pre-orders aan. Zolang de korting geldt, kan die maat niet als pre-order besteld worden; na de sale werkt de pre-order weer zoals ingesteld.', '%d maten hebben pre-orders aan. Zolang de korting geldt, kunnen die maten niet als pre-order besteld worden; na de sale werken de pre-orders weer zoals ingesteld.', $s['preorder'], 'dsb-store-manager' ),
					$s['preorder']
				)
			) . '</div><div style="height:10px"></div>';
		}
		if ( $s['reference_warning'] ) {
			echo '<div class="dsb-callout">' . esc_html__( 'Doorgestreepte prijzen volgen de regel van de laagste prijs in de 30 dagen vóór de korting. Bij sommige artikelen is dat niet de normale prijs; zie de opmerkingen in de tabel.', 'dsb-store-manager' ) . '</div><div style="height:10px"></div>';
		}

		// Problems first, then the rest; at most 300 rows on screen.
		$rows = $preview['rows'];
		usort(
			$rows,
			static function ( $a, $b ) {
				$score = static fn( $r ) => ( $r['below_floor'] ? 8 : 0 ) + ( 'change' !== $r['action'] ? 4 : 0 ) + ( $r['conflicts'] ? 2 : 0 ) + ( $r['preorder'] || $r['notes'] ? 1 : 0 );
				return $score( $b ) <=> $score( $a ) ?: strcmp( $a['name'] . $a['size'], $b['name'] . $b['size'] );
			}
		);
		$shown = array_slice( $rows, 0, 300 );

		if ( ! $rows ) {
			DSB_SM_UI::empty_state( __( 'Geen artikelen gevonden', 'dsb-store-manager' ), __( 'Met dit bereik en deze uitsluitingen valt er niets in de sale. Pas de campagne aan.', 'dsb-store-manager' ), __( 'Bewerken', 'dsb-store-manager' ), DSB_SM_Admin::url( self::PAGE, array( 'view' => 'edit', 'id' => $c->id ) ) );
		} else {
			echo '<div class="dsb-table-wrap"><table class="dsb-table"><thead><tr>';
			foreach ( array( __( 'Product', 'dsb-store-manager' ), __( 'Maat', 'dsb-store-manager' ), __( 'Normale prijs', 'dsb-store-manager' ), __( 'Huidige prijs', 'dsb-store-manager' ), __( 'Nieuwe prijs', 'dsb-store-manager' ), __( 'Korting', 'dsb-store-manager' ), __( 'Laagste 30 dagen', 'dsb-store-manager' ), __( 'Opmerkingen', 'dsb-store-manager' ) ) as $i => $th ) {
				echo '<th' . ( $i >= 2 && $i <= 6 ? ' class="num"' : '' ) . '>' . esc_html( $th ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $shown as $row ) {
				echo '<tr>';
				echo '<td><a class="dsb-sale-product" href="' . esc_url( (string) get_edit_post_link( $row['product_id'] ) ) . '">' . esc_html( $row['name'] ) . '</a></td>';
				echo '<td>' . esc_html( '' !== $row['size'] ? $row['size'] : '—' ) . '</td>';
				echo '<td class="num">' . esc_html( self::money( $row['regular'] ) ) . '</td>';
				echo '<td class="num">' . esc_html( self::money( $row['current'] ) ) . '</td>';
				echo '<td class="num"><strong>' . esc_html( 'change' === $row['action'] ? self::money( $row['new'] ) : '—' ) . '</strong></td>';
				echo '<td class="num">' . esc_html( null !== $row['discount'] && 'change' === $row['action'] ? '-' . $row['discount'] . '%' : '—' ) . '</td>';
				echo '<td class="num">' . esc_html( self::money( $row['reference'] ) ) . '</td>';
				echo '<td><div class="dsb-notes">';
				if ( 'skip' === $row['action'] ) {
					echo DSB_SM_UI::badge( __( 'Overgeslagen', 'dsb-store-manager' ), 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				} elseif ( 'wait' === $row['action'] ) {
					echo DSB_SM_UI::badge( __( 'Andere campagne heeft voorrang', 'dsb-store-manager' ), 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				if ( $row['conflicts'] ) {
					/* translators: %s: campaign names */
					echo DSB_SM_UI::badge( sprintf( __( 'Ook in: %s', 'dsb-store-manager' ), implode( ', ', $row['conflicts'] ) ), 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				foreach ( $row['notes'] as $note ) {
					$tone = $row['below_floor'] && ( str_contains( $note, 'minimum' ) || str_contains( $note, 'marge' ) ) ? 'bad' : 'neutral';
					echo DSB_SM_UI::badge( $note, $tone ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				if ( $row['no_cost'] && 'change' === $row['action'] ) {
					echo DSB_SM_UI::badge( __( 'Marge niet te controleren', 'dsb-store-manager' ), 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				echo '</div></td></tr>';
			}
			echo '</tbody></table></div>';
			if ( count( $rows ) > count( $shown ) ) {
				/* translators: %d: number of rows */
				DSB_SM_UI::help( sprintf( __( 'En nog %d regels zonder bijzonderheden.', 'dsb-store-manager' ), count( $rows ) - count( $shown ) ) );
			}
		}

		// Confirm.
		if ( in_array( $c->status, array( 'draft', 'scheduled' ), true ) && $rows ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="dsb_sm_campaign"><input type="hidden" name="op" value="activate"><input type="hidden" name="id" value="' . esc_attr( (string) $c->id ) . '">';
			wp_nonce_field( 'dsb_sm_campaign_activate_' . $c->id );
			$can_confirm = current_user_can( 'manage_options' );
			$blocked     = $s['below_floor'] > 0 && ! $can_confirm;
			if ( $s['below_floor'] > 0 && 'draft' === $c->status ) {
				if ( $can_confirm ) {
					echo '<label class="dsb-confirm-floor"><input type="checkbox" name="confirm_floor" value="1"> <span><strong>' . esc_html__( 'Ik begrijp dat deze prijzen onder de minimumprijs liggen', 'dsb-store-manager' ) . '</strong><br>' . esc_html__( 'Alleen aanvinken als je deze artikelen bewust onder de grens wilt verkopen. Je naam komt in het wijzigingslog.', 'dsb-store-manager' ) . '</span></label>';
				} else {
					echo '<div class="dsb-callout dsb-callout--bad" style="margin-top:12px">' . esc_html__( 'Alleen een beheerder kan prijzen onder de minimumprijs bevestigen. Pas de korting aan of vraag een beheerder.', 'dsb-store-manager' ) . '</div>';
				}
			}
			echo '<div class="dsb-preview-actions">';
			if ( 'draft' === $c->status ) {
				$future = $c->starts_at && strtotime( $c->starts_at . ' UTC' ) > time();
				if ( $future ) {
					/* translators: %s: start time */
					printf( '<button type="submit" name="mode" value="schedule" class="dsb-btn dsb-btn--primary"%2$s>%1$s</button>', esc_html( sprintf( __( 'Inplannen voor %s', 'dsb-store-manager' ), DSB_SM_Sales::human( $c->starts_at ) ) ), disabled( $blocked, true, false ) );
				}
				printf( '<button type="submit" name="mode" value="start" class="dsb-btn %1$s"%3$s data-dsb-confirm="%4$s">%2$s</button>', $future ? 'dsb-btn--ghost' : 'dsb-btn--primary', esc_html__( 'Nu starten', 'dsb-store-manager' ), disabled( $blocked, true, false ), esc_attr( sprintf( /* translators: %d: count */ __( 'Nu %d prijzen aanpassen?', 'dsb-store-manager' ), $s['change'] ) ) );
			} else {
				printf( '<button type="submit" name="mode" value="start" class="dsb-btn dsb-btn--primary" data-dsb-confirm="%2$s">%1$s</button>', esc_html__( 'Nu starten in plaats van op de geplande tijd', 'dsb-store-manager' ), esc_attr( sprintf( /* translators: %d: count */ __( 'Nu %d prijzen aanpassen?', 'dsb-store-manager' ), $s['change'] ) ) );
			}
			echo '<a class="dsb-btn dsb-btn--quiet" href="' . esc_url( DSB_SM_Admin::url( self::PAGE, array( 'view' => 'edit', 'id' => $c->id ) ) ) . '">' . esc_html__( 'Campagne aanpassen', 'dsb-store-manager' ) . '</a>';
			echo '<span class="dsb-sale-sub">' . DSB_SM_UI::badge( $labels[ $c->status ][0], $labels[ $c->status ][1] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div></form>';
		}
	}

	/* ------------------------------------------------------------------ */
	/* Items                                                                */
	/* ------------------------------------------------------------------ */

	private static function render_items( int $id ): void {
		self::inline_css();
		$c = DSB_SM_Sales::get( $id );
		if ( ! $c ) {
			DSB_SM_Admin::header( __( 'Campagne niet gevonden', 'dsb-store-manager' ) );
			return;
		}
		$labels = self::item_labels();
		$counts = DSB_SM_Sales::item_counts( $id );
		$filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filter = isset( $labels[ $filter ] ) ? $filter : '';
		$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$total  = '' === $filter ? array_sum( $counts ) : (int) ( $counts[ $filter ] ?? 0 );

		DSB_SM_Admin::header(
			$c->name,
			sprintf(
				/* translators: 1: discount, 2: scope */
				__( '%1$s korting op %2$s. Per artikel zie je wat er met de prijs is gebeurd.', 'dsb-store-manager' ),
				self::discount_label( $c ),
				self::scope_label( $c )
			),
			array( array( 'label' => __( 'Terug naar overzicht', 'dsb-store-manager' ), 'url' => DSB_SM_Admin::url( self::PAGE ) ) )
		);

		echo '<div class="dsb-filters">';
		$links = array( '' => sprintf( '%s (%d)', __( 'Alle', 'dsb-store-manager' ), array_sum( $counts ) ) );
		foreach ( $counts as $status => $n ) {
			$links[ $status ] = sprintf( '%s (%d)', $labels[ $status ][0] ?? $status, $n );
		}
		foreach ( $links as $status => $label ) {
			printf(
				'<a class="dsb-btn dsb-btn--small %1$s" href="%2$s">%3$s</a>',
				$status === $filter ? 'dsb-btn--primary' : 'dsb-btn--ghost',
				esc_url( DSB_SM_Admin::url( self::PAGE, array_filter( array( 'view' => 'items', 'id' => $id, 'status' => $status ) ) ) ),
				esc_html( $label )
			);
		}
		echo '</div>';

		$rows = DSB_SM_Sales::items( $id, 50, ( $paged - 1 ) * 50, $filter );
		if ( ! $rows ) {
			DSB_SM_UI::empty_state( __( 'Nog geen artikelen', 'dsb-store-manager' ), __( 'Artikelen verschijnen hier zodra de campagne start.', 'dsb-store-manager' ) );
			return;
		}
		echo '<div class="dsb-table-wrap"><table class="dsb-table"><thead><tr>';
		foreach ( array( __( 'Product', 'dsb-store-manager' ), __( 'Maat', 'dsb-store-manager' ), __( 'Normale prijs', 'dsb-store-manager' ), __( 'Campagneprijs', 'dsb-store-manager' ), __( 'Status', 'dsb-store-manager' ), __( 'Opmerking', 'dsb-store-manager' ) ) as $i => $th ) {
			echo '<th' . ( 2 === $i || 3 === $i ? ' class="num"' : '' ) . '>' . esc_html( $th ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$item = wc_get_product( (int) $row->item_id );
			echo '<tr><td><a href="' . esc_url( (string) get_edit_post_link( (int) $row->product_id ) ) . '">' . esc_html( get_the_title( (int) $row->product_id ) ) . '</a></td>';
			echo '<td>' . esc_html( $item && $item->is_type( 'variation' ) ? DSB_SM_Preorders::size_of( $item ) : '—' ) . '</td>';
			echo '<td class="num">' . esc_html( null === $row->regular_price ? '—' : self::money( (float) $row->regular_price ) ) . '</td>';
			echo '<td class="num">' . esc_html( null === $row->applied_price ? '—' : self::money( (float) $row->applied_price ) ) . '</td>';
			echo '<td>' . DSB_SM_UI::badge( $labels[ $row->status ][0] ?? $row->status, $labels[ $row->status ][1] ?? 'neutral' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<td>' . esc_html( (string) $row->note ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
		self::pager( $total, $paged, array( 'view' => 'items', 'id' => $id, 'status' => $filter ) );
	}

	public static function pager( int $total, int $paged, array $args, string $page = self::PAGE ): void {
		$pages = (int) ceil( $total / 50 );
		if ( $pages <= 1 ) {
			return;
		}
		echo '<nav class="dsb-pager" aria-label="' . esc_attr__( 'Pagina’s', 'dsb-store-manager' ) . '">';
		if ( $paged > 1 ) {
			echo '<a class="dsb-btn dsb-btn--small dsb-btn--ghost" href="' . esc_url( DSB_SM_Admin::url( $page, array_filter( array_merge( $args, array( 'paged' => $paged - 1 ) ) ) ) ) . '">' . esc_html__( 'Vorige', 'dsb-store-manager' ) . '</a>';
		}
		/* translators: 1: page, 2: pages */
		echo '<span class="dsb-sale-sub">' . esc_html( sprintf( __( 'Pagina %1$d van %2$d', 'dsb-store-manager' ), $paged, $pages ) ) . '</span>';
		if ( $paged < $pages ) {
			echo '<a class="dsb-btn dsb-btn--small dsb-btn--ghost" href="' . esc_url( DSB_SM_Admin::url( $page, array_filter( array_merge( $args, array( 'paged' => $paged + 1 ) ) ) ) ) . '">' . esc_html__( 'Volgende', 'dsb-store-manager' ) . '</a>';
		}
		echo '</nav>';
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                             */
	/* ------------------------------------------------------------------ */

	private static function render_settings(): void {
		self::inline_css();
		DSB_SM_Admin::header(
			__( 'Prijsbescherming', 'dsb-store-manager' ),
			__( 'Voorkom dat een campagne per ongeluk onder je inkoopprijs verkoopt. De inkoopprijs en minimumprijs per product stel je in op het productscherm (tabblad DSB pre-order).', 'dsb-store-manager' ),
			array( array( 'label' => __( 'Terug naar overzicht', 'dsb-store-manager' ), 'url' => DSB_SM_Admin::url( self::PAGE ) ) )
		);
		$settings = DSB_SM_Sales::settings();
		echo '<form class="dsb-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-dsb-form>';
		echo '<input type="hidden" name="action" value="dsb_sm_sales_settings">';
		wp_nonce_field( 'dsb_sm_sales_settings' );
		DSB_SM_UI::card_open( __( 'Minimale marge', 'dsb-store-manager' ) );
		DSB_SM_UI::number(
			'min_margin',
			$settings['min_margin'],
			__( 'Minimale marge boven de inkoopprijs', 'dsb-store-manager' ),
			array(
				'min'    => 0,
				'max'    => 500,
				'step'   => 0.5,
				'suffix' => '%',
				'help'   => __( 'Een campagneprijs moet minstens inkoopprijs + dit percentage zijn. 0% betekent: nooit onder de inkoopprijs. Zonder inkoopprijs kan de marge niet gecontroleerd worden; de preview laat dat zien.', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::card_close();
		DSB_SM_Admin::form_close();
	}

	/* ------------------------------------------------------------------ */
	/* Handlers                                                             */
	/* ------------------------------------------------------------------ */

	public static function handle_settings(): void {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang om dit op te slaan.', 'dsb-store-manager' ), 403 );
		}
		check_admin_referer( 'dsb_sm_sales_settings' );
		$before = DSB_SM_Sales::settings();
		$margin = isset( $_POST['min_margin'] ) ? (float) wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['min_margin'] ) ) ) : 0.0;
		DSB_SM_Sales::update_settings( array( 'min_margin' => $margin ) );
		$after = DSB_SM_Sales::settings();
		if ( $before !== $after ) {
			DSB_SM_Log::add(
				'settings',
				/* translators: 1: old, 2: new */
				sprintf( __( 'Minimale marge aangepast: %1$s%% → %2$s%%', 'dsb-store-manager' ), $before['min_margin'], $after['min_margin'] ),
				array( 'before' => $before, 'after' => $after )
			);
		}
		DSB_SM_Admin::notice( __( 'Opgeslagen.', 'dsb-store-manager' ), 'success' );
		wp_safe_redirect( DSB_SM_Admin::url( self::PAGE, array( 'view' => 'settings' ) ) );
		exit;
	}

	public static function handle(): void {
		if ( ! current_user_can( DSB_SM_Admin::CAP ) ) {
			wp_die( esc_html__( 'Je hebt geen toegang tot de Sale Manager.', 'dsb-store-manager' ), 403 );
		}
		$op = isset( $_REQUEST['op'] ) ? sanitize_key( wp_unslash( $_REQUEST['op'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'dsb_sm_campaign_' . $op . '_' . $id );

		$back = DSB_SM_Admin::url( self::PAGE );
		switch ( $op ) {
			case 'save':
				$input  = isset( $_POST['campaign'] ) && is_array( $_POST['campaign'] ) ? wp_unslash( $_POST['campaign'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised in DSB_SM_Sales::save().
				$result = DSB_SM_Sales::save( $input, $id );
				if ( is_wp_error( $result ) ) {
					set_transient( 'dsb_sm_campaign_form_' . get_current_user_id(), array_merge( self::kept_input( $input ), array( '_id' => $id ) ), 5 * MINUTE_IN_SECONDS );
					DSB_SM_Admin::notice( $result->get_error_message(), 'error' );
					$back = DSB_SM_Admin::url( self::PAGE, array_filter( array( 'view' => 'edit', 'id' => $id ) ) );
					break;
				}
				$next = isset( $_POST['next'] ) && 'preview' === $_POST['next'] ? 'preview' : 'list';
				DSB_SM_Admin::notice( 'preview' === $next ? __( 'Opgeslagen. Controleer de preview; er is nog niets veranderd.', 'dsb-store-manager' ) : __( 'Opgeslagen als concept.', 'dsb-store-manager' ), 'success' );
				$back = 'preview' === $next ? DSB_SM_Admin::url( self::PAGE, array( 'view' => 'preview', 'id' => $result ) ) : DSB_SM_Admin::url( self::PAGE, array( 'tab' => 'draft' ) );
				break;

			case 'activate':
				$mode    = isset( $_POST['mode'] ) && 'schedule' === $_POST['mode'] ? 'schedule' : 'start';
				$confirm = ! empty( $_POST['confirm_floor'] );
				$result  = 'schedule' === $mode ? DSB_SM_Sales::schedule( $id, $confirm ) : DSB_SM_Sales::start( $id, $confirm, 'manual' );
				if ( is_wp_error( $result ) ) {
					DSB_SM_Admin::notice( $result->get_error_message(), 'error' );
					$back = DSB_SM_Admin::url( self::PAGE, array( 'view' => 'preview', 'id' => $id ) );
					break;
				}
				DSB_SM_Admin::notice( 'schedule' === $mode ? __( 'Ingepland. De prijzen veranderen op de starttijd.', 'dsb-store-manager' ) : __( 'Gestart. De prijzen worden aangepast; bij veel artikelen gebeurt dat in delen op de achtergrond.', 'dsb-store-manager' ), 'success' );
				$back = DSB_SM_Admin::url( self::PAGE, array( 'tab' => 'schedule' === $mode ? 'scheduled' : 'active' ) );
				break;

			case 'pause':
			case 'resume':
			case 'stop':
			case 'duplicate':
			case 'delete':
				$result = call_user_func( array( 'DSB_SM_Sales', $op ), $id );
				if ( is_wp_error( $result ) ) {
					DSB_SM_Admin::notice( $result->get_error_message(), 'error' );
					break;
				}
				$messages = array(
					'pause'     => __( 'Gepauzeerd. De oude prijzen staan er weer.', 'dsb-store-manager' ),
					'resume'    => __( 'Hervat. De kortingen worden opnieuw toegepast.', 'dsb-store-manager' ),
					'stop'      => __( 'Gestopt. De oude prijzen staan er weer.', 'dsb-store-manager' ),
					'duplicate' => __( 'Gedupliceerd als concept.', 'dsb-store-manager' ),
					'delete'    => __( 'Concept verwijderd.', 'dsb-store-manager' ),
				);
				DSB_SM_Admin::notice( $messages[ $op ], 'success' );
				if ( 'duplicate' === $op ) {
					$back = DSB_SM_Admin::url( self::PAGE, array( 'view' => 'edit', 'id' => (int) $result ) );
				}
				break;

			default:
				DSB_SM_Admin::notice( __( 'Onbekende actie.', 'dsb-store-manager' ), 'error' );
		}
		wp_safe_redirect( $back );
		exit;
	}

	/** What was typed, kept for one redirect so a validation error does not wipe the form. */
	private static function kept_input( array $input ): array {
		$out = array();
		foreach ( array( 'name', 'discount_type', 'discount_value', 'starts_at', 'ends_at', 'scope_type', 'gender', 'priority' ) as $key ) {
			$out[ $key ] = sanitize_text_field( (string) ( $input[ $key ] ?? '' ) );
		}
		foreach ( array( 'products', 'variations', 'exclude_products' ) as $key ) {
			$out[ $key ] = array_map( 'absint', (array) ( $input[ $key ] ?? array() ) );
		}
		foreach ( array( 'brands', 'categories', 'exclude_brands', 'exclude_categories' ) as $key ) {
			$out[ $key ] = array_map( 'sanitize_title', (array) ( $input[ $key ] ?? array() ) );
		}
		$out['in_stock_only'] = dsb_sm_bool( $input['in_stock_only'] ?? false );
		return $out;
	}
}

DSB_SM_Admin::register_page( 'dsb-sm-sales', array( 'DSB_SM_Sales_Admin', 'render' ) );
add_action( 'dsb_sm_loaded', array( 'DSB_SM_Sales_Admin', 'init' ) );
