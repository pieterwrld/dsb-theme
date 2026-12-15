<?php
/** A product: the product view, read from the Store API by id. */
defined( 'ABSPATH' ) || exit;
dsb_view( 'product', array( 'id' => get_queried_object_id() ) );
