<?php
/**
 * The homepage (src/app/page.tsx): the sections the owner switched on, in
 * the order he set (store settings → Homepage). The data for all of them is
 * fetched first, so the header goes out with nothing left to wait for.
 */

defined( 'ABSPATH' ) || exit;

$dsb_home = dsb_home_data();

get_header();

foreach ( $dsb_home['order'] as $dsb_section ) {
	dsb_home_section( $dsb_section, $dsb_home );
}

get_footer();
