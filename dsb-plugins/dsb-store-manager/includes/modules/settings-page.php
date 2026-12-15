<?php
/**
 * Winkelinstellingen: the commercial facts every page of the storefront uses
 * (cut-off time, delivery window, return days, contact details, policy links,
 * shared sentences), plus size sets, the storefront connection and the
 * uninstall choice. One source of truth, so no page can contradict another.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_Settings_Page {

	public const PAGE = 'dsb-sm-settings';

	public static function init(): void {
		DSB_SM_Admin::register_page( self::PAGE, array( self::class, 'render' ) );
		DSB_SM_Admin::register_saver( 'settings_commerce', array( self::class, 'save_commerce' ) );
		DSB_SM_Admin::register_saver( 'settings_contact', array( self::class, 'save_contact' ) );
		DSB_SM_Admin::register_saver( 'settings_pages', array( self::class, 'save_pages' ) );
		DSB_SM_Admin::register_saver( 'settings_copy', array( self::class, 'save_copy' ) );
		DSB_SM_Admin::register_saver( 'settings_product', array( self::class, 'save_product' ) );
		DSB_SM_Admin::register_saver( 'settings_sizes', array( self::class, 'save_sizes' ) );
		DSB_SM_Admin::register_saver( 'settings_data', array( self::class, 'save_data' ) );
	}

	public static function tabs(): array {
		return array(
			'verzending' => __( 'Verzending & levering', 'dsb-store-manager' ),
			'contact'    => __( 'Contact', 'dsb-store-manager' ),
			'paginas'    => __( 'Beleidspagina’s', 'dsb-store-manager' ),
			'teksten'    => __( 'Teksten', 'dsb-store-manager' ),
			'product'    => __( 'Productpagina', 'dsb-store-manager' ),
			'maatsets'   => __( 'Maatsets', 'dsb-store-manager' ),
			'koppeling'  => __( 'Koppeling', 'dsb-store-manager' ),
			'gegevens'   => __( 'Gegevens', 'dsb-store-manager' ),
		);
	}

	public static function render(): void {
		$tab = DSB_SM_Admin::current_tab( 'verzending' );
		if ( ! array_key_exists( $tab, self::tabs() ) ) {
			$tab = 'verzending';
		}
		DSB_SM_Admin::header(
			__( 'Winkelinstellingen', 'dsb-store-manager' ),
			__( 'De vaste afspraken van de winkel. De webshop gebruikt ze op elke pagina, dus een wijziging hier staat overal tegelijk goed.', 'dsb-store-manager' )
		);
		DSB_SM_Admin::tabs( self::PAGE, self::tabs(), $tab );

		$method = 'render_' . $tab;
		self::$method();
	}

	/* ------------------------------------------------------------------ */
	/* Small renderers                                                      */
	/* ------------------------------------------------------------------ */

	private static function weekday_names(): array {
		return array(
			1 => __( 'maandag', 'dsb-store-manager' ),
			2 => __( 'dinsdag', 'dsb-store-manager' ),
			3 => __( 'woensdag', 'dsb-store-manager' ),
			4 => __( 'donderdag', 'dsb-store-manager' ),
			5 => __( 'vrijdag', 'dsb-store-manager' ),
			6 => __( 'zaterdag', 'dsb-store-manager' ),
			7 => __( 'zondag', 'dsb-store-manager' ),
		);
	}

	private static function days_field( string $name, array $values, string $label, string $help ): void {
		$values = array_map( 'intval', $values );
		$names  = self::weekday_names();
		echo '<div class="dsb-field"><span class="dsb-field__label">' . esc_html( $label ) . '</span>';
		echo '<div class="dsb-days" role="group" aria-label="' . esc_attr( $label ) . '">';
		foreach ( dsb_sm_weekdays() as $n => $short ) {
			printf(
				'<label title="%4$s"><input type="checkbox" name="%1$s[]" value="%2$d" aria-label="%4$s"%3$s>%5$s</label>',
				esc_attr( $name ),
				(int) $n,
				checked( in_array( (int) $n, $values, true ), true, false ),
				esc_attr( $names[ $n ] ),
				esc_html( $short )
			);
		}
		echo '</div>';
		DSB_SM_UI::help( $help );
		echo '</div>';
	}

	/** A number input that also feeds the live promise preview. */
	private static function var_number( string $name, int $value, string $label, string $var, int $min, int $max, string $suffix, string $help = '' ): void {
		$id = DSB_SM_UI::id_for( $name );
		echo '<div class="dsb-field dsb-field--number"><label class="dsb-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		echo '<div class="dsb-input-affix">';
		printf(
			'<input class="dsb-input" type="number" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d" step="1"%6$s>',
			esc_attr( $id ),
			esc_attr( $name ),
			(int) $value,
			(int) $min,
			(int) $max,
			'' !== $var ? ' data-dsb-var="' . esc_attr( $var ) . '"' : ''
		);
		if ( '' !== $suffix ) {
			echo '<span class="dsb-input-affix__suffix">' . esc_html( $suffix ) . '</span>';
		}
		echo '</div>';
		if ( '' !== $help ) {
			DSB_SM_UI::help( $help );
		}
		echo '</div>';
	}

	/** A list of single text (or date) inputs with add/remove, e.g. payment methods. */
	private static function simple_list( string $name, array $values, string $label, string $type, string $add_label, string $help, string $tpl ): void {
		echo '<div class="dsb-field"><span class="dsb-field__label">' . esc_html( $label ) . '</span>';
		echo '<div data-dsb-sort><div class="dsb-inline-list" data-dsb-sort-list>';
		foreach ( $values as $value ) {
			self::simple_row( $name, (string) $value, $type, $label );
		}
		echo '</div>';
		printf( '<button type="button" class="dsb-btn dsb-btn--small dsb-btn--ghost" style="margin-top:8px" data-dsb-add="%1$s">%2$s</button>', esc_attr( $tpl ), esc_html( $add_label ) );
		echo '</div>';
		DSB_SM_UI::help( $help );
		echo '</div>';
		DSB_SM_UI::template_open( $tpl );
		self::simple_row( $name, '', $type, $label );
		DSB_SM_UI::template_close();
	}

	private static function simple_row( string $name, string $value, string $type, string $label ): void {
		printf(
			'<div class="dsb-inline-list__row" data-dsb-row><input class="dsb-input" type="%1$s" name="%2$s[]" value="%3$s" aria-label="%4$s" maxlength="40"><button type="button" class="dsb-icon-btn dsb-icon-btn--danger" data-dsb-remove aria-label="%5$s">✕</button></div>',
			esc_attr( $type ),
			esc_attr( $name ),
			esc_attr( $value ),
			esc_attr( $label ),
			esc_attr__( 'Verwijderen', 'dsb-store-manager' )
		);
	}

	/* ------------------------------------------------------------------ */
	/* Verzending & levering                                                */
	/* ------------------------------------------------------------------ */

	private static function render_verzending(): void {
		$c    = (array) DSB_SM_Settings::get( 'commerce' );
		$copy = (array) DSB_SM_Settings::get( 'copy' );

		DSB_SM_Admin::form_open( 'settings_commerce', self::PAGE, 'verzending' );

		printf(
			'<div class="dsb-promise"><span class="dsb-promise__label">%1$s</span><span data-dsb-promise data-tpl-a="%2$s" data-tpl-b="%3$s" data-return-days="%4$d">%5$s</span></div>',
			esc_html__( 'Op de webshop', 'dsb-store-manager' ),
			esc_attr( (string) ( $copy['ship_today_short'] ?? '' ) ),
			esc_attr( (string) ( $copy['delivery_window_short'] ?? '' ) ),
			(int) ( $c['return_days'] ?? 14 ),
			esc_html( dsb_sm_shipping_promise_preview() )
		);

		DSB_SM_UI::card_open( __( 'Verzenden', 'dsb-store-manager' ), __( 'Wat vóór de besteltijd op een verzenddag binnenkomt, gaat dezelfde dag de deur uit. Dit geldt alleen voor artikelen op voorraad.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		$id = DSB_SM_UI::id_for( 'dsb[cutoff]' );
		echo '<div class="dsb-field"><label class="dsb-field__label" for="' . esc_attr( $id ) . '">' . esc_html__( 'Besteltijd (uiterlijk)', 'dsb-store-manager' ) . '</label>';
		printf( '<input class="dsb-input" type="time" id="%1$s" name="dsb[cutoff]" value="%2$s" required data-dsb-var="cutoff" style="max-width:160px">', esc_attr( $id ), esc_attr( (string) ( $c['cutoff'] ?? '17:30' ) ) );
		DSB_SM_UI::help( __( 'Nederlandse tijd. Op de webshop: “Voor 17:30 besteld, vandaag verzonden”.', 'dsb-store-manager' ) );
		echo '</div>';
		DSB_SM_UI::text( 'dsb[carrier]', $c['carrier'] ?? '', __( 'Vervoerder', 'dsb-store-manager' ), array( 'maxlength' => 40, 'help' => __( 'Bijvoorbeeld PostNL.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:16px"></div>';
		self::days_field( 'dsb[shipping_days]', (array) ( $c['shipping_days'] ?? array() ), __( 'Verzenddagen', 'dsb-store-manager' ), __( 'Dagen waarop jullie pakketten versturen.', 'dsb-store-manager' ) );
		echo '<div style="height:16px"></div>';
		self::days_field( 'dsb[delivery_days]', (array) ( $c['delivery_days'] ?? array() ), __( 'Bezorgdagen', 'dsb-store-manager' ), __( 'Dagen waarop de vervoerder bezorgt.', 'dsb-store-manager' ) );
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Levertijd', 'dsb-store-manager' ), __( 'De webshop rekent hiermee de bezorgdatums uit, met weekenden en feestdagen erbij. Hij belooft nooit een vaste datum.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 3 );
		self::var_number( 'dsb[delivery_min_days]', (int) ( $c['delivery_min_days'] ?? 1 ), __( 'Snelste levertijd', 'dsb-store-manager' ), 'delivery_min', 1, 14, __( 'werkdag(en)', 'dsb-store-manager' ) );
		self::var_number( 'dsb[delivery_max_days]', (int) ( $c['delivery_max_days'] ?? 2 ), __( 'Langste levertijd', 'dsb-store-manager' ), 'delivery_max', 1, 21, __( 'werkdag(en)', 'dsb-store-manager' ) );
		DSB_SM_UI::toggle( 'dsb[dutch_holidays]', ! empty( $c['dutch_holidays'] ), __( 'Nederlandse feestdagen overslaan', 'dsb-store-manager' ), __( 'Nieuwjaar, Pasen, Koningsdag, Bevrijdingsdag (lustrum), Hemelvaart, Pinksteren en Kerst.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_close();
		echo '<div style="height:16px"></div>';
		self::simple_list( 'dsb[closed_dates]', (array) ( $c['closed_dates'] ?? array() ), __( 'Extra dagen dicht', 'dsb-store-manager' ), 'date', __( 'Datum toevoegen', 'dsb-store-manager' ), __( 'Bijvoorbeeld een vakantie of inventarisatie. Op die dagen wordt niet verzonden.', 'dsb-store-manager' ), 'dsb-tpl-closed' );
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Verzendkosten, bedenktijd en betalen', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::toggle( 'dsb[free_shipping]', ! empty( $c['free_shipping'] ), __( 'Gratis verzending', 'dsb-store-manager' ), __( 'Zet dit alleen aan als het bij het afrekenen ook echt gratis is.', 'dsb-store-manager' ) );
		DSB_SM_UI::text( 'dsb[free_shipping_note]', $c['free_shipping_note'] ?? '', __( 'Toelichting bij gratis verzending', 'dsb-store-manager' ), array( 'maxlength' => 160 ) );
		self::var_number( 'dsb[return_days]', (int) ( $c['return_days'] ?? 14 ), __( 'Bedenktijd', 'dsb-store-manager' ), 'return_days', 14, 100, __( 'dagen', 'dsb-store-manager' ), __( 'Minimaal 14 dagen: dat is de wettelijke bedenktijd bij online aankopen.', 'dsb-store-manager' ) );
		DSB_SM_UI::text( 'dsb[customers_served]', $c['customers_served'] ?? '', __( 'Aantal tevreden klanten', 'dsb-store-manager' ), array( 'maxlength' => 20, 'placeholder' => '6.500+', 'help' => __( 'Gebruik alleen een getal dat je kunt onderbouwen, bijvoorbeeld uit je orderhistorie. Leeg = nergens tonen.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::grid_close();
		echo '<p class="dsb-callout dsb-callout--warn" style="margin:16px 0">' . esc_html__( 'Ruilen mag je als service aanbieden, maar een consument mag bij een online aankoop binnen de bedenktijd ook afzien van de koop en zijn geld terugkrijgen. Laat je retourbeleid daarop nakijken; de webshop sluit terugbetaling nergens uit.', 'dsb-store-manager' ) . '</p>';
		self::simple_list( 'dsb[payment_methods]', (array) ( $c['payment_methods'] ?? array() ), __( 'Betaalmethoden', 'dsb-store-manager' ), 'text', __( 'Betaalmethode toevoegen', 'dsb-store-manager' ), __( 'Alleen methoden die bij het afrekenen echt aanstaan, bijvoorbeeld iDEAL en Wero.', 'dsb-store-manager' ), 'dsb-tpl-payment' );
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'Pre-orders', 'dsb-store-manager' ), __( 'Pre-orders zet je per product en per maat aan onder Pre-orders. Hier staat de standaard levertijd.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		self::var_number( 'dsb[preorder_default_min_days]', (int) ( $c['preorder_default_min_days'] ?? 0 ), __( 'Standaard levertijd pre-order: vanaf', 'dsb-store-manager' ), '', 0, 120, __( 'werkdagen', 'dsb-store-manager' ) );
		self::var_number( 'dsb[preorder_default_max_days]', (int) ( $c['preorder_default_max_days'] ?? 0 ), __( 'tot en met', 'dsb-store-manager' ), '', 0, 120, __( 'werkdagen', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::help( __( '0 = niet ingesteld. Zonder levertijd (hier of bij het product) wordt een maat nooit als pre-order aangeboden. Vul alleen een levertijd in die je leverancier waarmaakt.', 'dsb-store-manager' ) );
		echo '<div style="height:16px"></div>';
		echo '<div class="dsb-field"><span class="dsb-field__label">' . esc_html__( 'Bestelling met voorraad én pre-order', 'dsb-store-manager' ) . '</span><div class="dsb-radio-cards">';
		$mixed = (string) ( $c['preorder_mixed_cart'] ?? '' );
		foreach ( array(
			''         => array( __( 'Nog niet gekozen', 'dsb-store-manager' ), __( 'De klant leest alleen dat pre-orderartikelen een eigen levertijd hebben.', 'dsb-store-manager' ) ),
			'together' => array( __( 'Alles samen versturen', 'dsb-store-manager' ), __( 'We wachten tot de pre-order binnen is en versturen alles in één pakket.', 'dsb-store-manager' ) ),
			'separate' => array( __( 'Apart versturen', 'dsb-store-manager' ), __( 'Voorraad gaat direct weg, de pre-order volgt in een tweede pakket.', 'dsb-store-manager' ) ),
		) as $value => $text ) {
			printf(
				'<label><input type="radio" name="dsb[preorder_mixed_cart]" value="%1$s"%2$s><span><strong>%3$s</strong><span>%4$s</span></span></label>',
				esc_attr( $value ),
				checked( $mixed, $value, false ),
				esc_html( $text[0] ),
				esc_html( $text[1] )
			);
		}
		echo '</div>';
		DSB_SM_UI::help( __( 'Dit wordt een belofte in de winkelwagen. Kies wat jullie echt doen.', 'dsb-store-manager' ) );
		echo '</div>';
		DSB_SM_UI::card_close();

		DSB_SM_Admin::form_close();
	}

	private static function clean_days( $raw ): array {
		$days = array();
		foreach ( (array) $raw as $day ) {
			$day = (int) $day;
			if ( $day >= 1 && $day <= 7 && ! in_array( $day, $days, true ) ) {
				$days[] = $day;
			}
		}
		sort( $days );
		return $days;
	}

	public static function save_commerce( array $input ) {
		$c = (array) DSB_SM_Settings::get( 'commerce' );

		$cutoff = trim( (string) ( $input['cutoff'] ?? '' ) );
		if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $cutoff ) ) {
			return new WP_Error( 'dsb_cutoff', __( 'Vul de besteltijd in als uu:mm, bijvoorbeeld 17:30. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}
		$ship = self::clean_days( $input['shipping_days'] ?? array() );
		$bez  = self::clean_days( $input['delivery_days'] ?? array() );
		if ( ! $ship || ! $bez ) {
			return new WP_Error( 'dsb_days', __( 'Kies minstens één verzenddag en één bezorgdag. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}
		$min = dsb_sm_int( $input['delivery_min_days'] ?? 1, 1, 14, 1 );
		$max = dsb_sm_int( $input['delivery_max_days'] ?? 2, 1, 21, 2 );
		if ( $min > $max ) {
			return new WP_Error( 'dsb_window', __( 'De snelste levertijd kan niet langer zijn dan de langste. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}

		$dates = array();
		foreach ( (array) ( $input['closed_dates'] ?? array() ) as $date ) {
			$date = trim( (string) $date );
			$dt   = DateTime::createFromFormat( '!Y-m-d', $date );
			if ( '' !== $date && $dt && $dt->format( 'Y-m-d' ) === $date && ! in_array( $date, $dates, true ) ) {
				$dates[] = $date;
			}
		}
		sort( $dates );

		$return_days = (int) ( $input['return_days'] ?? 14 );
		if ( $return_days < 14 ) {
			DSB_SM_Admin::notice( __( 'De bedenktijd is minimaal 14 dagen (wettelijk). Hij staat nu op 14.', 'dsb-store-manager' ), 'warning' );
		}

		$methods = array();
		foreach ( (array) ( $input['payment_methods'] ?? array() ) as $method ) {
			$method = dsb_sm_text( $method, 30 );
			if ( '' !== $method && ! in_array( $method, $methods, true ) ) {
				$methods[] = $method;
			}
		}
		if ( ! $methods ) {
			DSB_SM_Admin::notice( __( 'Er staan geen betaalmethoden in. Teksten die betaalmethoden noemen, blijven dan leeg.', 'dsb-store-manager' ), 'warning' );
		}

		$customers = dsb_sm_text( $input['customers_served'] ?? '', 20 );
		if ( '' !== $customers && ! preg_match( '/^[0-9][0-9.\s]*\+?$/u', $customers ) ) {
			return new WP_Error( 'dsb_customers', __( 'Vul bij tevreden klanten alleen een getal in, bijvoorbeeld 6.500+.', 'dsb-store-manager' ) );
		}

		$pre_min = dsb_sm_int( $input['preorder_default_min_days'] ?? 0, 0, 120, 0 );
		$pre_max = dsb_sm_int( $input['preorder_default_max_days'] ?? 0, 0, 120, 0 );
		if ( $pre_min > 0 && $pre_max > 0 && $pre_min > $pre_max ) {
			return new WP_Error( 'dsb_preorder', __( 'De pre-orderlevertijd “vanaf” is langer dan “tot en met”. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}
		$mixed = (string) ( $input['preorder_mixed_cart'] ?? '' );

		$c['timezone']                  = 'Europe/Amsterdam';
		$c['cutoff']                    = $cutoff;
		$c['shipping_days']             = $ship;
		$c['delivery_days']             = $bez;
		$c['delivery_min_days']         = $min;
		$c['delivery_max_days']         = $max;
		$c['dutch_holidays']            = dsb_sm_bool( $input['dutch_holidays'] ?? false );
		$c['closed_dates']              = array_slice( $dates, 0, 60 );
		$c['free_shipping']             = dsb_sm_bool( $input['free_shipping'] ?? false );
		$c['free_shipping_note']        = dsb_sm_text( $input['free_shipping_note'] ?? '', 160 );
		$c['return_days']               = max( 14, min( 100, $return_days ) );
		$c['carrier']                   = dsb_sm_text( $input['carrier'] ?? '', 40 );
		$c['payment_methods']           = array_slice( $methods, 0, 12 );
		$c['customers_served']          = $customers;
		$c['preorder_default_min_days'] = $pre_min;
		$c['preorder_default_max_days'] = $pre_max;
		$c['preorder_mixed_cart']       = in_array( $mixed, array( '', 'together', 'separate' ), true ) ? $mixed : '';

		return array( 'commerce' => $c );
	}

	/* ------------------------------------------------------------------ */
	/* Contact                                                              */
	/* ------------------------------------------------------------------ */

	private static function render_contact(): void {
		$c = (array) DSB_SM_Settings::get( 'contact' );

		DSB_SM_Admin::form_open( 'settings_contact', self::PAGE, 'contact' );
		DSB_SM_UI::card_open( __( 'WhatsApp', 'dsb-store-manager' ), __( 'De groene chatknop, de klantenservicelinks en de productvragen openen WhatsApp met dit nummer.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[whatsapp]', $c['whatsapp'] ?? '', __( 'WhatsApp-nummer', 'dsb-store-manager' ), array( 'maxlength' => 20, 'placeholder' => '31612345678', 'help' => __( 'Met landcode en zonder 0, plus of spaties. Bijvoorbeeld 31612345678.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::text( 'dsb[whatsapp_display]', $c['whatsapp_display'] ?? '', __( 'Nummer zoals het op de site staat', 'dsb-store-manager' ), array( 'maxlength' => 30, 'placeholder' => '+31 6 1234 5678' ) );
		DSB_SM_UI::textarea( 'dsb[whatsapp_message]', $c['whatsapp_message'] ?? '', __( 'Voorgevuld bericht', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 300, 'wide' => true, 'help' => __( 'De klant ziet dit al getypt staan als WhatsApp opent en kan het aanpassen.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::grid_close();
		if ( ! empty( $c['whatsapp'] ) ) {
			$wa = 'https://wa.me/' . rawurlencode( (string) $c['whatsapp'] ) . '?text=' . rawurlencode( (string) ( $c['whatsapp_message'] ?? '' ) );
			echo '<p style="margin:12px 0 0"><a class="dsb-btn dsb-btn--small" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'WhatsApp-link testen', 'dsb-store-manager' ) . '</a></p>';
		}
		DSB_SM_UI::card_close();

		DSB_SM_UI::card_open( __( 'E-mail en service', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[email]', $c['email'] ?? '', __( 'E-mailadres klantenservice', 'dsb-store-manager' ), array( 'type' => 'email', 'maxlength' => 120 ) );
		DSB_SM_UI::text( 'dsb[service_note]', $c['service_note'] ?? '', __( 'Korte zin over de service', 'dsb-store-manager' ), array( 'maxlength' => 160, 'help' => __( 'Beloof geen reactietijd die je niet altijd haalt.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();
		DSB_SM_Admin::form_close();
	}

	public static function save_contact( array $input ) {
		$c  = (array) DSB_SM_Settings::get( 'contact' );
		$wa = (string) preg_replace( '/\D+/', '', (string) ( $input['whatsapp'] ?? '' ) );
		if ( str_starts_with( $wa, '00' ) ) {
			$wa = substr( $wa, 2 );
		}
		if ( '' !== $wa && ( str_starts_with( $wa, '0' ) || strlen( $wa ) < 8 || strlen( $wa ) > 15 ) ) {
			return new WP_Error( 'dsb_whatsapp', __( 'Vul het WhatsApp-nummer in met landcode en zonder 0 vooraan, bijvoorbeeld 31612345678. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}
		$email = sanitize_email( (string) ( $input['email'] ?? '' ) );
		if ( '' !== trim( (string) ( $input['email'] ?? '' ) ) && ! is_email( $email ) ) {
			return new WP_Error( 'dsb_email', __( 'Het e-mailadres klopt niet. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}
		if ( '' === $wa && '' === $email ) {
			return new WP_Error( 'dsb_contact', __( 'Vul minstens een WhatsApp-nummer of een e-mailadres in, zodat klanten jullie kunnen bereiken.', 'dsb-store-manager' ) );
		}
		$c['whatsapp']         = $wa;
		$c['whatsapp_display'] = dsb_sm_text( $input['whatsapp_display'] ?? '', 30 );
		$c['whatsapp_message'] = dsb_sm_textarea( $input['whatsapp_message'] ?? '', 300 );
		$c['email']            = $email;
		$c['service_note']     = dsb_sm_text( $input['service_note'] ?? '', 160 );
		return array( 'contact' => $c );
	}

	/* ------------------------------------------------------------------ */
	/* Beleidspagina's                                                      */
	/* ------------------------------------------------------------------ */

	private static function page_labels(): array {
		return array(
			'shipping' => __( 'Verzendbeleid', 'dsb-store-manager' ),
			'returns'  => __( 'Retourbeleid', 'dsb-store-manager' ),
			'terms'    => __( 'Algemene voorwaarden', 'dsb-store-manager' ),
			'privacy'  => __( 'Privacybeleid', 'dsb-store-manager' ),
			'contact'  => __( 'Contact', 'dsb-store-manager' ),
			'about'    => __( 'Over ons', 'dsb-store-manager' ),
			'account'  => __( 'Mijn account', 'dsb-store-manager' ),
			'checkout' => __( 'Afrekenen', 'dsb-store-manager' ),
		);
	}

	private static function render_paginas(): void {
		$p = (array) DSB_SM_Settings::get( 'pages' );
		DSB_SM_Admin::form_open( 'settings_pages', self::PAGE, 'paginas' );
		DSB_SM_UI::card_open( __( 'Beleidspagina’s', 'dsb-store-manager' ), __( 'De footer, de FAQ en de productpagina linken hiernaartoe. Gebruik het volledige adres (https://…) of een pad dat met / begint.', 'dsb-store-manager' ) );
		echo '<p class="dsb-callout dsb-callout--warn" style="margin-bottom:16px">' . esc_html__( 'Controleer dat de tekst op het verzend- en retourbeleid overeenkomt met wat je onder Verzending & levering hebt ingesteld (verzendkosten, levertijd, bedenktijd). Als ze elkaar tegenspreken, geldt voor de klant vaak de gunstigste uitleg.', 'dsb-store-manager' ) . '</p>';
		DSB_SM_UI::grid_open( 2 );
		foreach ( self::page_labels() as $key => $label ) {
			DSB_SM_UI::text( 'dsb[' . $key . ']', $p[ $key ] ?? '', $label, array( 'type' => 'text', 'maxlength' => 300, 'placeholder' => 'https://' ) );
		}
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();
		DSB_SM_Admin::form_close();
	}

	public static function save_pages( array $input ) {
		$p   = (array) DSB_SM_Settings::get( 'pages' );
		$bad = array();
		foreach ( self::page_labels() as $key => $label ) {
			$raw = trim( (string) ( $input[ $key ] ?? '' ) );
			$url = dsb_sm_safe_url( $raw );
			if ( '' !== $raw && '' === $url ) {
				$bad[] = $label;
				continue;
			}
			$p[ $key ] = $url;
		}
		if ( $bad ) {
			/* translators: %s: list of pages */
			return new WP_Error( 'dsb_pages', sprintf( __( 'Deze links zijn niet geldig of niet veilig: %s. Er is niets opgeslagen.', 'dsb-store-manager' ), implode( ', ', $bad ) ) );
		}
		return array( 'pages' => $p );
	}

	/* ------------------------------------------------------------------ */
	/* Teksten                                                              */
	/* ------------------------------------------------------------------ */

	private static function copy_groups(): array {
		return array(
			__( 'Verzending', 'dsb-store-manager' )         => array(
				'ship_today'            => __( 'Vandaag verzonden (zin)', 'dsb-store-manager' ),
				'ship_today_short'      => __( 'Vandaag verzonden (kort, zonder punt)', 'dsb-store-manager' ),
				'delivery_window'       => __( 'Levertijd (zin)', 'dsb-store-manager' ),
				'delivery_window_short' => __( 'Levertijd (kort, zonder punt)', 'dsb-store-manager' ),
				'ship_conditions'       => __( 'Voorwaarden van de leverbelofte', 'dsb-store-manager' ),
				'free_shipping'         => __( 'Gratis verzending', 'dsb-store-manager' ),
				'track_trace'           => __( 'Track & trace', 'dsb-store-manager' ),
			),
			__( 'Retour en betalen', 'dsb-store-manager' )  => array(
				'returns'        => __( 'Bedenktijd', 'dsb-store-manager' ),
				'returns_note'   => __( 'Toelichting ruilen en retourneren', 'dsb-store-manager' ),
				'secure_payment' => __( 'Veilig betalen', 'dsb-store-manager' ),
			),
			__( 'Voorraad en knoppen', 'dsb-store-manager' ) => array(
				'stock_in'           => __( 'Op voorraad', 'dsb-store-manager' ),
				'stock_preorder'     => __( 'Beschikbaar als pre-order', 'dsb-store-manager' ),
				'stock_soldout'      => __( 'Uitverkocht', 'dsb-store-manager' ),
				'button_add'         => __( 'Knop: in winkelwagen', 'dsb-store-manager' ),
				'button_preorder'    => __( 'Knop: pre-order', 'dsb-store-manager' ),
				'button_unavailable' => __( 'Knop: niet beschikbaar', 'dsb-store-manager' ),
			),
			__( 'Pre-orders', 'dsb-store-manager' )         => array(
				'preorder_note'       => __( 'Uitleg bij een pre-ordermaat', 'dsb-store-manager' ),
				'preorder_cart'       => __( 'Regel in de winkelwagen', 'dsb-store-manager' ),
				'mixed_cart_together' => __( 'Gemengde bestelling: samen versturen', 'dsb-store-manager' ),
				'mixed_cart_separate' => __( 'Gemengde bestelling: apart versturen', 'dsb-store-manager' ),
				'mixed_cart_unset'    => __( 'Gemengde bestelling: nog niet gekozen', 'dsb-store-manager' ),
			),
		);
	}

	private static function render_teksten(): void {
		$copy = (array) DSB_SM_Settings::get( 'copy' );
		$def  = (array) DSB_SM_Settings::default( 'copy' );
		$seen = array();
		$c    = (array) DSB_SM_Settings::get( 'commerce' );
		$lead = dsb_sm_format_lead_time( (int) ( $c['preorder_default_min_days'] ?? 0 ), (int) ( $c['preorder_default_max_days'] ?? 0 ) );
		$lead = '' !== $lead ? $lead : __( '[levertijd]', 'dsb-store-manager' );

		DSB_SM_Admin::form_open( 'settings_copy', self::PAGE, 'teksten' );
		echo '<p class="dsb-callout" style="margin-bottom:16px">' . esc_html( DSB_SM_UI::template_hint() ) . ' ' . esc_html__( 'Bij pre-orders vult {lead_time} de levertijd in. Een leeg veld krijgt weer de standaardtekst.', 'dsb-store-manager' ) . '</p>';
		foreach ( self::copy_groups() as $group => $keys ) {
			DSB_SM_UI::card_open( $group );
			DSB_SM_UI::grid_open( 2 );
			foreach ( $keys as $key => $label ) {
				if ( ! array_key_exists( $key, $def ) ) {
					continue;
				}
				$seen[] = $key;
				$value  = (string) ( $copy[ $key ] ?? '' );
				$now    = dsb_sm_fill( $value, array( 'lead_time' => $lead ) );
				/* translators: %s: the sentence as the storefront shows it */
				$help = $now !== $value ? sprintf( __( 'Op de site: %s', 'dsb-store-manager' ), $now ) : '';
				if ( mb_strlen( (string) $def[ $key ] ) > 60 ) {
					DSB_SM_UI::textarea( 'dsb[' . $key . ']', $value, $label, array( 'rows' => 2, 'maxlength' => 240, 'help' => $help ) );
				} else {
					DSB_SM_UI::text( 'dsb[' . $key . ']', $value, $label, array( 'maxlength' => 120, 'help' => $help ) );
				}
			}
			DSB_SM_UI::grid_close();
			DSB_SM_UI::card_close();
		}
		// Any key the defaults gained later still gets a field.
		$rest = array_diff( array_keys( $def ), $seen );
		if ( $rest ) {
			DSB_SM_UI::card_open( __( 'Overige teksten', 'dsb-store-manager' ) );
			DSB_SM_UI::grid_open( 2 );
			foreach ( $rest as $key ) {
				DSB_SM_UI::textarea( 'dsb[' . $key . ']', (string) ( $copy[ $key ] ?? '' ), $key, array( 'rows' => 2, 'maxlength' => 240 ) );
			}
			DSB_SM_UI::grid_close();
			DSB_SM_UI::card_close();
		}
		DSB_SM_Admin::form_close();
	}

	public static function save_copy( array $input ) {
		$def      = (array) DSB_SM_Settings::default( 'copy' );
		$copy     = array();
		$restored = 0;
		foreach ( $def as $key => $fallback ) {
			$value = dsb_sm_textarea( $input[ $key ] ?? '', 240 );
			$value = trim( (string) preg_replace( '/\s+/', ' ', $value ) );
			if ( '' === $value ) {
				$value = (string) $fallback;
				++$restored;
			}
			$copy[ $key ] = $value;
		}
		foreach ( array( 'preorder_note', 'preorder_cart' ) as $key ) {
			if ( isset( $copy[ $key ] ) && ! str_contains( $copy[ $key ], '{lead_time}' ) ) {
				DSB_SM_Admin::notice( __( 'Let op: een pre-ordertekst noemt {lead_time} niet. Klanten zien dan de levertijd niet.', 'dsb-store-manager' ), 'warning' );
				break;
			}
		}
		if ( $restored ) {
			DSB_SM_Admin::notice( __( 'Lege teksten hebben de standaardtekst teruggekregen.', 'dsb-store-manager' ), 'info' );
		}
		return array( 'copy' => $copy );
	}

	/* ------------------------------------------------------------------ */
	/* Productpagina                                                        */
	/* ------------------------------------------------------------------ */

	private static function benefit_row( string $prefix, int $order, array $row ): void {
		DSB_SM_UI::sortable_item_open( $prefix, $order, dsb_sm_fill( (string) ( $row['title'] ?? '' ), array( 'lead_time' => '…' ) ), array( 'removable' => true ) );
		DSB_SM_UI::grid_open( 3 );
		dsb_sm_title_field( $prefix . '[title]', (string) ( $row['title'] ?? '' ), __( 'Titel', 'dsb-store-manager' ), '', 60 );
		DSB_SM_UI::text( $prefix . '[text]', (string) ( $row['text'] ?? '' ), __( 'Toelichting', 'dsb-store-manager' ), array( 'maxlength' => 140 ) );
		DSB_SM_UI::select( $prefix . '[icon]', dsb_sm_icon( $row['icon'] ?? '' ), dsb_sm_icon_options(), __( 'Icoon', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::sortable_item_close();
	}

	private static function benefit_list( string $key, array $rows ): void {
		DSB_SM_UI::sortable_open();
		foreach ( array_values( $rows ) as $i => $row ) {
			self::benefit_row( 'dsb[' . $key . '][' . $i . ']', $i, (array) $row );
		}
		DSB_SM_UI::sortable_close(
			array(
				'template'  => 'dsb-tpl-' . $key,
				'add_label' => __( 'Voordeel toevoegen', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::template_open( 'dsb-tpl-' . $key );
		self::benefit_row(
			'dsb[' . $key . '][__i__]',
			999,
			array(
				'icon'  => 'star',
				'title' => '',
				'text'  => '',
			)
		);
		DSB_SM_UI::template_close();
	}

	private static function render_product(): void {
		$p = (array) DSB_SM_Settings::get( 'product' );
		DSB_SM_Admin::form_open( 'settings_product', self::PAGE, 'product' );
		DSB_SM_UI::card_open( __( 'Jouw voordelen bij DSB', 'dsb-store-manager' ), __( 'Het blok onder de knop “In winkelwagen”. De webshop wisselt automatisch naar de pre-orderlijst als de klant een pre-ordermaat kiest.', 'dsb-store-manager' ) );
		DSB_SM_UI::text( 'dsb[benefits_title]', $p['benefits_title'] ?? '', __( 'Titel van het blok', 'dsb-store-manager' ), array( 'maxlength' => 60 ) );
		echo '<p class="dsb-help" style="margin:12px 0">' . esc_html( DSB_SM_UI::template_hint() ) . '</p>';
		echo '<h3 class="dsb-media-group__title" style="margin-top:8px">' . esc_html__( 'Artikel op voorraad', 'dsb-store-manager' ) . '</h3>';
		self::benefit_list( 'benefits_stock', (array) ( $p['benefits_stock'] ?? array() ) );
		echo '<h3 class="dsb-media-group__title" style="margin-top:24px">' . esc_html__( 'Pre-ordermaat gekozen', 'dsb-store-manager' ) . '</h3>';
		DSB_SM_UI::help( __( 'Noem hier nooit “vandaag verzonden”: een pre-order heeft een eigen levertijd ({lead_time}).', 'dsb-store-manager' ) );
		self::benefit_list( 'benefits_preorder', (array) ( $p['benefits_preorder'] ?? array() ) );
		DSB_SM_UI::card_close();
		DSB_SM_Admin::form_close();
	}

	private static function clean_benefits( $raw ): array {
		$out = array();
		foreach ( dsb_sm_sorted_items( $raw ) as $row ) {
			$title = dsb_sm_text( $row['title'] ?? '', 60 );
			if ( '' === $title ) {
				continue;
			}
			$out[] = array(
				'icon'  => dsb_sm_icon( $row['icon'] ?? '' ),
				'title' => $title,
				'text'  => dsb_sm_text( $row['text'] ?? '', 140 ),
			);
			if ( count( $out ) >= 6 ) {
				break;
			}
		}
		return $out;
	}

	public static function save_product( array $input ) {
		$p        = (array) DSB_SM_Settings::get( 'product' );
		$def      = (array) DSB_SM_Settings::default( 'product' );
		$stock    = self::clean_benefits( $input['benefits_stock'] ?? array() );
		$preorder = self::clean_benefits( $input['benefits_preorder'] ?? array() );
		if ( ! $stock || ! $preorder ) {
			return new WP_Error( 'dsb_benefits', __( 'Beide lijsten hebben minstens één voordeel met een titel nodig. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}
		foreach ( $preorder as $row ) {
			if ( preg_match( '/vandaag verzonden|\{cutoff\}/iu', $row['title'] . ' ' . $row['text'] ) ) {
				DSB_SM_Admin::notice( __( 'Een pre-ordervoordeel belooft verzending vandaag. Dat klopt niet voor pre-orders; pas het aan.', 'dsb-store-manager' ), 'warning' );
				break;
			}
		}
		$title                  = dsb_sm_text( $input['benefits_title'] ?? '', 60 );
		$p['benefits_title']    = '' !== $title ? $title : (string) $def['benefits_title'];
		$p['benefits_stock']    = $stock;
		$p['benefits_preorder'] = $preorder;
		return array( 'product' => $p );
	}

	/* ------------------------------------------------------------------ */
	/* Maatsets                                                             */
	/* ------------------------------------------------------------------ */

	private static function kinds(): array {
		return array(
			'shoe'     => __( 'Schoenmaten', 'dsb-store-manager' ),
			'clothing' => __( 'Kledingmaten', 'dsb-store-manager' ),
			'onesize'  => __( 'Eén maat', 'dsb-store-manager' ),
		);
	}

	private static function size_row( string $prefix, int $order, array $set ): void {
		$sizes = implode( ', ', array_map( 'strval', (array) ( $set['sizes'] ?? array() ) ) );
		DSB_SM_UI::sortable_item_open(
			$prefix,
			$order,
			(string) ( $set['label'] ?? '' ),
			array(
				'meta'      => '' !== $sizes ? '<span class="dsb-help" style="margin:0">' . esc_html( $sizes ) . '</span>' : '',
				'removable' => true,
			)
		);
		printf( '<input type="hidden" name="%1$s[id]" value="%2$s">', esc_attr( $prefix ), esc_attr( (string) ( $set['id'] ?? '' ) ) );
		DSB_SM_UI::grid_open( 2 );
		dsb_sm_title_field( $prefix . '[label]', (string) ( $set['label'] ?? '' ), __( 'Naam', 'dsb-store-manager' ), '', 40 );
		DSB_SM_UI::select( $prefix . '[kind]', (string) ( $set['kind'] ?? 'shoe' ), self::kinds(), __( 'Soort', 'dsb-store-manager' ) );
		DSB_SM_UI::textarea( $prefix . '[sizes]', $sizes, __( 'Maten, in volgorde', 'dsb-store-manager' ), array( 'rows' => 2, 'maxlength' => 400, 'wide' => true, 'help' => __( 'Gescheiden door komma’s, bijvoorbeeld: 39, 40, 41, 42.', 'dsb-store-manager' ) ) );
		DSB_SM_UI::grid_close();
		DSB_SM_UI::sortable_item_close();
	}

	private static function render_maatsets(): void {
		$sets = (array) DSB_SM_Settings::get( 'size_sets' );
		DSB_SM_Admin::form_open( 'settings_sizes', self::PAGE, 'maatsets' );
		DSB_SM_UI::card_open( __( 'Maatsets', 'dsb-store-manager' ), __( 'Een maatset bepaalt welke maten het maatfilter toont en in welke volgorde, bijvoorbeeld 39 t/m 46 voor herenschoenen.', 'dsb-store-manager' ) );
		echo '<p class="dsb-callout" style="margin-bottom:16px">' . esc_html__( 'Een maatset maakt nooit varianten of voorraad aan. Welke maten een product écht heeft, komt altijd uit de productvariaties in WooCommerce.', 'dsb-store-manager' ) . '</p>';
		DSB_SM_UI::sortable_open();
		foreach ( array_values( $sets ) as $i => $set ) {
			self::size_row( 'dsb[sets][' . $i . ']', $i, (array) $set );
		}
		DSB_SM_UI::sortable_close(
			array(
				'template'  => 'dsb-tpl-size',
				'add_label' => __( 'Maatset toevoegen', 'dsb-store-manager' ),
			)
		);
		DSB_SM_UI::card_close();
		DSB_SM_UI::template_open( 'dsb-tpl-size' );
		self::size_row(
			'dsb[sets][__i__]',
			999,
			array(
				'id'    => '',
				'label' => '',
				'kind'  => 'shoe',
				'sizes' => array(),
			)
		);
		DSB_SM_UI::template_close();
		DSB_SM_Admin::form_close();
	}

	public static function save_sizes( array $input ) {
		$out     = array();
		$ids     = array();
		$skipped = 0;
		foreach ( dsb_sm_sorted_items( $input['sets'] ?? array() ) as $row ) {
			$label = dsb_sm_text( $row['label'] ?? '', 40 );
			$sizes = array();
			foreach ( preg_split( '/[,;\n]+/', (string) ( $row['sizes'] ?? '' ) ) ?: array() as $size ) {
				$size = dsb_sm_text( $size, 12 );
				if ( '' !== $size && ! in_array( $size, $sizes, true ) ) {
					$sizes[] = $size;
				}
			}
			if ( '' === $label || ! $sizes ) {
				if ( '' !== $label || $sizes ) {
					++$skipped;
				}
				continue;
			}
			$id = sanitize_title( (string) ( $row['id'] ?? '' ) );
			if ( '' === $id ) {
				$id = sanitize_title( $label );
			}
			$base = '' !== $id ? $id : 'maten';
			$id   = $base;
			$n    = 2;
			while ( in_array( $id, $ids, true ) ) {
				$id = $base . '-' . $n++;
			}
			$ids[] = $id;
			$kind  = (string) ( $row['kind'] ?? 'shoe' );
			$out[] = array(
				'id'    => $id,
				'label' => $label,
				'kind'  => array_key_exists( $kind, self::kinds() ) ? $kind : 'shoe',
				'sizes' => array_slice( $sizes, 0, 40 ),
			);
			if ( count( $out ) >= 20 ) {
				break;
			}
		}
		if ( ! $out ) {
			return new WP_Error( 'dsb_sizes', __( 'Er moet minstens één maatset met een naam en maten zijn. Er is niets opgeslagen.', 'dsb-store-manager' ) );
		}
		if ( $skipped ) {
			DSB_SM_Admin::notice( __( 'Een maatset zonder naam of zonder maten is niet opgeslagen.', 'dsb-store-manager' ), 'warning' );
		}
		return array( 'size_sets' => $out );
	}

	/* ------------------------------------------------------------------ */
	/* Koppeling                                                            */
	/* ------------------------------------------------------------------ */

	private static function render_koppeling(): void {
		if ( ! class_exists( 'DSB_SM_Revalidate' ) ) {
			DSB_SM_UI::empty_state( __( 'Koppeling niet beschikbaar', 'dsb-store-manager' ), __( 'Het onderdeel voor de webshopkoppeling is niet geladen.', 'dsb-store-manager' ) );
			return;
		}
		$once = DSB_SM_Revalidate::take_secret_once();
		$last = (array) get_option( DSB_SM_Revalidate::OPT_LAST, array() );

		if ( '' !== $once ) {
			DSB_SM_UI::card_open( __( 'Je nieuwe sleutel', 'dsb-store-manager' ), __( 'Kopieer hem nu: hij wordt hierna nooit meer getoond. Zet hem bij de webshop (Vercel) in de omgevingsvariabele DSB_REVALIDATE_SECRET en publiceer de webshop opnieuw.', 'dsb-store-manager' ), array( 'class' => 'dsb-card--accent' ) );
			echo '<div class="dsb-secret"><input class="dsb-input" type="text" id="dsb-secret-once" value="' . esc_attr( $once ) . '" readonly style="max-width:520px;font-family:monospace"><button type="button" class="dsb-btn dsb-btn--primary dsb-btn--small" data-dsb-copy="dsb-secret-once">' . esc_html__( 'Kopiëren', 'dsb-store-manager' ) . '</button></div>';
			DSB_SM_UI::card_close();
		}

		DSB_SM_Admin::form_open( 'connection', self::PAGE, 'koppeling' );
		DSB_SM_UI::card_open( __( 'Webshopkoppeling', 'dsb-store-manager' ), __( 'Als je iets opslaat, seint de plugin de webshop in, zodat de nieuwe tekst of foto binnen enkele seconden live staat. Je hoeft dan niets opnieuw te publiceren.', 'dsb-store-manager' ) );
		DSB_SM_UI::grid_open( 2 );
		DSB_SM_UI::text( 'dsb[storefront_url]', DSB_SM_Revalidate::storefront_url(), __( 'Webshopadres', 'dsb-store-manager' ), array( 'type' => 'url', 'maxlength' => 200, 'placeholder' => 'https://dripstorebro.com', 'help' => __( 'Het adres van de webshop zelf (niet van WordPress). Wordt ook gebruikt om standaardfoto’s hier te tonen.', 'dsb-store-manager' ) ) );
		$id = DSB_SM_UI::id_for( 'dsb[secret]' );
		echo '<div class="dsb-field"><label class="dsb-field__label" for="' . esc_attr( $id ) . '">' . esc_html__( 'Eigen sleutel (optioneel)', 'dsb-store-manager' ) . '</label>';
		echo '<input class="dsb-input" type="password" id="' . esc_attr( $id ) . '" name="dsb[secret]" value="" autocomplete="new-password" spellcheck="false">';
		DSB_SM_UI::help( __( 'Leeg laten om de huidige sleutel te houden. Minstens 24 tekens. Makkelijker: gebruik de knop “Nieuwe sleutel maken” hieronder.', 'dsb-store-manager' ) );
		echo '</div>';
		DSB_SM_UI::grid_close();
		DSB_SM_UI::card_close();
		DSB_SM_Admin::form_close();

		DSB_SM_UI::card_open( __( 'Status', 'dsb-store-manager' ) );
		echo '<dl class="dsb-kv">';
		echo '<dt>' . esc_html__( 'Webshopadres', 'dsb-store-manager' ) . '</dt><dd>' . esc_html( '' !== DSB_SM_Revalidate::storefront_url() ? DSB_SM_Revalidate::storefront_url() : __( 'Niet ingesteld', 'dsb-store-manager' ) ) . '</dd>';
		echo '<dt>' . esc_html__( 'Sleutel', 'dsb-store-manager' ) . '</dt><dd>' . ( DSB_SM_Revalidate::has_secret() ? DSB_SM_UI::badge( __( 'Ingesteld', 'dsb-store-manager' ), 'ok' ) : DSB_SM_UI::badge( __( 'Niet ingesteld', 'dsb-store-manager' ), 'warn' ) ) . '</dd>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.
		echo '<dt>' . esc_html__( 'Seintje naar', 'dsb-store-manager' ) . '</dt><dd>' . esc_html( DSB_SM_Revalidate::is_configured() ? DSB_SM_Revalidate::endpoint() : '—' ) . '</dd>';
		$when = ! empty( $last['time'] )
			/* translators: 1: date and time, 2: tags */
			? sprintf( __( '%1$s (%2$s)', 'dsb-store-manager' ), wp_date( 'j F Y, H:i', (int) $last['time'] ), implode( ', ', array_map( 'strval', (array) ( $last['tags'] ?? array() ) ) ) )
			: __( 'Nog nooit', 'dsb-store-manager' );
		echo '<dt>' . esc_html__( 'Laatste seintje', 'dsb-store-manager' ) . '</dt><dd>' . esc_html( $when ) . '</dd>';
		echo '</dl>';

		echo '<div class="dsb-row-actions" style="justify-content:flex-start;margin-top:16px">';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="dsb_sm_revalidate_generate">';
		wp_nonce_field( 'dsb_sm_revalidate_generate' );
		$confirm = DSB_SM_Revalidate::has_secret() ? ' data-dsb-confirm="' . esc_attr__( 'Een nieuwe sleutel maken? De oude werkt meteen niet meer, dus zet de nieuwe ook bij de webshop.', 'dsb-store-manager' ) . '"' : '';
		echo '<button type="submit" class="dsb-btn dsb-btn--small"' . $confirm . '>' . esc_html__( 'Nieuwe sleutel maken', 'dsb-store-manager' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		echo '</form>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="dsb_sm_revalidate_test">';
		wp_nonce_field( 'dsb_sm_revalidate_test' );
		echo '<button type="submit" class="dsb-btn dsb-btn--small dsb-btn--primary"' . ( DSB_SM_Revalidate::is_configured() ? '' : ' disabled' ) . '>' . esc_html__( 'Test de koppeling', 'dsb-store-manager' ) . '</button>';
		echo '</form>';
		echo '</div>';
		DSB_SM_UI::card_close();
	}

	/* ------------------------------------------------------------------ */
	/* Gegevens                                                             */
	/* ------------------------------------------------------------------ */

	private static function render_gegevens(): void {
		$on = 'yes' === get_option( 'dsb_sm_delete_on_uninstall', 'no' );
		DSB_SM_Admin::form_open( 'settings_data', self::PAGE, 'gegevens' );
		DSB_SM_UI::card_open( __( 'Gegevens bij verwijderen van de plugin', 'dsb-store-manager' ), __( 'Uitzetten (deactiveren) van de plugin wist nooit iets. Dit gaat alleen over helemaal verwijderen.', 'dsb-store-manager' ) );
		DSB_SM_UI::toggle( 'dsb[delete_on_uninstall]', $on, __( 'Alle DSB-instellingen, reviews, campagnes en het logboek wissen als de plugin wordt verwijderd', 'dsb-store-manager' ) );
		echo '<p class="dsb-callout dsb-callout--bad" style="margin-top:12px">' . esc_html__( 'Laat dit uit tenzij je zeker weet dat je alles kwijt wilt. Producten, prijzen en voorraad in WooCommerce blijven altijd bestaan.', 'dsb-store-manager' ) . '</p>';
		DSB_SM_UI::card_close();
		DSB_SM_Admin::form_close();
	}

	public static function save_data( array $input ) {
		$on     = dsb_sm_bool( $input['delete_on_uninstall'] ?? false );
		$before = 'yes' === get_option( 'dsb_sm_delete_on_uninstall', 'no' );
		update_option( 'dsb_sm_delete_on_uninstall', $on ? 'yes' : 'no', false );
		if ( $on !== $before ) {
			DSB_SM_Log::add( 'settings', $on ? __( 'Gegevens worden gewist bij verwijderen van de plugin', 'dsb-store-manager' ) : __( 'Gegevens blijven bewaard bij verwijderen van de plugin', 'dsb-store-manager' ) );
		}
		return array();
	}
}

DSB_SM_Settings_Page::init();
