<?php
/** A product category: the collection view. */
defined( 'ABSPATH' ) || exit;
$dsb_term = get_queried_object();
dsb_view(
	'collection',
	array(
		'kind' => 'category',
		'slug' => $dsb_term instanceof WP_Term ? $dsb_term->slug : '',
	)
);
