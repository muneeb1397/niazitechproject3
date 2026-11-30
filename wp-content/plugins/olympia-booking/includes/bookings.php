<?php
/**
 * Booking storage: custom post type `olympia_booking`, data in post meta.
 * Status (pending, confirmed, cancelled, completed) lives in _olympia_status.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function olympia_statuses() {
	return array(
		'pending'   => 'Pending',
		'confirmed' => 'Confirmed',
		'cancelled' => 'Cancelled',
		'completed' => 'Completed',
	);
}

function olympia_register_cpt() {
	register_post_type(
		'olympia_booking',
		array(
			'labels'              => array( 'name' => 'Bookings', 'singular_name' => 'Booking' ),
			'public'              => false,
			'show_ui'             => false,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'supports'            => array( 'title' ),
			'rewrite'             => false,
			'capability_type'     => 'post',
		)
	);
}
add_action( 'init', 'olympia_register_cpt' );

function olympia_booking_fields() {
	return array( 'status', 'service', 'service_label', 'hours', 'rate', 'base', 'extras_total', 'extras', 'tbc', 'total', 'frequency', 'postcode', 'suburb', 'date', 'slot', 'name', 'phone', 'email', 'address', 'notes', 'pets', 'access', 'parking', 'payment_method', 'payment_status', 'stripe_session', 'admin_notes' );
}

/** Create a booking. $d holds the validated values. Returns post ID or WP_Error. */
function olympia_insert_booking( $d ) {
	$id = wp_insert_post(
		array(
			'post_type'   => 'olympia_booking',
			'post_status' => 'publish',
			'post_title'  => 'Booking',
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$d['status'] = 'pending';
	foreach ( olympia_booking_fields() as $f ) {
		if ( isset( $d[ $f ] ) ) {
			update_post_meta( $id, '_olympia_' . $f, $d[ $f ] );
		}
	}
	wp_update_post( array( 'ID' => $id, 'post_title' => olympia_reference( $id ) ) );
	return (int) $id;
}

function olympia_reference( $id ) {
	return 'OLY-' . str_pad( (string) (int) $id, 5, '0', STR_PAD_LEFT );
}

/** Load a booking as a flat array, or null. */
function olympia_get_booking( $id ) {
	$post = get_post( (int) $id );
	if ( ! $post || 'olympia_booking' !== $post->post_type ) {
		return null;
	}
	$b = array( 'id' => (int) $post->ID, 'reference' => olympia_reference( $post->ID ), 'created' => $post->post_date );
	foreach ( olympia_booking_fields() as $f ) {
		$b[ $f ] = get_post_meta( $post->ID, '_olympia_' . $f, true );
	}
	foreach ( array( 'hours', 'rate', 'base', 'extras_total', 'total' ) as $n ) {
		$b[ $n ] = (float) $b[ $n ];
	}
	$b['extras'] = is_array( $b['extras'] ) ? $b['extras'] : array();
	$b['tbc']    = is_array( $b['tbc'] ) ? $b['tbc'] : array();
	return $b;
}

function olympia_update_booking( $id, $fields ) {
	foreach ( $fields as $k => $v ) {
		if ( in_array( $k, olympia_booking_fields(), true ) ) {
			update_post_meta( (int) $id, '_olympia_' . $k, $v );
		}
	}
}

/**
 * IDs (ascending) of bookings holding a date and slot. Unpaid Stripe bookings
 * stop holding the slot after OLYMPIA_STRIPE_HOLD seconds.
 */
function olympia_slot_ids( $date, $slot ) {
	$q = new WP_Query(
		array(
			'post_type'      => 'olympia_booking',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'meta_query'     => array(
				'relation' => 'AND',
				array( 'key' => '_olympia_date', 'value' => $date ),
				array( 'key' => '_olympia_slot', 'value' => $slot ),
				array( 'key' => '_olympia_status', 'value' => array( 'pending', 'confirmed', 'completed' ), 'compare' => 'IN' ),
			),
		)
	);
	$ids = array();
	foreach ( $q->posts as $pid ) {
		if ( 'stripe' === get_post_meta( $pid, '_olympia_payment_method', true )
			&& 'unpaid' === get_post_meta( $pid, '_olympia_payment_status', true )
			&& time() - get_post_time( 'U', true, $pid ) > OLYMPIA_STRIPE_HOLD + 120 ) {
			continue;
		}
		$ids[] = (int) $pid;
	}
	sort( $ids );
	return $ids;
}

/**
 * Short-lived lock for one date and slot. add_option is atomic (unique option_name), so only one
 * request holds it. Waits up to about 5 seconds, then proceeds anyway (the post-insert recheck
 * in create-booking still protects capacity). Stale locks expire after 30 seconds.
 */
function olympia_slot_lock( $date, $slot ) {
	$name = 'olympia_lock_' . md5( $date . '|' . $slot );
	for ( $i = 0; $i < 50; $i++ ) {
		if ( add_option( $name, time(), '', 'no' ) ) {
			return $name;
		}
		wp_cache_delete( $name, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		wp_cache_delete( 'alloptions', 'options' );
		$t = (int) get_option( $name, 0 );
		if ( $t && time() - $t > 30 ) {
			delete_option( $name );
		}
		usleep( 100000 );
	}
	return '';
}

function olympia_slot_unlock( $name ) {
	if ( $name ) {
		delete_option( $name );
	}
}

/** Number of bookings holding a date and slot. */
function olympia_slot_count( $date, $slot ) {
	return count( olympia_slot_ids( $date, $slot ) );
}

/** Slots for a date with availability: array of array( time, available ). */
function olympia_slots_for_date( $date, $settings = null ) {
	$settings = $settings ? $settings : olympia_settings();
	$out      = array();
	foreach ( olympia_parse_slots( $settings['slots'] ) as $slot ) {
		$out[] = array(
			'time'      => $slot,
			'available' => olympia_slot_count( $date, $slot ) < (int) $settings['slot_capacity'],
		);
	}
	return $out;
}

/** Dates in the booking window that cannot be booked at all. */
function olympia_unavailable_dates( $settings = null ) {
	$settings = $settings ? $settings : olympia_settings();
	$blocked  = olympia_blocked_dates();
	$today    = olympia_today();
	$out      = array();
	$days     = (int) $settings['max_days_ahead'];
	for ( $i = 0; $i <= $days; $i++ ) {
		$date = gmdate( 'Y-m-d', strtotime( $today . ' +' . $i . ' days' ) );
		if ( olympia_date_problem( $date, $settings, $blocked, $today ) ) {
			$out[] = $date;
			continue;
		}
		$any = false;
		foreach ( olympia_slots_for_date( $date, $settings ) as $sl ) {
			if ( $sl['available'] ) {
				$any = true;
				break;
			}
		}
		if ( ! $any ) {
			$out[] = $date;
		}
	}
	return $out;
}
