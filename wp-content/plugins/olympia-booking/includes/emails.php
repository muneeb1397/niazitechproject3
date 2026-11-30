<?php
/**
 * HTML emails via wp_mail. Subject and intro text come from settings.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function olympia_mail_headers( $s, $reply_to = '' ) {
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( $s['from_email'] && is_email( $s['from_email'] ) ) {
		$headers[] = 'From: ' . wp_specialchars_decode( $s['from_name'], ENT_QUOTES ) . ' <' . $s['from_email'] . '>';
	}
	if ( $reply_to && is_email( $reply_to ) ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}
	return $headers;
}

function olympia_fill( $text, $b ) {
	return str_replace( array( '{reference}', '{name}' ), array( $b['reference'], $b['name'] ), $text );
}

function olympia_money( $n, $s = null ) {
	return '$' . number_format( (float) $n, 2 );
}

function olympia_format_when( $b ) {
	$ts = strtotime( $b['date'] . ' ' . $b['slot'] );
	return $ts ? date_i18n( 'l j F Y', strtotime( $b['date'] ) ) . ' at ' . date_i18n( 'g:i a', $ts ) : $b['date'] . ' ' . $b['slot'];
}

function olympia_summary_table( $b, $s, $include_contact = false ) {
	$freq = olympia_frequencies();
	$rows = array(
		'Reference' => $b['reference'],
		'Service'   => $b['service_label'],
		'When'      => olympia_format_when( $b ),
		'Hours'     => $b['hours'],
		'Frequency' => isset( $freq[ $b['frequency'] ] ) ? $freq[ $b['frequency'] ] : $b['frequency'],
		'Address'   => $b['address'] . ', ' . trim( $b['suburb'] . ' ' . $b['postcode'] ),
		'Extras'    => $b['extras'] ? implode( ', ', $b['extras'] ) : 'None',
		'Total'     => olympia_money( $b['total'], $s ) . ' ' . $s['currency'] . ( $b['tbc'] ? ' (plus items still to be confirmed: ' . implode( ', ', $b['tbc'] ) . ')' : '' ),
		'Payment'   => 'stripe' === $b['payment_method'] ? ( 'paid' === $b['payment_status'] ? 'Paid online' : 'Online payment pending' ) : 'Pay after the clean',
	);
	if ( $include_contact ) {
		$rows['Customer'] = $b['name'];
		$rows['Phone']    = $b['phone'];
		$rows['Email']    = $b['email'];
		$rows['Pets']     = $b['pets'];
		$rows['Access']   = $b['access'];
		$rows['Parking']  = $b['parking'];
		$rows['Notes']    = $b['notes'];
	}
	$html = '<table cellpadding="8" cellspacing="0" style="border-collapse:collapse;width:100%;font-size:15px">';
	foreach ( $rows as $k => $v ) {
		if ( '' === (string) $v ) {
			continue;
		}
		$html .= '<tr><td style="border-bottom:1px solid #e3edf7;color:#5a6b7b;width:32%">' . esc_html( $k ) . '</td><td style="border-bottom:1px solid #e3edf7"><strong>' . nl2br( esc_html( (string) $v ) ) . '</strong></td></tr>';
	}
	return $html . '</table>';
}

function olympia_email_wrap( $heading, $intro, $inner, $s ) {
	return '<div style="background:#f3f8fd;padding:24px;font-family:Arial,Helvetica,sans-serif;color:#17324d"><div style="max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden">'
		. '<div style="background:#1E88E5;color:#fff;padding:18px 24px;font-size:20px;font-weight:bold">' . esc_html( $s['from_name'] ) . '</div>'
		. '<div style="padding:24px"><h2 style="margin-top:0">' . esc_html( $heading ) . '</h2><p>' . nl2br( esc_html( $intro ) ) . '</p>' . $inner
		. '<p style="margin-top:24px;color:#5a6b7b;font-size:13px">' . esc_html( $s['business_phone'] ) . ' | ' . esc_html( $s['business_email'] ) . '<br>' . esc_html( $s['business_abn'] ) . '</p></div></div></div>';
}

function olympia_send_customer_email( $b ) {
	$s    = olympia_settings();
	$body = olympia_email_wrap( 'Booking received', $s['customer_intro'], olympia_summary_table( $b, $s ), $s );
	return wp_mail( $b['email'], olympia_fill( $s['customer_subject'], $b ), $body, olympia_mail_headers( $s ) );
}

function olympia_send_owner_email( $b ) {
	$s    = olympia_settings();
	$link = admin_url( 'admin.php?page=olympia-bookings&action=edit&booking=' . (int) $b['id'] );
	$body = olympia_email_wrap( 'New booking', 'A new booking was submitted on the website.', olympia_summary_table( $b, $s, true ) . '<p><a href="' . esc_url( $link ) . '">Open in admin</a></p>', $s );
	return wp_mail( $s['owner_email'], olympia_fill( $s['owner_subject'], $b ), $body, olympia_mail_headers( $s, $b['email'] ) );
}

function olympia_send_cancel_email( $b ) {
	$s    = olympia_settings();
	$body = olympia_email_wrap( 'Booking cancelled', $s['cancel_intro'], olympia_summary_table( $b, $s ), $s );
	return wp_mail( $b['email'], olympia_fill( $s['cancel_subject'], $b ), $body, olympia_mail_headers( $s ) );
}

function olympia_send_confirmed_email( $b, $heading = 'Booking confirmed', $intro = '' ) {
	$s    = olympia_settings();
	$intro = $intro ? $intro : 'Hi ' . $b['name'] . ', your booking is confirmed. We will see you then.';
	$body = olympia_email_wrap( $heading, $intro, olympia_summary_table( $b, $s ), $s );
	return wp_mail( $b['email'], $heading . ' ' . $b['reference'], $body, olympia_mail_headers( $s ) );
}

/** Sent when a Stripe Checkout session expires unpaid and the booking is released. */
function olympia_send_expired_email( $b ) {
	$s     = olympia_settings();
	$intro = 'Hi ' . $b['name'] . ', your online payment was not completed in time, so we have released the time you chose. Nothing was charged. You can book again at ' . olympia_booking_page_url() . ' or call us on ' . $s['business_phone'] . '.';
	$body  = olympia_email_wrap( 'Booking not completed', $intro, olympia_summary_table( $b, $s ), $s );
	return wp_mail( $b['email'], 'Booking not completed ' . $b['reference'], $body, olympia_mail_headers( $s ) );
}
