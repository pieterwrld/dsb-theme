<?php
/**
 * The admin UI kit. Every form field on every DSB page is rendered here, so
 * the pages look and behave the same and every value is escaped once, in one
 * place. Names are full input names, e.g. `dsb[hero][headline_1]`.
 */

defined( 'ABSPATH' ) || exit;

final class DSB_SM_UI {

	/* ------------------------------------------------------------------ */
	/* Layout                                                               */
	/* ------------------------------------------------------------------ */

	public static function card_open( string $title, string $intro = '', array $o = array() ): void {
		$id = isset( $o['id'] ) ? ' id="' . esc_attr( $o['id'] ) . '"' : '';
		echo '<section class="dsb-card' . ( ! empty( $o['class'] ) ? ' ' . esc_attr( $o['class'] ) : '' ) . '"' . $id . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<header class="dsb-card__head"><div>';
		echo '<h2 class="dsb-card__title">' . esc_html( $title ) . '</h2>';
		if ( '' !== $intro ) {
			echo '<p class="dsb-card__intro">' . esc_html( $intro ) . '</p>';
		}
		echo '</div>';
		if ( ! empty( $o['aside'] ) ) {
			echo '<div class="dsb-card__aside">' . wp_kses_post( $o['aside'] ) . '</div>';
		}
		echo '</header><div class="dsb-card__body">';
	}

	public static function card_close(): void {
		echo '</div></section>';
	}

	public static function grid_open( int $cols = 2 ): void {
		echo '<div class="dsb-grid dsb-grid--' . (int) $cols . '">';
	}

	public static function grid_close(): void {
		echo '</div>';
	}

	public static function help( string $text ): void {
		echo '<p class="dsb-help">' . esc_html( $text ) . '</p>';
	}

	public static function badge( string $text, string $tone = 'neutral' ): string {
		return '<span class="dsb-badge dsb-badge--' . esc_attr( $tone ) . '">' . esc_html( $text ) . '</span>';
	}

	public static function empty_state( string $title, string $text, string $action_label = '', string $action_url = '' ): void {
		echo '<div class="dsb-empty"><p class="dsb-empty__title">' . esc_html( $title ) . '</p><p class="dsb-empty__text">' . esc_html( $text ) . '</p>';
		if ( $action_label && $action_url ) {
			echo '<a class="dsb-btn dsb-btn--primary" href="' . esc_url( $action_url ) . '">' . esc_html( $action_label ) . '</a>';
		}
		echo '</div>';
	}

	/** A short line explaining which {placeholders} a text field understands. */
	public static function template_hint(): string {
		return __( 'Je kunt {cutoff}, {delivery_range} en {return_days} gebruiken: die vullen zich automatisch met de winkelinstellingen.', 'dsb-store-manager' );
	}

	/* ------------------------------------------------------------------ */
	/* Fields                                                               */
	/* ------------------------------------------------------------------ */

	private static function field_open( string $label, string $for, array $o, string $extra_class = '' ): void {
		$class = 'dsb-field' . ( $extra_class ? ' ' . $extra_class : '' ) . ( ! empty( $o['wide'] ) ? ' dsb-field--wide' : '' );
		echo '<div class="' . esc_attr( $class ) . '">';
		if ( '' !== $label ) {
			echo '<label class="dsb-field__label" for="' . esc_attr( $for ) . '">' . esc_html( $label ) . '</label>';
		}
	}

	private static function field_close( array $o ): void {
		if ( ! empty( $o['help'] ) ) {
			self::help( (string) $o['help'] );
		}
		echo '</div>';
	}

	public static function id_for( string $name ): string {
		return 'dsb-' . trim( (string) preg_replace( '/[^a-z0-9]+/i', '-', $name ), '-' );
	}

	public static function text( string $name, $value, string $label, array $o = array() ): void {
		$id = self::id_for( $name );
		self::field_open( $label, $id, $o );
		printf(
			'<input class="dsb-input" type="%1$s" id="%2$s" name="%3$s" value="%4$s"%5$s%6$s%7$s>',
			esc_attr( $o['type'] ?? 'text' ),
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( (string) $value ),
			isset( $o['placeholder'] ) ? ' placeholder="' . esc_attr( $o['placeholder'] ) . '"' : '',
			isset( $o['maxlength'] ) ? ' maxlength="' . (int) $o['maxlength'] . '"' : '',
			! empty( $o['required'] ) ? ' required' : ''
		);
		self::field_close( $o );
	}

	public static function textarea( string $name, $value, string $label, array $o = array() ): void {
		$id = self::id_for( $name );
		self::field_open( $label, $id, $o );
		printf(
			'<textarea class="dsb-input dsb-input--area" id="%1$s" name="%2$s" rows="%3$d"%5$s>%4$s</textarea>',
			esc_attr( $id ),
			esc_attr( $name ),
			(int) ( $o['rows'] ?? 3 ),
			esc_textarea( (string) $value ),
			isset( $o['maxlength'] ) ? ' maxlength="' . (int) $o['maxlength'] . '"' : ''
		);
		self::field_close( $o );
	}

	public static function number( string $name, $value, string $label, array $o = array() ): void {
		$id = self::id_for( $name );
		self::field_open( $label, $id, $o, 'dsb-field--number' );
		echo '<div class="dsb-input-affix">';
		printf(
			'<input class="dsb-input" type="number" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s" step="%6$s">',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( (string) $value ),
			esc_attr( (string) ( $o['min'] ?? 0 ) ),
			esc_attr( (string) ( $o['max'] ?? 999 ) ),
			esc_attr( (string) ( $o['step'] ?? 1 ) )
		);
		if ( ! empty( $o['suffix'] ) ) {
			echo '<span class="dsb-input-affix__suffix">' . esc_html( $o['suffix'] ) . '</span>';
		}
		echo '</div>';
		self::field_close( $o );
	}

	public static function toggle( string $name, bool $on, string $label, string $help = '' ): void {
		$id = self::id_for( $name );
		echo '<div class="dsb-field dsb-field--toggle">';
		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0">';
		printf(
			'<label class="dsb-toggle" for="%1$s"><input type="checkbox" role="switch" id="%1$s" name="%2$s" value="1"%3$s><span class="dsb-toggle__track" aria-hidden="true"></span><span class="dsb-toggle__label">%4$s</span></label>',
			esc_attr( $id ),
			esc_attr( $name ),
			checked( $on, true, false ),
			esc_html( $label )
		);
		if ( '' !== $help ) {
			self::help( $help );
		}
		echo '</div>';
	}

	/** @param array<string, string> $options value => label */
	public static function select( string $name, $value, array $options, string $label, array $o = array() ): void {
		$id = self::id_for( $name );
		self::field_open( $label, $id, $o );
		echo '<select class="dsb-input dsb-select" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
		foreach ( $options as $val => $text ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( (string) $val ), selected( (string) $value, (string) $val, false ), esc_html( $text ) );
		}
		echo '</select>';
		self::field_close( $o );
	}

	/**
	 * A searchable checkbox list for picking several terms.
	 *
	 * @param array<string, string> $options value => label
	 */
	public static function checklist( string $name, array $values, array $options, string $label, array $o = array() ): void {
		$id = self::id_for( $name );
		self::field_open( $label, $id . '-search', $o, 'dsb-field--checks' );
		echo '<div class="dsb-checks" data-dsb-filter-scope>';
		if ( count( $options ) > 8 ) {
			echo '<input type="search" class="dsb-input dsb-checks__search" id="' . esc_attr( $id . '-search' ) . '" placeholder="' . esc_attr__( 'Zoeken…', 'dsb-store-manager' ) . '" data-dsb-filter>';
		}
		echo '<div class="dsb-checks__list">';
		foreach ( $options as $val => $text ) {
			printf(
				'<label class="dsb-checks__item" data-dsb-filter-item><input type="checkbox" name="%1$s[]" value="%2$s"%3$s> <span>%4$s</span></label>',
				esc_attr( $name ),
				esc_attr( (string) $val ),
				checked( in_array( (string) $val, array_map( 'strval', $values ), true ), true, false ),
				esc_html( $text )
			);
		}
		echo '</div></div>';
		self::field_close( $o );
	}

	public static function color( string $name, string $value, string $label, string $help = '' ): void {
		$id = self::id_for( $name );
		echo '<div class="dsb-field dsb-field--color"><label class="dsb-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		printf(
			'<span class="dsb-color"><input type="color" id="%1$s" name="%2$s" value="%3$s"><code>%3$s</code></span>',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $value )
		);
		if ( $help ) {
			self::help( $help );
		}
		echo '</div>';
	}

	/**
	 * An image picker with preview, focal point, alt text and size advice.
	 *
	 * @param array $o recommended: "2400 × 1350 px", where: "Homepage → hero",
	 *                 default: the default image value (to show and to restore),
	 *                 focal: bool (show focal picker, default true),
	 *                 auto: text shown when empty means "automatic".
	 */
	public static function image( string $name, array $image, string $label, array $o = array() ): void {
		$image   = array_merge( dsb_sm_empty_image(), $image );
		$default = array_merge( dsb_sm_empty_image(), (array) ( $o['default'] ?? array() ) );
		$focal   = $o['focal'] ?? true;

		$own     = (int) $image['id'] > 0;
		$src     = $own ? (string) wp_get_attachment_image_url( (int) $image['id'], 'medium_large' ) : self::preview_url( (string) $image['url'] );
		$def_src = self::preview_url( (string) $default['url'] );
		$state   = $own
			? __( 'Eigen afbeelding', 'dsb-store-manager' )
			: ( '' !== $src ? __( 'Standaardafbeelding', 'dsb-store-manager' ) : (string) ( $o['auto'] ?? __( 'Geen afbeelding', 'dsb-store-manager' ) ) );

		printf(
			'<div class="dsb-field dsb-image%1$s" data-dsb-image data-default-src="%2$s" data-auto-label="%3$s">',
			$own || '' !== $src ? ' has-image' : '',
			esc_attr( $def_src ),
			esc_attr( (string) ( $o['auto'] ?? __( 'Geen afbeelding', 'dsb-store-manager' ) ) )
		);
		echo '<span class="dsb-field__label">' . esc_html( $label ) . '</span>';
		echo '<div class="dsb-image__body">';

		printf(
			'<div class="dsb-image__preview%1$s"%2$s>',
			$focal ? ' is-focal' : '',
			$focal ? ' data-dsb-focal tabindex="0" role="button" aria-label="' . esc_attr__( 'Focuspunt kiezen: klik op het belangrijkste deel van de foto, of gebruik de pijltjestoetsen', 'dsb-store-manager' ) . '"' : ''
		);
		printf( '<img src="%1$s" alt="" data-dsb-image-img%2$s>', esc_url( $src ), '' === $src ? ' hidden' : '' );
		if ( $focal ) {
			printf(
				'<span class="dsb-image__dot" style="left:%1$d%%;top:%2$d%%" data-dsb-focal-dot aria-hidden="true"></span>',
				(int) $image['focal_x'],
				(int) $image['focal_y']
			);
		}
		echo '<span class="dsb-image__empty">' . esc_html__( 'Geen afbeelding', 'dsb-store-manager' ) . '</span>';
		echo '</div>';

		echo '<div class="dsb-image__side">';
		echo '<p class="dsb-image__state" data-dsb-image-state>' . esc_html( $state ) . '</p>';
		echo '<div class="dsb-image__buttons">';
		echo '<button type="button" class="dsb-btn dsb-btn--small" data-dsb-image-pick>' . esc_html( $own ? __( 'Wijzigen', 'dsb-store-manager' ) : __( 'Afbeelding kiezen', 'dsb-store-manager' ) ) . '</button>';
		echo '<button type="button" class="dsb-btn dsb-btn--small dsb-btn--quiet" data-dsb-image-remove' . ( $own ? '' : ' hidden' ) . '>' . esc_html__( 'Verwijderen', 'dsb-store-manager' ) . '</button>';
		echo '</div>';
		if ( ! empty( $o['recommended'] ) ) {
			/* translators: %s: image size, e.g. 2400 × 1350 px */
			echo '<p class="dsb-help">' . esc_html( sprintf( __( 'Aanbevolen: %s', 'dsb-store-manager' ), $o['recommended'] ) ) . '</p>';
		}
		$alt_id = self::id_for( $name . '-alt' );
		echo '<label class="dsb-field__label dsb-field__label--small" for="' . esc_attr( $alt_id ) . '">' . esc_html__( 'Alt-tekst (wat staat er op de foto?)', 'dsb-store-manager' ) . '</label>';
		printf( '<input class="dsb-input" type="text" id="%1$s" name="%2$s[alt]" value="%3$s" maxlength="200">', esc_attr( $alt_id ), esc_attr( $name ), esc_attr( (string) $image['alt'] ) );
		if ( ! empty( $o['where'] ) ) {
			/* translators: %s: where the image is used */
			echo '<p class="dsb-help dsb-help--where">' . esc_html( sprintf( __( 'Gebruikt op: %s', 'dsb-store-manager' ), $o['where'] ) ) . '</p>';
		}
		if ( $focal ) {
			echo '<p class="dsb-help">' . esc_html__( 'Klik op de foto om het focuspunt te kiezen. Dat deel blijft altijd in beeld, ook op mobiel.', 'dsb-store-manager' ) . '</p>';
		}
		echo '</div></div>';

		printf( '<input type="hidden" name="%1$s[id]" value="%2$d" data-dsb-image-id>', esc_attr( $name ), (int) $image['id'] );
		printf( '<input type="hidden" name="%1$s[focal_x]" value="%2$d" data-dsb-focal-x>', esc_attr( $name ), (int) $image['focal_x'] );
		printf( '<input type="hidden" name="%1$s[focal_y]" value="%2$d" data-dsb-focal-y>', esc_attr( $name ), (int) $image['focal_y'] );
		echo '</div>';
	}

	/**
	 * A link control: choose what to link to, then pick it from a list.
	 *
	 * @param array $o allow_brands: bool (offers "Merkenmenu" for navigation).
	 */
	public static function link( string $name, array $link, string $label, array $o = array() ): void {
		$type  = (string) ( $link['type'] ?? 'none' );
		$value = (string) ( $link['value'] ?? '' );
		$types = dsb_sm_link_types();
		if ( ! empty( $o['allow_brands'] ) ) {
			$types = array( 'brands' => __( 'Merkenmenu', 'dsb-store-manager' ) ) + $types;
		}
		$id = self::id_for( $name . '-type' );

		echo '<div class="dsb-field dsb-link" data-dsb-link>';
		echo '<label class="dsb-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		echo '<div class="dsb-link__row">';
		echo '<select class="dsb-input dsb-select dsb-link__type" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '[type]" data-dsb-link-type>';
		foreach ( $types as $val => $text ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $val ), selected( $type, $val, false ), esc_html( $text ) );
		}
		echo '</select>';

		$lists = array(
			'category'   => self::term_options( 'product_cat' ),
			'brand'      => self::term_options( 'product_brand' ),
			'collection' => self::collection_options(),
			'page'       => self::page_options(),
		);
		foreach ( $lists as $list_type => $options ) {
			printf(
				'<select class="dsb-input dsb-select" name="%1$s[v_%2$s]" data-dsb-link-value="%2$s" aria-label="%3$s"%4$s>',
				esc_attr( $name ),
				esc_attr( $list_type ),
				esc_attr( $types[ $list_type ] ?? $list_type ),
				$type === $list_type ? '' : ' hidden'
			);
			echo '<option value="">' . esc_html__( '— Kies —', 'dsb-store-manager' ) . '</option>';
			foreach ( $options as $val => $text ) {
				printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( (string) $val ), selected( $type === $list_type ? $value : '', (string) $val, false ), esc_html( $text ) );
			}
			echo '</select>';
		}
		printf(
			'<input class="dsb-input" type="text" name="%1$s[v_url]" value="%2$s" placeholder="https://… %3$s /pad" data-dsb-link-value="url" aria-label="%4$s"%5$s>',
			esc_attr( $name ),
			esc_attr( 'url' === $type ? $value : '' ),
			esc_attr__( 'of', 'dsb-store-manager' ),
			esc_attr__( 'Eigen link', 'dsb-store-manager' ),
			'url' === $type ? '' : ' hidden'
		);
		echo '</div>';
		if ( ! empty( $o['help'] ) ) {
			self::help( (string) $o['help'] );
		}
		echo '</div>';
	}

	/* ------------------------------------------------------------------ */
	/* Sortable lists and repeaters                                         */
	/* ------------------------------------------------------------------ */

	/** @param array $o repeat: template id for the "add" button; add_label. */
	public static function sortable_open( array $o = array() ): void {
		echo '<div class="dsb-sort" data-dsb-sort' . ( ! empty( $o['nested'] ) ? ' data-dsb-sort-nested' : '' ) . '>';
		echo '<ol class="dsb-sort__list" data-dsb-sort-list>';
	}

	public static function sortable_close( array $o = array() ): void {
		echo '</ol>';
		if ( ! empty( $o['template'] ) ) {
			printf(
				'<button type="button" class="dsb-btn dsb-btn--small dsb-btn--ghost dsb-sort__add" data-dsb-add="%1$s">%2$s</button>',
				esc_attr( $o['template'] ),
				esc_html( $o['add_label'] ?? __( 'Toevoegen', 'dsb-store-manager' ) )
			);
		}
		echo '</div>';
	}

	/**
	 * @param array $o meta (html allowed: badges), open (bool), removable (bool),
	 *                 thumb (image URL), toggle (input name of an "enabled" switch).
	 */
	public static function sortable_item_open( string $prefix, int $order, string $title, array $o = array() ): void {
		$open = ! empty( $o['open'] );
		echo '<li class="dsb-sort__item" data-dsb-sort-item>';
		echo '<div class="dsb-sort__bar">';
		echo '<span class="dsb-sort__handle" data-dsb-drag draggable="true" title="' . esc_attr__( 'Sleep om te verplaatsen', 'dsb-store-manager' ) . '" aria-hidden="true">⠿</span>';
		if ( ! empty( $o['thumb'] ) ) {
			echo '<img class="dsb-sort__thumb" src="' . esc_url( self::preview_url( (string) $o['thumb'] ) ) . '" alt="">';
		}
		echo '<span class="dsb-sort__title" data-dsb-sort-title>' . esc_html( '' !== $title ? $title : __( 'Nieuw item', 'dsb-store-manager' ) ) . '</span>';
		if ( ! empty( $o['meta'] ) ) {
			echo '<span class="dsb-sort__meta">' . wp_kses_post( $o['meta'] ) . '</span>';
		}
		echo '<span class="dsb-sort__tools">';
		echo '<button type="button" class="dsb-icon-btn" data-dsb-move="up" aria-label="' . esc_attr__( 'Omhoog', 'dsb-store-manager' ) . '">↑</button>';
		echo '<button type="button" class="dsb-icon-btn" data-dsb-move="down" aria-label="' . esc_attr__( 'Omlaag', 'dsb-store-manager' ) . '">↓</button>';
		printf(
			'<button type="button" class="dsb-btn dsb-btn--small dsb-btn--quiet" data-dsb-collapse aria-expanded="%1$s">%2$s</button>',
			$open ? 'true' : 'false',
			esc_html__( 'Bewerken', 'dsb-store-manager' )
		);
		if ( ! empty( $o['removable'] ) ) {
			echo '<button type="button" class="dsb-icon-btn dsb-icon-btn--danger" data-dsb-remove aria-label="' . esc_attr__( 'Verwijderen', 'dsb-store-manager' ) . '">✕</button>';
		}
		echo '</span></div>';
		echo '<div class="dsb-sort__body"' . ( $open ? '' : ' hidden' ) . '>';
		printf( '<input type="hidden" name="%1$s[_order]" value="%2$d" data-dsb-order>', esc_attr( $prefix ), (int) $order );
	}

	public static function sortable_item_close(): void {
		echo '</div></li>';
	}

	/** Wraps the markup of one new item. Use `__i__` in names; JS replaces it. */
	public static function template_open( string $id ): void {
		echo '<template id="' . esc_attr( $id ) . '">';
	}

	public static function template_close(): void {
		echo '</template>';
	}

	/* ------------------------------------------------------------------ */
	/* Option lists                                                         */
	/* ------------------------------------------------------------------ */

	/** @return array<string, string> slug => "Name (count)" */
	public static function term_options( string $taxonomy ): array {
		static $cache = array();
		if ( isset( $cache[ $taxonomy ] ) ) {
			return $cache[ $taxonomy ];
		}
		$out = array();
		if ( taxonomy_exists( $taxonomy ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'orderby'    => 'name',
				)
			);
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$out[ $term->slug ] = html_entity_decode( $term->name ) . ' (' . (int) $term->count . ')';
				}
			}
		}
		$cache[ $taxonomy ] = $out;
		return $out;
	}

	/** @return array<string, string> slug => title */
	public static function collection_options(): array {
		$out = array();
		foreach ( (array) DSB_SM_Settings::get( 'collections' ) as $collection ) {
			if ( ! empty( $collection['slug'] ) ) {
				$out[ (string) $collection['slug'] ] = (string) ( $collection['title'] ?? $collection['slug'] );
			}
		}
		return $out;
	}

	/** @return array<string, string> ID => title */
	public static function page_options(): array {
		$out = array();
		foreach ( get_pages( array( 'post_status' => 'publish' ) ) as $page ) {
			$out[ (string) $page->ID ] = $page->post_title;
		}
		return $out;
	}

	/**
	 * Default images are storefront paths such as /media/hero/x.webp. The
	 * admin shows them from the storefront set under Winkelinstellingen.
	 */
	public static function preview_url( string $url ): string {
		if ( '' === $url ) {
			return '';
		}
		if ( str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ) {
			$base = rtrim( (string) get_option( 'dsb_sm_storefront_url', '' ), '/' );
			return '' !== $base ? $base . $url : '';
		}
		return $url;
	}
}
