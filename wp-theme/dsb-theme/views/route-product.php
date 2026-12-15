<?php
/** /product/<slug>/ against a remote catalogue (local development only). */
defined( 'ABSPATH' ) || exit;
dsb_view( 'product', array( 'slug' => sanitize_title( (string) get_query_var( 'dsb_slug' ) ) ) );
