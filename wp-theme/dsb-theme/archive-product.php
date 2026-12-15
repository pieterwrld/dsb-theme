<?php
/** The shop page (/shop/): every product, in the collection view. */
defined( 'ABSPATH' ) || exit;
dsb_view(
	'collection',
	array(
		'kind' => 'shop',
		'slug' => '',
	)
);
