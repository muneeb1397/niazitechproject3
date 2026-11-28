<?php
/**
 * Olympia Cleaning theme bootstrap.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OLYMPIA_THEME_VERSION', '1.0.0' );

require_once get_template_directory() . '/inc/helpers.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/contact.php';
require_once get_template_directory() . '/inc/setup.php';

function olympia_theme_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus(
		array(
			'primary' => 'Primary menu',
			'footer'  => 'Footer menu',
		)
	);
}
add_action( 'after_setup_theme', 'olympia_theme_setup' );

function olympia_theme_assets() {
	wp_enqueue_style( 'olympia-theme', get_stylesheet_uri(), array(), OLYMPIA_THEME_VERSION );
	wp_enqueue_script( 'olympia-theme', get_template_directory_uri() . '/assets/theme.js', array(), OLYMPIA_THEME_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'olympia_theme_assets' );

// Keep the front end light: no emoji scripts.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
