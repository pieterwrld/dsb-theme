<?php
/**
 * The product page — helpers of the product area (prefix dsb_pdp_).
 *
 * PHP twins of what src/app/product/[slug]/page.tsx and its client part read:
 *  - the delivery date engine of src/lib/commerce.ts (getDeliveryPlan,
 *    getPreorderPlan): Amsterdam time, the configured cutoff, shipping and
 *    delivery days, Dutch public holidays. assets/js/product.js carries the
 *    same engine so the timeline stays live on a cached page; this one renders
 *    the first paint;
 *  - chooseSizeSet() / productGenders() of src/lib/sizes.ts;
 *  - describeProduct() of src/lib/describe.ts;
 *  - the rails' data (same brand, cross-department) and the buy column's state.
 *
 * Nothing commercial is typed here: every date rule and sentence comes from
 * the store configuration.
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------------
 * Delivery date engine (src/lib/commerce.ts)
 *
 * Civil dates are whole days since 1970-01-01 (UTC), so a daylight-saving
 * change can never move a date by one.
 * --------------------------------------------------------------------- */

const DSB_PDP_DAYS_NL   = array( 'zo', 'ma', 'di', 'wo', 'do', 'vr', 'za' );
const DSB_PDP_MONTHS_NL = array( 'jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec' );

function dsb_pdp_day( int $year, int $month, int $day ): int {
	return intdiv( (int) gmmktime( 0, 0, 0, $month, $day, $year ), 86400 );
}

function dsb_pdp_day_key( int $day ): string {
	return gmdate( 'Y-m-d', $day * 86400 );
}

/** 0 = Sunday … 6 = Saturday (getUTCDay). 1970-01-01 was a Thursday. */
function dsb_pdp_weekday( int $day ): int {
	return ( ( $day % 7 ) + 7 + 4 ) % 7;
}

/** ISO weekday: 1 = Monday … 7 = Sunday. */
function dsb_pdp_iso_day( int $day ): int {
	return ( ( dsb_pdp_weekday( $day ) + 6 ) % 7 ) + 1;
}

/** Anonymous Gregorian computus: Easter Sunday of the year. */
function dsb_pdp_easter( int $year ): int {
	$a     = $year % 19;
	$b     = intdiv( $year, 100 );
	$c     = $year % 100;
	$d     = intdiv( $b, 4 );
	$e     = $b % 4;
	$f     = intdiv( $b + 8, 25 );
	$g     = intdiv( $b - $f + 1, 3 );
	$h     = ( 19 * $a + $b - $d - $g + 15 ) % 30;
	$i     = intdiv( $c, 4 );
	$k     = $c % 4;
	$l     = ( 32 + 2 * $e + 2 * $i - $h - $k ) % 7;
	$m     = intdiv( $a + 11 * $h + 22 * $l, 451 );
	$month = intdiv( $h + $l - 7 * $m + 114, 31 );
	$day   = ( ( $h + $l - 7 * $m + 114 ) % 31 ) + 1;
	return dsb_pdp_day( $year, $month, $day );
}

/** Dutch public holidays of a year, as a set of Y-m-d keys. */
function dsb_pdp_holidays( int $year ): array {
	static $cache = array();
	if ( isset( $cache[ $year ] ) ) {
		return $cache[ $year ];
	}
	$easter = dsb_pdp_easter( $year );
	$kings  = dsb_pdp_day( $year, 4, 27 );
	// Koningsdag moves to the Saturday when the 27th falls on a Sunday.
	if ( 0 === dsb_pdp_weekday( $kings ) ) {
		$kings = dsb_pdp_day( $year, 4, 26 );
	}
	$days = array(
		dsb_pdp_day( $year, 1, 1 ),
		$easter + 1,
		$kings,
		$easter + 39,
		$easter + 50,
		dsb_pdp_day( $year, 12, 25 ),
		dsb_pdp_day( $year, 12, 26 ),
	);
	$set = array();
	foreach ( $days as $d ) {
		$set[ dsb_pdp_day_key( $d ) ] = true;
	}
	return $cache[ $year ] = $set;
}

/** ['ship' => fn(int $day): bool, 'deliver' => fn(int $day): bool]. */
function dsb_pdp_calendar( array $c ): array {
	$closed = array();
	foreach ( (array) ( $c['closed_dates'] ?? array() ) as $s ) {
		if ( is_string( $s ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $s ) ) {
			$closed[ $s ] = true;
		}
	}
	$use_holidays = ! empty( $c['dutch_holidays'] );
	$ship_days    = array_map( 'intval', (array) ( $c['shipping_days'] ?? array() ) );
	$ship_days    = $ship_days ? $ship_days : array( 1, 2, 3, 4, 5 );
	$deliver_days = array_map( 'intval', (array) ( $c['delivery_days'] ?? array() ) );
	$deliver_days = $deliver_days ? $deliver_days : array( 1, 2, 3, 4, 5, 6 );

	$holiday = static function ( int $d ) use ( $use_holidays ): bool {
		return $use_holidays && isset( dsb_pdp_holidays( (int) gmdate( 'Y', $d * 86400 ) )[ dsb_pdp_day_key( $d ) ] );
	};
	return array(
		'ship'    => static fn( int $d ): bool => in_array( dsb_pdp_iso_day( $d ), $ship_days, true ) && ! $holiday( $d ) && ! isset( $closed[ dsb_pdp_day_key( $d ) ] ),
		'deliver' => static fn( int $d ): bool => in_array( dsb_pdp_iso_day( $d ), $deliver_days, true ) && ! $holiday( $d ),
	);
}

function dsb_pdp_next_day( int $from, callable $ok ): int {
	$d = $from + 1;
	for ( $i = 0; $i < 60 && ! $ok( $d ); $i++ ) {
		++$d;
	}
	return $d;
}

/** "Vandaag" / "Morgen" / "di 16 dec". */
function dsb_pdp_format_date( int $date, int $today ): string {
	$diff = $date - $today;
	if ( 0 === $diff ) {
		return 'Vandaag';
	}
	if ( 1 === $diff ) {
		return 'Morgen';
	}
	$ts = $date * 86400;
	return DSB_PDP_DAYS_NL[ dsb_pdp_weekday( $date ) ] . ' ' . gmdate( 'j', $ts ) . ' ' . DSB_PDP_MONTHS_NL[ (int) gmdate( 'n', $ts ) - 1 ];
}

/** "wo 17 dec" or "wo 17 – do 18 dec" or "Morgen – do 18 dec". */
function dsb_pdp_format_range( int $from, int $to, int $today ): string {
	if ( $from === $to ) {
		return dsb_pdp_format_date( $from, $today );
	}
	$a = dsb_pdp_format_date( $from, $today );
	$b = dsb_pdp_format_date( $to, $today );
	// "wo 17 dec – do 18 dec" reads heavy: drop the first month when shared.
	if ( preg_match( '/^\w\w \d+ \w+$/', $a ) && preg_match( '/^\w\w \d+ \w+$/', $b ) && gmdate( 'n', $from * 86400 ) === gmdate( 'n', $to * 86400 ) ) {
		return preg_replace( '/ \w+$/', '', $a ) . ' – ' . $b;
	}
	return $a . ' – ' . $b;
}

function dsb_pdp_parse_cutoff( string $cutoff ): int {
	if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', trim( $cutoff ), $m ) ) {
		return 17 * 60 + 30;
	}
	return min( 23, (int) $m[1] ) * 60 + min( 59, (int) $m[2] );
}

/** The shop's clock: ['today' => day number, 'minutes' => minutes since midnight]. */
function dsb_pdp_clock( array $c, ?int $now = null ): array {
	try {
		$tz = new DateTimeZone( (string) ( $c['timezone'] ?? '' ) ?: 'Europe/Amsterdam' );
	} catch ( Exception $e ) {
		$tz = new DateTimeZone( 'Europe/Amsterdam' );
	}
	$dt = ( new DateTimeImmutable( '@' . ( null === $now ? time() : $now ) ) )->setTimezone( $tz );
	return array(
		'today'   => dsb_pdp_day( (int) $dt->format( 'Y' ), (int) $dt->format( 'n' ), (int) $dt->format( 'j' ) ),
		'minutes' => (int) $dt->format( 'G' ) * 60 + (int) $dt->format( 'i' ),
	);
}

/**
 * When an in-stock order placed now leaves and when it is expected
 * (getDeliveryPlan): ship today on a shipping day before the cutoff, else the
 * next shipping day; delivery is the configured window of delivery days after.
 */
function dsb_pdp_delivery_plan( ?int $now = null, ?array $c = null ): array {
	$c       = $c ?? (array) dsb_c( 'commerce', array() );
	$cal     = dsb_pdp_calendar( $c );
	$clock   = dsb_pdp_clock( $c, $now );
	$today   = $clock['today'];
	$cutoff  = dsb_pdp_parse_cutoff( (string) ( $c['cutoff'] ?? '17:30' ) );
	$before  = $cal['ship']( $today ) && $clock['minutes'] < $cutoff;
	$ship    = $before ? $today : dsb_pdp_next_day( $today, $cal['ship'] );
	$min     = max( 1, (int) ( $c['delivery_min_days'] ?? 1 ) );
	$max     = max( $min, (int) ( $c['delivery_max_days'] ?? 2 ) );
	$d       = $ship;
	$from    = $ship;
	for ( $i = 1; $i <= $max; $i++ ) {
		$d = dsb_pdp_next_day( $d, $cal['deliver'] );
		if ( $i === $min ) {
			$from = $d;
		}
	}
	return array(
		'before_cutoff'  => $before,
		'minutes_left'   => $before ? $cutoff - $clock['minutes'] : null,
		'ships_today'    => $ship === $today,
		'ship_label'     => dsb_pdp_format_date( $ship, $today ),
		'delivery_label' => dsb_pdp_format_range( $from, $d, $today ),
		'ship_date'      => dsb_pdp_day_key( $ship ),
		'delivery_from'  => dsb_pdp_day_key( $from ),
		'delivery_to'    => dsb_pdp_day_key( $d ),
	);
}

/**
 * The expected window of a pre-order (getPreorderPlan): the lead time in
 * working (shipping) days from today, landing on a day the carrier delivers.
 */
function dsb_pdp_preorder_plan( array $lead, ?int $now = null, ?array $c = null ): array {
	$c       = $c ?? (array) dsb_c( 'commerce', array() );
	$cal     = dsb_pdp_calendar( $c );
	$today   = dsb_pdp_clock( $c, $now )['today'];
	$advance = static function ( int $working ) use ( $cal, $today ): int {
		$d = $today;
		for ( $i = 0; $i < $working; $i++ ) {
			$d = dsb_pdp_next_day( $d, $cal['ship'] );
		}
		for ( $i = 0; $i < 60 && ! $cal['deliver']( $d ); $i++ ) {
			++$d;
		}
		return $d;
	};
	$min  = (int) ( $lead['min'] ?? 0 );
	$max  = (int) ( $lead['max'] ?? 0 );
	$from = $advance( max( 1, $min ) );
	$to   = $advance( max( $min, $max, 1 ) );
	return array(
		'label' => dsb_pdp_format_range( $from, $to, $today ),
		'from'  => dsb_pdp_day_key( $from ),
		'to'    => dsb_pdp_day_key( $to ),
	);
}

/** "Morgen" -> "morgen", "ma 21 dec" -> "op ma 21 dec" (shipDay in BuyStatus). */
function dsb_pdp_ship_day( string $label ): string {
	$lower = mb_strtolower( $label );
	return in_array( $lower, array( 'morgen', 'vandaag' ), true ) ? $lower : 'op ' . $label;
}

/** The shipping sentence above the button and in the timeline. */
function dsb_pdp_ship_line( array $plan ): string {
	return $plan['before_cutoff'] && $plan['ships_today']
		? dsb_copy( 'ship_today' )
		: dsb_copy( 'ship_later', array( 'ship_day' => dsb_pdp_ship_day( $plan['ship_label'] ) ) );
}

/* ------------------------------------------------------------------------
 * Sizes (src/lib/sizes.ts)
 * --------------------------------------------------------------------- */

/** Which departments a product sits in, read from the gender categories. */
function dsb_pdp_product_genders( array $category_slugs ): array {
	$out = array();
	foreach ( dsb_gender_categories() as $id => $cats ) {
		if ( array_intersect( $cats, $category_slugs ) ) {
			$out[] = (string) $id;
		}
	}
	return $out;
}

/**
 * The size set a product belongs to (chooseSizeSet). It narrows which sizes
 * the grid may show around the real variations; it never creates a size.
 */
function dsb_pdp_choose_size_set( array $category_slugs, array $size_names ): ?array {
	$sets  = (array) dsb_c( 'size_sets', array() );
	$by_id = static function ( string $id ) use ( $sets ): ?array {
		foreach ( $sets as $s ) {
			if ( is_array( $s ) && ( $s['id'] ?? '' ) === $id ) {
				return $s;
			}
		}
		return null;
	};
	$names = array_values( array_filter( array_map( 'dsb_norm_size', array_map( 'strval', $size_names ) ), 'strlen' ) );

	if ( array_intersect( $names, DSB_LETTER_ORDER ) ) {
		return $by_id( 'kleding' );
	}
	if ( $names && count( preg_grep( '/^(ONE ?SIZE|OS|TU)$/', $names ) ) === count( $names ) ) {
		return $by_id( 'accessoires' );
	}

	$nums = array();
	foreach ( $names as $n ) {
		if ( preg_match( '/^[+-]?(\d+(\.\d*)?|\.\d+)/', $n, $m ) ) {
			$nums[] = (float) $m[0];
		}
	}
	$kids = false;
	foreach ( $category_slugs as $slug ) {
		if ( str_contains( (string) $slug, 'kids' ) ) {
			$kids = true;
		}
	}
	if ( $kids || ( $nums && max( $nums ) <= 35 ) ) {
		return $by_id( 'kinderschoenen' );
	}
	if ( ! $nums ) {
		return null;
	}
	$genders = dsb_pdp_product_genders( $category_slugs );
	$heren   = in_array( 'heren', $genders, true );
	$dames   = in_array( 'dames', $genders, true );
	if ( $heren && ! $dames ) {
		return $by_id( 'heren-schoenen' );
	}
	if ( $dames && ! $heren ) {
		return $by_id( 'dames-schoenen' );
	}
	return $by_id( 'unisex-schoenen' );
}

/* ------------------------------------------------------------------------
 * Description (src/lib/describe.ts)
 *
 * Built only from what WooCommerce holds: the department, the colour word in
 * the owner's own product name, the brand. No materials, no origin, no
 * authenticity claims.
 * --------------------------------------------------------------------- */

function dsb_pdp_describe( array $product ): ?string {
	$colours = array(
		array( '/\b(black|zwart|noir)\b/iu', 'zwarte' ),
		array( '/\b(white|wit|blanc)\b/iu', 'witte' ),
		array( '/\b(grey|gray|grijs|grijze)\b/iu', 'grijze' ),
		array( '/\b(beige|sand|zand)\b/iu', 'beige' ),
		array( '/\b(cream|crème|creme|ivory|ecru)\b/iu', 'crèmekleurige' ),
		array( '/\b(taupe)\b/iu', 'taupekleurige' ),
		array( '/\b(camel)\b/iu', 'camelkleurige' ),
		array( '/\b(cognac)\b/iu', 'cognackleurige' ),
		array( '/\b(brown|bruin|bruine)\b/iu', 'bruine' ),
		array( '/\b(navy|blue|blauw|blauwe)\b/iu', 'blauwe' ),
		array( '/\b(green|groen|groene|olive|khaki)\b/iu', 'groene' ),
		array( '/\b(bordeaux|burgundy)\b/iu', 'bordeauxrode' ),
		array( '/\b(red|rood|rode)\b/iu', 'rode' ),
		array( '/\b(pink|roze|rosé|rose)\b/iu', 'roze' ),
		array( '/\b(yellow|geel|gele|mustard)\b/iu', 'gele' ),
		array( '/\b(purple|paars|paarse|lila)\b/iu', 'paarse' ),
		array( '/\b(silver|zilver|zilveren)\b/iu', 'zilverkleurige' ),
		array( '/\b(gold|goud|gouden)\b/iu', 'goudkleurige' ),
		array( '/\b(multicolor|multi)\b/iu', 'meerkleurige' ),
	);
	$kinds   = array(
		array( 'slippers', 'slipper' ),
		array( 'sandal', 'slipper' ),
		array( 'sandalen', 'slipper' ),
		array( 'tassen', 'bag' ),
		array( 'bags', 'bag' ),
		array( 'jassen', 'outer' ),
		array( 'mutsen', 'accessory' ),
		array( 'cap', 'accessory' ),
		array( 'accessoires', 'accessory' ),
		array( 'shoes', 'sneaker' ),
		array( 'trainers', 'sneaker' ),
		array( 'loafers', 'sneaker' ),
		array( 'boots', 'sneaker' ),
	);
	// Dutch gender decides the adjective: de sneaker, de tas, but het accessoire.
	$nouns   = array(
		'sneaker'   => array( 'sneaker', false ),
		'slipper'   => array( 'slipper', false ),
		'bag'       => array( 'tas', false ),
		'outer'     => array( 'jas', false ),
		'accessory' => array( 'accessoire', true ),
	);
	$styling = array(
		'sneaker'   => 'Het ingetogen design combineert gemakkelijk met zowel casual als nette outfits.',
		'slipper'   => 'Een comfortabele keuze voor warme dagen en relaxte dagen thuis.',
		'bag'       => 'Ruim genoeg voor dagelijks gebruik en afgestemd op een verzorgde look.',
		'outer'     => 'Een laag die je outfit afmaakt, zowel over een trui als over een shirt.',
		'accessory' => 'Een subtiele toevoeging die je look afmaakt.',
	);

	$slugs = array_map( static fn( $c ) => mb_strtolower( (string) ( $c['slug'] ?? '' ) ), (array) ( $product['categories'] ?? array() ) );
	$kind  = null;
	foreach ( $kinds as list( $needle, $k ) ) {
		foreach ( $slugs as $s ) {
			if ( str_contains( $s, $needle ) ) {
				$kind = $k;
				break 2;
			}
		}
	}
	if ( null === $kind ) {
		return null;
	}

	$name   = dsb_decode( (string) ( $product['name'] ?? '' ) );
	$colour = null;
	foreach ( $colours as list( $re, $word ) ) {
		if ( preg_match( $re, $name ) ) {
			$colour = $word;
			break;
		}
	}
	$brand = dsb_brand_label( $product );

	list( $word, $neuter ) = $nouns[ $kind ];
	$parts                 = array( $neuter ? 'Een veelzijdig' : 'Een veelzijdige', $word );
	if ( '' !== $brand ) {
		$parts[] = 'van ' . $brand;
	}
	if ( $colour ) {
		// "crèmekleurige kleurstelling" reads like a stutter.
		$parts[] = str_ends_with( $colour, 'kleurige' ) ? 'in een ' . $colour . ' uitvoering' : 'in een ' . $colour . ' kleurstelling';
	}
	return implode( ' ', $parts ) . '. ' . $styling[ $kind ];
}

/* ------------------------------------------------------------------------
 * Rails (page.tsx: getSameBrand, getComplementary)
 * --------------------------------------------------------------------- */

const DSB_PDP_NON_FOOTWEAR = array( 'tassen', 'dames-tassen', 'jassen', 'bodywarmers', 'essentials-fog', 'mutsen', 'cap', 'accessoires' );
const DSB_PDP_FOOTWEAR     = array( 'men-shoes', 'women-shoes', 'men-slippers-sandals', 'women-slippers-sandals', 'loafers' );

function dsb_pdp_category_slugs( array $product ): array {
	return array_values( array_map( static fn( $c ) => (string) ( $c['slug'] ?? '' ), (array) ( $product['categories'] ?? array() ) ) );
}

function dsb_pdp_is_footwear( array $product ): bool {
	foreach ( dsb_pdp_category_slugs( $product ) as $slug ) {
		if ( in_array( $slug, DSB_PDP_FOOTWEAR, true ) || str_contains( $slug, 'shoes' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Keeps a rail inside the visitor's department: a product filed only under
 * heren keeps damesproducten out of its rails and the other way round.
 */
function dsb_pdp_gender_filter( array $product ): callable {
	$genders = dsb_pdp_product_genders( dsb_pdp_category_slugs( $product ) );
	if ( 1 !== count( $genders ) ) {
		return static fn( array $p ): bool => true;
	}
	$only = $genders[0];
	return static fn( array $p ): bool => dsb_product_in_gender( dsb_pdp_category_slugs( $p ), $only );
}

/** Products from the same house, which is what someone browses next. */
function dsb_pdp_same_brand( array $product ): array {
	$brand = dsb_brand_ref( $product );
	if ( ! $brand || '' === $brand['slug'] ) {
		return array();
	}
	$keep = dsb_pdp_gender_filter( $product );
	$out  = array();
	foreach ( dsb_products(
		array(
			'brand'    => $brand['slug'],
			'per_page' => 30,
		)
	) as $p ) {
		if ( (int) ( $p['id'] ?? 0 ) !== (int) $product['id'] && $keep( $p ) ) {
			$out[] = $p;
		}
	}
	return array_slice( $out, 0, 16 );
}

/**
 * Cross-sell across departments, in the visitor's own department: a bag or a
 * jacket next to sneakers, sneakers next to a bag. Round-robin so one big
 * department does not fill the whole rail; nothing when there is nothing.
 */
function dsb_pdp_complementary( array $product ): array {
	$want  = ! dsb_pdp_is_footwear( $product );
	$keep  = dsb_pdp_gender_filter( $product );
	$pools = array();
	foreach ( $want ? array_slice( DSB_PDP_FOOTWEAR, 0, 2 ) : DSB_PDP_NON_FOOTWEAR as $slug ) {
		$pools[] = dsb_products(
			array(
				'category' => $slug,
				'per_page' => 12,
			)
		);
	}
	$seen = array( (int) $product['id'] => true );
	$out  = array();
	for ( $i = 0; $i < 12; $i++ ) {
		foreach ( $pools as $pool ) {
			$p  = $pool[ $i ] ?? null;
			$id = (int) ( $p['id'] ?? 0 );
			if ( ! $p || isset( $seen[ $id ] ) || ! $keep( $p ) ) {
				continue;
			}
			$seen[ $id ] = true;
			$out[]       = $p;
		}
	}
	return array_slice( $out, 0, 16 );
}

/* ------------------------------------------------------------------------
 * The buy column (ProductPageClient)
 * --------------------------------------------------------------------- */

/** Everything the buy column renders from, computed once per request. */
function dsb_pdp_context( array $product ): array {
	$variations = dsb_variations( $product );
	$slugs      = dsb_pdp_category_slugs( $product );

	$names = array_map( 'dsb_variation_size', $variations );
	foreach ( (array) ( $product['attributes'] ?? array() ) as $a ) {
		if ( ! empty( $a['has_variations'] ) ) {
			foreach ( (array) ( $a['terms'] ?? array() ) as $t ) {
				$names[] = (string) ( $t['name'] ?? '' );
			}
			break;
		}
	}
	$set = dsb_pdp_choose_size_set( $slugs, $names );
	/* A simple product is sold as one item: there is no variation to carry a
	   size into the cart, whatever attribute terms it lists. The demo built a
	   ladder from such terms and showed an in-stock hat as sold out in every
	   size; the shop says it is in stock, so it is sold as one item here. */
	$sizes = 'simple' === ( $product['type'] ?? '' )
		? array()
		: dsb_size_options( $product, $variations, isset( $set['sizes'] ) ? array_map( 'strval', (array) $set['sizes'] ) : null );

	$plan    = dsb_pdp_delivery_plan();
	$windows = array();
	foreach ( $sizes as $s ) {
		if ( 'preorder' !== $s['status'] || empty( $s['lead_time'] ) ) {
			continue;
		}
		$key = $s['lead_time']['min'] . '-' . $s['lead_time']['max'];
		if ( ! isset( $windows[ $key ] ) ) {
			$windows[ $key ] = dsb_pdp_preorder_plan( $s['lead_time'] )['label'];
		}
	}

	$ext       = dsb_ext( $product );
	$unit      = (int) ( $product['prices']['currency_minor_unit'] ?? 2 );
	$reference = $ext && $ext['reference_price'] && ! empty( $product['on_sale'] ) ? dsb_format_minor( $ext['reference_price'], $unit ) : null;
	$brand_ref = dsb_brand_ref( $product );

	$orderable = array_values( array_filter( $sizes, static fn( $s ) => 'sold_out' !== $s['status'] ) );
	// One orderable size and nothing else: choosing it is not a decision.
	$selected = 1 === count( $sizes ) && 1 === count( $orderable ) ? $sizes[0]['name'] : null;

	return array(
		'product'    => $product,
		'name'       => dsb_clean_name( (string) ( $product['name'] ?? '' ) ),
		'brand'      => dsb_brand_label( $product ),
		'brand_href' => $brand_ref && '' !== $brand_ref['slug'] ? dsb_brand_url( $brand_ref['slug'] ) : null,
		'price'      => dsb_price( $product ),
		'no_price'   => dsb_is_priceless( $product ),
		'reference'  => $reference,
		'rating'     => dsb_rating( $product ),
		'sizes'      => $sizes,
		'selected'   => $selected,
		'plan'       => $plan,
		'windows'    => $windows,
	);
}

/**
 * The derived state of the buy column for a selection — the same rules the
 * client applies after every click (ProductPageClient), so the first paint
 * and the script agree.
 */
function dsb_pdp_state( array $ctx, ?string $selected_name ): array {
	$sizes      = $ctx['sizes'];
	$in_stock   = false !== ( $ctx['product']['is_in_stock'] ?? true );
	$needs_size = count( $sizes ) > 0;
	$selected   = null;
	foreach ( $sizes as $s ) {
		if ( $s['name'] === $selected_name ) {
			$selected = $s;
			break;
		}
	}
	$orderable   = array_filter( $sizes, static fn( $s ) => 'sold_out' !== $s['status'] );
	$is_preorder = $selected && 'preorder' === $selected['status'];
	// A product without sizes answers for itself: the demo only ever met
	// variable products, a simple one that is sold out must not be orderable.
	$unavailable = ( $selected && 'sold_out' === $selected['status'] )
		|| ( $needs_size && ! $orderable )
		|| ( ! $needs_size && ! $in_stock );
	$lead_text   = $is_preorder ? dsb_format_lead_time( $selected['lead_time'] ) : '';
	$window      = null;
	if ( $is_preorder && ! empty( $selected['lead_time'] ) ) {
		$window = $ctx['windows'][ $selected['lead_time']['min'] . '-' . $selected['lead_time']['max'] ] ?? null;
	}
	$stock   = $selected && null !== $selected['stock'] ? (int) $selected['stock'] : 9;
	$max_qty = $is_preorder ? 2 : max( 1, min( 9, $stock ) );

	return array(
		'selected'    => $selected,
		'needs_size'  => $needs_size,
		'is_preorder' => $is_preorder,
		'unavailable' => $unavailable,
		'lead_text'   => $lead_text,
		'window'      => $window,
		'max_qty'     => $max_qty,
		'label'       => $is_preorder ? dsb_copy( 'button_preorder' ) : ( $unavailable ? dsb_copy( 'button_unavailable' ) : dsb_copy( 'button_add' ) ),
		'in_stock'    => $in_stock,
	);
}

/** The tone of one size button (SizeSelector). */
function dsb_pdp_size_tone( string $status, bool $selected ): string {
	if ( 'in_stock' === $status ) {
		return $selected ? 'border-foreground bg-foreground text-background' : 'border-[var(--color-border-custom)] bg-background hover:border-foreground';
	}
	if ( 'preorder' === $status ) {
		return $selected
			? 'border-[var(--color-preorder)] bg-[var(--color-preorder)] text-white'
			: 'border-[var(--color-preorder-line)] bg-[var(--color-preorder-bg)] text-[var(--color-preorder)] hover:border-[var(--color-preorder)]';
	}
	return $selected
		? 'border-[var(--color-muted-dark)] bg-[var(--color-surface)] text-[var(--color-muted-dark)]'
		: 'border-[var(--color-border-custom)] bg-[var(--color-bg-off)] text-[var(--color-muted)] hover:border-[var(--color-muted)]';
}

/** The main button's colour for a state (ProductPageClient). */
function dsb_pdp_button_tone( bool $unavailable, bool $is_preorder ): string {
	if ( $unavailable ) {
		return 'cursor-not-allowed bg-[var(--color-surface-2)] text-[var(--color-muted)]';
	}
	return $is_preorder
		? 'bg-[var(--color-preorder)] text-white hover:bg-[var(--color-accent)]'
		: 'bg-foreground text-background hover:bg-[var(--color-accent)]';
}

/**
 * The stock line and the shipping promise under it (BuyStatus), inner HTML.
 * The script renders the same two paragraphs after every size pick.
 */
function dsb_pdp_buy_status_html( array $ctx, array $st ): string {
	$sizes     = $ctx['sizes'];
	$selected  = $st['selected'];
	$any_stock = (bool) array_filter( $sizes, static fn( $s ) => 'in_stock' === $s['status'] ) || ( ! $sizes && $st['in_stock'] );
	$any_pre   = (bool) array_filter( $sizes, static fn( $s ) => 'preorder' === $s['status'] );
	$state     = $selected ? $selected['status'] : ( $any_stock ? 'in_stock' : ( $any_pre ? 'preorder' : 'sold_out' ) );

	$low = null;
	if ( 'in_stock' === $state && $selected && null !== $selected['stock'] && (int) $selected['stock'] <= 2 ) {
		$low = dsb_copy(
			'low_stock',
			array(
				'stock' => (string) (int) $selected['stock'],
				'size'  => $selected['name'],
			)
		);
	}

	if ( 'in_stock' === $state ) {
		$text = $low ? 'text-[var(--color-accent)]' : 'text-[var(--color-success)]';
		$dot  = $low ? 'bg-[var(--color-accent)]' : 'bg-[var(--color-success)]';
	} elseif ( 'preorder' === $state ) {
		$text = 'text-[var(--color-preorder)]';
		$dot  = 'bg-[var(--color-preorder)]';
	} else {
		$text = 'text-muted';
		$dot  = 'bg-[var(--color-muted-dark)]';
	}
	$label = 'in_stock' === $state ? ( $low ?? dsb_copy( 'stock_in' ) ) : ( 'preorder' === $state ? dsb_copy( 'stock_preorder' ) : dsb_copy( 'stock_soldout' ) );

	$h  = '<p class="' . esc_attr( 'flex items-center gap-2 text-[13px] font-semibold ' . $text ) . '"><span aria-hidden="true" class="' . esc_attr( 'h-[7px] w-[7px] flex-shrink-0 rounded-full ' . $dot ) . '"></span>' . esc_html( $label ) . '</p>';
	$h .= '<p class="pl-[15px] text-[12.5px] leading-relaxed text-muted">';
	if ( 'in_stock' === $state ) {
		$h .= '<span class="font-medium text-foreground">' . esc_html( dsb_pdp_ship_line( $ctx['plan'] ) ) . '</span> ' . esc_html( dsb_copy( 'delivery_window' ) );
	} elseif ( 'preorder' === $state ) {
		$h .= esc_html( $selected && '' !== $st['lead_text'] ? dsb_copy( 'preorder_note', array( 'lead_time' => $st['lead_text'] ) ) : dsb_copy( 'preorder_choose' ) );
	} else {
		$ask = dsb_whatsapp_url(
			$selected
				? sprintf( 'Hoi! Komt de %s in maat %s nog terug?', $ctx['name'], $selected['name'] )
				: sprintf( 'Hoi! Komt de %s nog terug?', $ctx['name'] )
		);
		$h  .= esc_html( $selected ? dsb_copy( 'soldout_note' ) : dsb_copy( 'soldout_product' ) ) . ' <a href="' . esc_url( $ask ) . '" target="_blank" rel="noopener noreferrer" class="link-draw font-semibold text-foreground">' . esc_html( dsb_copy( 'soldout_ask' ) ) . ' →</a>';
	}
	return $h . '</p>';
}

/** The timeline's lead sentence (DeliveryTimeline). */
function dsb_pdp_timeline_lead( array $plan, array $st ): string {
	if ( $st['is_preorder'] && '' !== $st['lead_text'] && $st['window'] ) {
		return dsb_copy( 'preorder_note', array( 'lead_time' => $st['lead_text'] ) );
	}
	return dsb_pdp_ship_line( $plan ) . ' ' . dsb_copy( 'delivery_window' );
}

/** A configured sentence with {lead_time} left as a slot the script fills. */
function dsb_pdp_fill_lead_slot_html( string $template, string $lead ): string {
	$token = '%%DSBLEAD%%';
	$text  = esc_html( dsb_fill( $template, array( 'lead_time' => $token ) ) );
	return str_replace( $token, '<span data-pdp-lead>' . esc_html( $lead ) . '</span>', $text );
}

/**
 * Description, Open Graph and the Twitter card as generateMetadata() has
 * Next.js write them — only when no SEO plugin does it already (AIOSEO runs
 * on the shop). The <title> itself is dsb_set_title()'s.
 */
function dsb_pdp_head_meta( array $product ): void {
	if ( defined( 'AIOSEO_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
		return;
	}
	add_action(
		'wp_head',
		static function () use ( $product ) {
			$name  = dsb_decode( (string) ( $product['name'] ?? '' ) );
			$free  = dsb_c( 'commerce.free_shipping' ) ? dsb_copy( 'free_shipping' ) . ' en ' : '';
			$desc  = $name . ' bij DripStoreBro. ' . dsb_copy( 'ship_today' ) . ' ' . $free . dsb_copy( 'returns' ) . '.';
			$image = (string) ( $product['images'][0]['src'] ?? '' );
			$title = $name . ' — DripStoreBro';
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
			printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
			printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
			if ( '' !== $image ) {
				printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
			}
			printf( '<meta name="twitter:card" content="%s">' . "\n", '' !== $image ? 'summary_large_image' : 'summary' );
			printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
			printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $desc ) );
			if ( '' !== $image ) {
				printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image ) );
			}
		},
		2
	);
}
