<?php
/**
 * Payment abstraction. Stripe is isolated here and only used when the flag is ON.
 * No SDK: Stripe's REST API is called with wp_remote_post.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Seconds an unpaid Stripe booking holds its slot. */
if ( ! defined( 'OLYMPIA_STRIPE_HOLD' ) ) {
	define( 'OLYMPIA_STRIPE_HOLD', 1800 );
}

function olympia_stripe_active( $s ) {
	return ! empty( $s['stripe_enabled'] ) && '' !== trim( (string) $s['stripe_secret'] );
}

/**
 * Prepare payment for a new booking.
 * Returns array( method, payment_status, checkout_url|null, error|null ).
 * OFF: 'pay_after' (no network call). ON: creates a Stripe Checkout Session.
 */
function olympia_payment_start( $b, $s ) {
	if ( ! olympia_stripe_active( $s ) ) {
		return array( 'method' => 'pay_after', 'status' => 'pay_after', 'checkout_url' => null, 'error' => null );
	}
	$res = olympia_stripe_create_session( $b, $s );
	if ( is_wp_error( $res ) ) {
		return array( 'method' => 'pay_after', 'status' => 'pay_after', 'checkout_url' => null, 'error' => $res->get_error_message() );
	}
	return array( 'method' => 'stripe', 'status' => 'unpaid', 'checkout_url' => $res['url'], 'session' => $res['id'], 'error' => null );
}

/** URL of the page holding the booking form shortcode. Filter olympia_booking_page_url overrides it. */
function olympia_booking_page_url() {
	$url = get_transient( 'olympia_booking_page_url' );
	if ( ! $url ) {
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				's'              => '[olympia_booking_form',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$url = $pages ? get_permalink( $pages[0] ) : home_url( '/book/' );
		set_transient( 'olympia_booking_page_url', $url, HOUR_IN_SECONDS );
	}
	return apply_filters( 'olympia_booking_page_url', $url );
}
add_action( 'save_post_page', function () { delete_transient( 'olympia_booking_page_url' ); } );

function olympia_stripe_create_session( $b, $s ) {
	$base = olympia_booking_page_url();
	$body = array(
		'mode'                 => 'payment',
		'success_url'          => add_query_arg( 'olympia_paid', $b['reference'], $base ),
		'cancel_url'           => add_query_arg( 'olympia_cancelled', $b['reference'], $base ),
		'client_reference_id'  => $b['reference'],
		'expires_at'           => time() + OLYMPIA_STRIPE_HOLD + 60, // Stripe minimum is 30 minutes.
		'customer_email'       => $b['email'],
		'metadata'             => array( 'booking_id' => (string) $b['id'], 'reference' => $b['reference'] ),
		'line_items'           => array(
			array(
				'quantity'   => 1,
				'price_data' => array(
					'currency'     => strtolower( $s['currency'] ),
					'unit_amount'  => (int) round( $b['total'] * 100 ),
					'product_data' => array( 'name' => $b['service_label'] . ' (' . $b['hours'] . ' hours)' ),
				),
			),
		),
	);
	$resp = wp_remote_post(
		'https://api.stripe.com/v1/checkout/sessions',
		array(
			'timeout' => 20,
			'headers' => array( 'Authorization' => 'Bearer ' . $s['stripe_secret'] ),
			'body'    => $body, // WordPress encodes nested arrays as bracketed form fields, as Stripe expects.
		)
	);
	if ( is_wp_error( $resp ) ) {
		return $resp;
	}
	$code = wp_remote_retrieve_response_code( $resp );
	$data = json_decode( wp_remote_retrieve_body( $resp ), true );
	if ( 200 !== $code || empty( $data['url'] ) || empty( $data['id'] ) ) {
		$msg = isset( $data['error']['message'] ) ? $data['error']['message'] : 'Stripe error ' . $code;
		return new WP_Error( 'olympia_stripe', $msg );
	}
	return array( 'id' => $data['id'], 'url' => $data['url'] );
}

/** Verify the Stripe-Signature header (HMAC SHA256, 5 minute tolerance). */
function olympia_stripe_verify( $payload, $header, $secret, $now = null ) {
	if ( '' === $secret || '' === $header ) {
		return false;
	}
	$now = $now ? $now : time();
	$t   = '';
	$sigs = array();
	foreach ( explode( ',', $header ) as $part ) {
		$kv = explode( '=', trim( $part ), 2 );
		if ( 2 !== count( $kv ) ) {
			continue;
		}
		if ( 't' === $kv[0] ) {
			$t = $kv[1];
		} elseif ( 'v1' === $kv[0] ) {
			$sigs[] = $kv[1];
		}
	}
	if ( '' === $t || ! $sigs || abs( $now - (int) $t ) > 300 ) {
		return false;
	}
	$expected = hash_hmac( 'sha256', $t . '.' . $payload, $secret );
	foreach ( $sigs as $sig ) {
		if ( hash_equals( $expected, $sig ) ) {
			return true;
		}
	}
	return false;
}

function olympia_stripe_webhook( WP_REST_Request $req ) {
	$s = olympia_settings();
	if ( ! olympia_stripe_verify( $req->get_body(), (string) $req->get_header( 'stripe-signature' ), (string) $s['stripe_webhook_secret'] ) ) {
		return new WP_REST_Response( array( 'error' => 'bad signature' ), 400 );
	}
	$event = json_decode( $req->get_body(), true );
	if ( isset( $event['type'] ) && 'checkout.session.completed' === $event['type'] ) {
		$obj = isset( $event['data']['object'] ) ? $event['data']['object'] : array();
		$id  = isset( $obj['metadata']['booking_id'] ) ? (int) $obj['metadata']['booking_id'] : 0;
		$b   = $id ? olympia_get_booking( $id ) : null;
		if ( $b && ( ! isset( $obj['payment_status'] ) || 'paid' === $obj['payment_status'] ) ) {
			olympia_update_booking( $id, array( 'payment_status' => 'paid', 'status' => 'cancelled' === $b['status'] ? 'cancelled' : 'confirmed' ) );
			if ( 'cancelled' !== $b['status'] ) {
				olympia_send_confirmed_email( olympia_get_booking( $id ) );
			} else {
				$s2 = olympia_settings();
				wp_mail( $s2['owner_email'], 'Payment received on cancelled booking ' . $b['reference'], 'A Stripe payment arrived for cancelled booking ' . $b['reference'] . '. Please check and refund in Stripe if needed.', olympia_mail_headers( $s2 ) );
			}
		}
	}
	if ( isset( $event['type'] ) && 'checkout.session.expired' === $event['type'] ) {
		$obj = isset( $event['data']['object'] ) ? $event['data']['object'] : array();
		$id  = isset( $obj['metadata']['booking_id'] ) ? (int) $obj['metadata']['booking_id'] : 0;
		$b   = $id ? olympia_get_booking( $id ) : null;
		if ( $b && 'stripe' === $b['payment_method'] && 'unpaid' === $b['payment_status'] && 'pending' === $b['status'] ) {
			olympia_update_booking( $id, array( 'status' => 'cancelled' ) );
			olympia_send_expired_email( olympia_get_booking( $id ) );
		}
	}
	return new WP_REST_Response( array( 'received' => true ), 200 );
}
