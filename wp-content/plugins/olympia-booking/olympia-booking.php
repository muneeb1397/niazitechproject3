<?php
/**
 * Plugin Name: Olympia Booking
 * Description: Online booking form for Olympia Cleaning: live hours x rate pricing, Greater Melbourne area check, availability, emails, optional Stripe.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Author: Olympia Cleaning
 * License: GPL-2.0-or-later
 * Text Domain: olympia-booking
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OLYMPIA_BOOKING_VERSION', '1.0.0' );
define( 'OLYMPIA_BOOKING_DIR', plugin_dir_path( __FILE__ ) );
define( 'OLYMPIA_BOOKING_URL', plugin_dir_url( __FILE__ ) );

require_once OLYMPIA_BOOKING_DIR . 'includes/logic.php';
require_once OLYMPIA_BOOKING_DIR . 'includes/settings.php';
require_once OLYMPIA_BOOKING_DIR . 'includes/bookings.php';
require_once OLYMPIA_BOOKING_DIR . 'includes/emails.php';
require_once OLYMPIA_BOOKING_DIR . 'includes/payment.php';
require_once OLYMPIA_BOOKING_DIR . 'includes/rest.php';
require_once OLYMPIA_BOOKING_DIR . 'includes/shortcode.php';
if ( is_admin() ) {
	require_once OLYMPIA_BOOKING_DIR . 'includes/admin.php';
}

/** Activation: register the post type and store default settings once. */
register_activation_hook(
	__FILE__,
	function () {
		olympia_register_cpt();
		if ( false === get_option( 'olympia_settings', false ) ) {
			add_option( 'olympia_settings', array(), '', false );
		}
		if ( false === get_option( 'olympia_blocked_dates', false ) ) {
			add_option( 'olympia_blocked_dates', array(), '', false );
		}
		flush_rewrite_rules();
	}
);
