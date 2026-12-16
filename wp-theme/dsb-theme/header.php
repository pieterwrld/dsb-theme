<?php
/**
 * The document head and everything above the page content: the announcement
 * bar and the site header (parts/announcement-bar.php, parts/header.php).
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?> class="antialiased">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'dsb-theme flex min-h-screen flex-col bg-white text-[#0a0a0a]' ); ?>>
<?php wp_body_open(); ?>
<a class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[200] focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:text-[13px] focus:font-semibold" href="#main">Naar de inhoud</a>
<?php
get_template_part( 'parts/announcement-bar' );
get_template_part( 'parts/header' );
?>
<main id="main" class="flex-1">
