<?php
/**
 * [olympia_booking_form] shortcode. The form itself is built by assets/booking.js.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function olympia_booking_form_shortcode() {
	$s = olympia_settings();
	wp_enqueue_style( 'olympia-booking', OLYMPIA_BOOKING_URL . 'assets/booking.css', array(), OLYMPIA_BOOKING_VERSION );
	wp_enqueue_script( 'olympia-booking', OLYMPIA_BOOKING_URL . 'assets/booking.js', array(), OLYMPIA_BOOKING_VERSION, true );

	$services = array();
	foreach ( $s['services'] as $svc ) {
		list( $rate, $estimate ) = olympia_service_rate( $svc, $s );
		$services[]              = array( 'key' => $svc['key'], 'label' => $svc['label'], 'rate' => $rate, 'tbc' => $estimate );
	}
	$extras = array();
	foreach ( $s['extras'] as $x ) {
		$extras[] = array( 'key' => $x['key'], 'label' => $x['label'], 'price' => olympia_parse_price( $x['price'] ) );
	}
	// Preselect the service from ?service=<key> (theme service cards link here).
	$preselect = isset( $_GET['service'] ) ? sanitize_title( wp_unslash( $_GET['service'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! in_array( $preselect, wp_list_pluck( $services, 'key' ), true ) ) {
		$preselect = '';
	}
	$freqs = array();
	foreach ( olympia_frequencies() as $k => $label ) {
		$freqs[] = array( 'key' => $k, 'label' => $label );
	}
	wp_localize_script(
		'olympia-booking',
		'OlympiaBooking',
		array(
			'api'        => esc_url_raw( rest_url( 'olympia/v1/' ) ),
			'services'   => $services,
			'preselect'  => $preselect,
			'extras'     => $extras,
			'frequencies' => $freqs,
			'minHours'   => (float) $s['min_hours'],
			'maxHours'   => (float) $s['max_hours'],
			'currency'   => $s['currency'],
			'slots'      => olympia_parse_slots( $s['slots'] ),
			'phone'      => $s['business_phone'],
			'stripe'     => olympia_stripe_active( $s ),
			'paidRef'    => isset( $_GET['olympia_paid'] ) ? sanitize_text_field( wp_unslash( $_GET['olympia_paid'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		)
	);
	return '<div id="olympia-booking-app" class="olympia-booking"><noscript><p>Please enable JavaScript to use the booking form, or call us on ' . esc_html( $s['business_phone'] ) . '.</p></noscript></div>';
}
add_shortcode( 'olympia_booking_form', 'olympia_booking_form_shortcode' );
