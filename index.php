<?php
/**
 * The main template file
 * WordPress requires this file to exist.
 * The actual home page uses page-home.php template.
 */

// Redirect to home if accessed directly
if ( ! is_front_page() ) {
    wp_redirect( home_url( '/' ) );
    exit;
}

get_header();
get_footer();
