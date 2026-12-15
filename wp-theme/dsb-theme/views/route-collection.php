<?php
/** /collectie/<slug>/ (and, against a remote catalogue, categories and brands). */
defined( 'ABSPATH' ) || exit;
dsb_view(
	'collection',
	array(
		'kind' => sanitize_key( (string) get_query_var( 'dsb_kind' ) ),
		'slug' => sanitize_title( (string) get_query_var( 'dsb_slug' ) ),
	)
);
