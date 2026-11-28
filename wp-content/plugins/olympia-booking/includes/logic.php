<?php
/**
 * Pure business logic (pricing, service area, dates). No hooks and no database
 * access, so it can be tested from the CLI (see tests/test-pricing.php).
 * Written for PHP 7.4+ (Hostinger).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Default settings. Every client open question is editable in admin. */
function olympia_defaults() {
	return array(
		'rate'                 => 57,
		'min_hours'            => 2,
		'max_hours'            => 8,
		'currency'             => 'AUD',
		'slots'                => "08:00\n10:00\n12:00\n14:00",
		'open_days'            => array( 1, 2, 3, 4, 5, 6 ),
		'slot_capacity'        => 1,
		'lead_days'            => 1,
		'max_days_ahead'       => 60,
		'stripe_enabled'       => 0,
		'stripe_publishable'   => '',
		'stripe_secret'        => '',
		'stripe_webhook_secret' => '',
		'owner_email'          => '',
		'from_name'            => 'Olympia Cleaning',
		'from_email'           => '',
		'business_phone'       => '0400 000 000',
		'business_email'       => 'hello@example.com.au',
		'business_abn'         => 'ABN 00 000 000 000',
		'whatsapp'             => '0400000000',
		'facebook'             => '',
		'instagram'            => '',
		'send_cancel_email'    => 1,
		'customer_subject'     => 'Your Olympia Cleaning booking {reference}',
		'customer_intro'       => 'Thanks for booking with Olympia Cleaning. We have received your request and will confirm it shortly.',
		'owner_subject'        => 'New booking {reference} from {name}',
		'cancel_subject'       => 'Your Olympia Cleaning booking {reference} was cancelled',
		'cancel_intro'         => 'Your booking has been cancelled. If this was unexpected, please get in touch.',
		'services'             => array(
			array( 'key' => 'standard', 'label' => 'Regular Home Clean', 'price' => '' ),
			array( 'key' => 'one-off', 'label' => 'One-off Clean', 'price' => 'TBC' ),
			array( 'key' => 'deep-clean', 'label' => 'Deep Clean', 'price' => 'TBC' ),
			array( 'key' => 'end-of-lease', 'label' => 'End of Lease Clean', 'price' => 'TBC' ),
		),
		'extras'               => array(
			array( 'key' => 'laundry', 'label' => 'Laundry', 'price' => 'TBC' ),
			array( 'key' => 'oven', 'label' => 'Inside oven', 'price' => 'TBC' ),
			array( 'key' => 'windows', 'label' => 'Interior windows', 'price' => 'TBC' ),
			array( 'key' => 'fridge', 'label' => 'Inside fridge', 'price' => 'TBC' ),
		),
	);
}

function olympia_frequencies() {
	return array(
		'one-off'     => 'One-off',
		'weekly'      => 'Weekly',
		'fortnightly' => 'Fortnightly',
		'monthly'     => 'Monthly',
	);
}

/** Numeric price or null when the value is blank or "TBC". */
function olympia_parse_price( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value || ! is_numeric( $value ) ) {
		return null;
	}
	return max( 0.0, round( (float) $value, 2 ) );
}

/** Resolve a service to array( rate, estimate ). Blank price = default rate; number = override; TBC = default rate flagged as estimate. */
function olympia_service_rate( $service, $settings ) {
	$raw = trim( (string) $service['price'] );
	if ( '' === $raw ) {
		return array( (float) $settings['rate'], false );
	}
	if ( is_numeric( $raw ) ) {
		return array( (float) $raw, false );
	}
	return array( (float) $settings['rate'], true );
}

function olympia_find_item( $list, $key ) {
	foreach ( $list as $item ) {
		if ( $item['key'] === $key ) {
			return $item;
		}
	}
	return null;
}

/**
 * Server side price calculation. Returns an array or WP_Error.
 * total = hours x rate + priced extras. Extras with TBC price add nothing and are listed in 'tbc'.
 */
function olympia_calculate_price( $service_key, $hours, $extra_keys, $settings ) {
	$service = olympia_find_item( $settings['services'], (string) $service_key );
	if ( ! $service ) {
		return new WP_Error( 'olympia_service', 'Please choose a valid service.', array( 'status' => 400 ) );
	}
	if ( ! is_numeric( $hours ) ) {
		return new WP_Error( 'olympia_hours', 'Please choose the number of hours.', array( 'status' => 400 ) );
	}
	$hours = (float) $hours;
	$min   = (float) $settings['min_hours'];
	$max   = (float) $settings['max_hours'];
	if ( $hours < $min ) {
		return new WP_Error( 'olympia_hours_min', sprintf( 'The minimum booking is %s hours.', rtrim( rtrim( number_format( $min, 1 ), '0' ), '.' ) ), array( 'status' => 400 ) );
	}
	if ( $hours > $max ) {
		return new WP_Error( 'olympia_hours_max', sprintf( 'The maximum online booking is %s hours. Please contact us for longer cleans.', rtrim( rtrim( number_format( $max, 1 ), '0' ), '.' ) ), array( 'status' => 400 ) );
	}
	if ( abs( $hours * 2 - round( $hours * 2 ) ) > 0.0001 ) {
		return new WP_Error( 'olympia_hours_step', 'Hours must be in half hour steps.', array( 'status' => 400 ) );
	}
	list( $rate, $estimate ) = olympia_service_rate( $service, $settings );
	$base         = round( $hours * $rate, 2 );
	$extras_total = 0.0;
	$extras       = array();
	$tbc          = array();
	foreach ( (array) $extra_keys as $k ) {
		$item = olympia_find_item( $settings['extras'], (string) $k );
		if ( ! $item || isset( $extras[ $item['key'] ] ) ) {
			continue;
		}
		$price = olympia_parse_price( $item['price'] );
		if ( null === $price ) {
			$tbc[] = $item['label'];
		} else {
			$extras_total += $price;
		}
		$extras[ $item['key'] ] = $item['label'];
	}
	if ( $estimate ) {
		$tbc[] = $service['label'];
	}
	return array(
		'service'      => $service['key'],
		'service_label' => $service['label'],
		'hours'        => $hours,
		'rate'         => $rate,
		'base'         => $base,
		'extras_total' => round( $extras_total, 2 ),
		'extras'       => $extras,
		'tbc'          => $tbc,
		'estimate'     => $estimate,
		'total'        => round( $base + $extras_total, 2 ),
	);
}

/** Range list of postcodes + suburb map. */
function olympia_area_data() {
	static $data = null;
	if ( null === $data ) {
		$data = require dirname( __DIR__ ) . '/data/melbourne-postcodes.php';
	}
	return $data;
}

function olympia_postcode_in_area( $postcode ) {
	$pc = (int) $postcode;
	foreach ( olympia_area_data()['ranges'] as $r ) {
		if ( $pc >= $r[0] && $pc <= $r[1] ) {
			return true;
		}
	}
	return false;
}

/**
 * Validate a suburb name or postcode (or "Suburb VIC 3121").
 * Returns array( ok, postcode, suburb ).
 */
function olympia_check_area( $input ) {
	$input  = trim( (string) $input );
	$result = array( 'ok' => false, 'postcode' => '', 'suburb' => '' );
	if ( '' === $input ) {
		return $result;
	}
	if ( preg_match( '/\b(\d{4})\b/', $input, $m ) ) {
		$result['postcode'] = $m[1];
		$result['ok']       = olympia_postcode_in_area( $m[1] );
		$name               = trim( preg_replace( '/\b(vic|victoria|australia)\b|\d{4}|[,.]/i', ' ', $input ) );
		$result['suburb']   = trim( preg_replace( '/\s+/', ' ', $name ) );
		return $result;
	}
	$name = strtolower( trim( preg_replace( '/\s+/', ' ', preg_replace( '/\b(vic|victoria|australia)\b|[,.]/i', ' ', $input ) ) ) );
	$subs = olympia_area_data()['suburbs'];
	if ( isset( $subs[ $name ] ) ) {
		$result['ok']       = true;
		$result['postcode'] = (string) $subs[ $name ];
		$result['suburb']   = ucwords( $name );
	}
	return $result;
}

function olympia_out_of_area_message( $settings ) {
	return sprintf(
		'Sorry, we do not currently service that area. We clean across Greater Melbourne. Please call %s to ask about your location.',
		$settings['business_phone']
	);
}

/** Parse a textarea / comma list of times into H:i strings. */
function olympia_parse_slots( $text ) {
	$out = array();
	foreach ( preg_split( '/[\r\n,]+/', (string) $text ) as $t ) {
		$t = trim( $t );
		if ( preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $t, $m ) ) {
			$out[] = sprintf( '%02d:%s', $m[1], $m[2] );
		}
	}
	$out = array_values( array_unique( $out ) );
	sort( $out );
	return $out;
}

function olympia_valid_date( $date ) {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $date ) ) {
		return false;
	}
	$d = DateTime::createFromFormat( 'Y-m-d', $date );
	return $d && $d->format( 'Y-m-d' ) === $date;
}

/** Blocked ranges: array of array( from, to ) (to may be empty = single day). */
function olympia_date_blocked( $date, $blocked ) {
	foreach ( (array) $blocked as $b ) {
		$from = isset( $b['from'] ) ? $b['from'] : '';
		$to   = ! empty( $b['to'] ) ? $b['to'] : $from;
		if ( $from && $date >= $from && $date <= $to ) {
			return true;
		}
	}
	return false;
}

/**
 * Reason a date cannot be booked, or '' if it is bookable (ignores slot capacity).
 * $today is Y-m-d in the site timezone.
 */
function olympia_date_problem( $date, $settings, $blocked, $today ) {
	if ( ! olympia_valid_date( $date ) ) {
		return 'Please choose a valid date.';
	}
	$earliest = date( 'Y-m-d', strtotime( $today . ' +' . (int) $settings['lead_days'] . ' days' ) );
	$latest   = date( 'Y-m-d', strtotime( $today . ' +' . (int) $settings['max_days_ahead'] . ' days' ) );
	if ( $date < $earliest ) {
		return 'That date is too soon. Please choose a later date.';
	}
	if ( $date > $latest ) {
		return 'That date is too far ahead. Please choose an earlier date.';
	}
	$dow = (int) date( 'w', strtotime( $date . ' 12:00:00 UTC' ) );
	if ( ! in_array( $dow, array_map( 'intval', (array) $settings['open_days'] ), true ) ) {
		return 'We are closed on that day.';
	}
	if ( olympia_date_blocked( $date, $blocked ) ) {
		return 'Sorry, that date is not available.';
	}
	return '';
}
