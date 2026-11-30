<?php
/**
 * REST API, namespace olympia/v1: nonce, availability, check-area, create-booking, stripe-webhook.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'rest_api_init',
	function () {
		$ns = 'olympia/v1';
		register_rest_route( $ns, '/nonce', array( 'methods' => 'GET', 'callback' => 'olympia_rest_nonce', 'permission_callback' => '__return_true' ) );
		register_rest_route( $ns, '/check-area', array( 'methods' => 'GET', 'callback' => 'olympia_rest_check_area', 'permission_callback' => '__return_true' ) );
		register_rest_route( $ns, '/availability', array( 'methods' => 'GET', 'callback' => 'olympia_rest_availability', 'permission_callback' => '__return_true' ) );
		register_rest_route( $ns, '/create-booking', array( 'methods' => 'POST', 'callback' => 'olympia_rest_create_booking', 'permission_callback' => '__return_true' ) );
		register_rest_route( $ns, '/stripe-webhook', array( 'methods' => 'POST', 'callback' => 'olympia_stripe_webhook', 'permission_callback' => '__return_true' ) );
	}
);

function olympia_rest_headers( $resp ) {
	$resp->header( 'Cache-Control', 'no-store' );
	return $resp;
}

/** Fetched by the form at load time so full page caching cannot serve a stale nonce. */
function olympia_rest_nonce() {
	return olympia_rest_headers( new WP_REST_Response( array( 'nonce' => wp_create_nonce( 'olympia_booking' ) ) ) );
}

function olympia_rest_check_area( WP_REST_Request $req ) {
	$r = olympia_check_area( sanitize_text_field( (string) $req->get_param( 'q' ) ) );
	$resp = array( 'ok' => $r['ok'], 'postcode' => $r['postcode'], 'suburb' => $r['suburb'] );
	if ( ! $r['ok'] ) {
		$resp['message'] = olympia_out_of_area_message( olympia_settings() );
	}
	return olympia_rest_headers( new WP_REST_Response( $resp ) );
}

function olympia_rest_availability( WP_REST_Request $req ) {
	$s    = olympia_settings();
	$date = (string) $req->get_param( 'date' );
	if ( '' !== $date ) {
		$problem = olympia_date_problem( $date, $s, olympia_blocked_dates(), olympia_today() );
		if ( $problem ) {
			return olympia_rest_headers( new WP_REST_Response( array( 'date' => $date, 'available' => false, 'message' => $problem, 'slots' => array() ) ) );
		}
		return olympia_rest_headers( new WP_REST_Response( array( 'date' => $date, 'available' => true, 'slots' => olympia_slots_for_date( $date, $s ) ) ) );
	}
	return olympia_rest_headers(
		new WP_REST_Response(
			array(
				'today'       => olympia_today(),
				'days'        => (int) $s['max_days_ahead'],
				'unavailable' => olympia_unavailable_dates( $s ),
			)
		)
	);
}

function olympia_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	// Behind a trusted proxy or CDN, REMOTE_ADDR is the proxy. Enable with:
	// add_filter( 'olympia_trusted_ip_header', fn() => 'HTTP_X_FORWARDED_FOR' );
	$header = apply_filters( 'olympia_trusted_ip_header', '' );
	if ( $header && ! empty( $_SERVER[ $header ] ) ) {
		$first = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) )[0] );
		if ( filter_var( $first, FILTER_VALIDATE_IP ) ) {
			return $first;
		}
	}
	return $ip;
}

/** Returns true when the client is over the limit. Filter olympia_rate_limit: array( max, window seconds ). */
function olympia_rate_limited() {
	list( $max, $window ) = apply_filters( 'olympia_rate_limit', array( 10, 600 ) );
	$key   = 'olympia_rl_' . md5( olympia_client_ip() );
	$count = (int) get_transient( $key );
	if ( $count >= $max ) {
		return true;
	}
	set_transient( $key, $count + 1, $window );
	return false;
}

function olympia_err( $code, $message, $status = 400 ) {
	return new WP_Error( $code, $message, array( 'status' => $status ) );
}

function olympia_rest_create_booking( WP_REST_Request $req ) {
	$p = $req->get_json_params();
	$p = is_array( $p ) ? $p : $req->get_body_params();

	if ( empty( $p['nonce'] ) || ! wp_verify_nonce( (string) $p['nonce'], 'olympia_booking' ) ) {
		return olympia_err( 'olympia_nonce', 'Your session expired. Please reload the page and try again.', 403 );
	}
	// Honeypot: bots fill the hidden field. Pretend success.
	if ( ! empty( $p['website'] ) ) {
		return new WP_REST_Response( array( 'success' => true, 'reference' => 'OLY-00000' ) );
	}
	if ( olympia_rate_limited() ) {
		return olympia_err( 'olympia_rate', 'Too many requests. Please wait a few minutes or call us.', 429 );
	}

	$s    = olympia_settings();
	$text = function ( $k, $max = 200 ) use ( $p ) {
		return isset( $p[ $k ] ) && is_scalar( $p[ $k ] ) ? mb_substr( sanitize_text_field( (string) $p[ $k ] ), 0, $max ) : '';
	};
	$area_input = $text( 'postcode', 100 );
	if ( '' === $area_input ) {
		$area_input = $text( 'suburb', 100 );
	}
	$area = olympia_check_area( $text( 'suburb', 100 ) . ' ' . $text( 'postcode', 10 ) );
	if ( ! $area['ok'] ) {
		$area = olympia_check_area( $area_input );
	}
	if ( ! $area['ok'] ) {
		return olympia_err( 'olympia_area', olympia_out_of_area_message( $s ) );
	}

	$extras_in = isset( $p['extras'] ) && is_array( $p['extras'] ) ? array_map( 'sanitize_key', array_map( 'strval', $p['extras'] ) ) : array();
	$price     = olympia_calculate_price( $text( 'service', 60 ), isset( $p['hours'] ) ? $p['hours'] : '', $extras_in, $s );
	if ( is_wp_error( $price ) ) {
		return $price;
	}
	if ( ! isset( $p['price'] ) || ! is_numeric( $p['price'] ) || abs( (float) $p['price'] - $price['total'] ) > 0.009 ) {
		return olympia_err( 'olympia_price', 'The price has changed. Please review the summary and try again.' );
	}

	$freq = $text( 'frequency', 20 );
	if ( ! isset( olympia_frequencies()[ $freq ] ) ) {
		return olympia_err( 'olympia_frequency', 'Please choose how often you would like a clean.' );
	}

	$date    = $text( 'date', 10 );
	$slot    = $text( 'slot', 5 );
	$problem = olympia_date_problem( $date, $s, olympia_blocked_dates(), olympia_today() );
	if ( $problem ) {
		return olympia_err( 'olympia_date', $problem );
	}
	if ( ! in_array( $slot, olympia_parse_slots( $s['slots'] ), true ) ) {
		return olympia_err( 'olympia_slot', 'Please choose a time.' );
	}
	$name    = $text( 'name', 100 );
	$phone   = $text( 'phone', 30 );
	$email   = isset( $p['email'] ) && is_scalar( $p['email'] ) ? sanitize_email( (string) $p['email'] ) : '';
	$address = $text( 'address', 200 );
	if ( '' === $name || strlen( preg_replace( '/\D/', '', $phone ) ) < 8 || ! is_email( $email ) || '' === $address ) {
		return olympia_err( 'olympia_contact', 'Please enter your name, phone, a valid email and your address.' );
	}

	// Serialise the capacity check and insert for this slot so concurrent requests cannot both take it.
	$lock = olympia_slot_lock( $date, $slot );
	if ( olympia_slot_count( $date, $slot ) >= (int) $s['slot_capacity'] ) {
		olympia_slot_unlock( $lock );
		return olympia_err( 'olympia_slot_full', 'Sorry, that time was just taken. Please choose another.', 409 );
	}

	$data = array(
		'service'        => $price['service'],
		'service_label'  => $price['service_label'],
		'hours'          => $price['hours'],
		'rate'           => $price['rate'],
		'base'           => $price['base'],
		'extras_total'   => $price['extras_total'],
		'extras'         => $price['extras'],
		'tbc'            => $price['tbc'],
		'total'          => $price['total'],
		'frequency'      => $freq,
		'postcode'       => $area['postcode'],
		'suburb'         => $area['suburb'],
		'date'           => $date,
		'slot'           => $slot,
		'name'           => $name,
		'phone'          => $phone,
		'email'          => $email,
		'address'        => $address,
		'notes'          => isset( $p['notes'] ) && is_scalar( $p['notes'] ) ? mb_substr( sanitize_textarea_field( (string) $p['notes'] ), 0, 1000 ) : '',
		'pets'           => $text( 'pets', 200 ),
		'access'         => $text( 'access', 200 ),
		'parking'        => $text( 'parking', 200 ),
		'payment_method' => 'pay_after',
		'payment_status' => 'pay_after',
	);
	$id = olympia_insert_booking( $data );
	if ( is_wp_error( $id ) ) {
		olympia_slot_unlock( $lock );
		return olympia_err( 'olympia_save', 'Sorry, we could not save your booking. Please call us.', 500 );
	}
	// Re-check after insert: concurrent requests can both pass the earlier check.
	// The earliest bookings (lowest IDs) keep the slot; later ones are removed.
	$held = olympia_slot_ids( $date, $slot );
	olympia_slot_unlock( $lock );
	if ( array_search( $id, $held, true ) >= (int) $s['slot_capacity'] ) {
		wp_delete_post( $id, true );
		return olympia_err( 'olympia_slot_full', 'Sorry, that time was just taken. Please choose another.', 409 );
	}
	$b = olympia_get_booking( $id );

	$pay = olympia_payment_start( $b, $s );
	olympia_update_booking(
		$id,
		array(
			'payment_method' => $pay['method'],
			'payment_status' => $pay['status'],
			'stripe_session' => isset( $pay['session'] ) ? $pay['session'] : '',
		)
	);
	$b = olympia_get_booking( $id );

	olympia_send_customer_email( $b );
	olympia_send_owner_email( $b );

	return olympia_rest_headers(
		new WP_REST_Response(
			array(
				'success'      => true,
				'id'           => $id,
				'reference'    => $b['reference'],
				'total'        => $b['total'],
				'tbc'          => $b['tbc'],
				'checkout_url' => $pay['checkout_url'],
				'payment_note' => $pay['error'],
			),
			201
		)
	);
}
