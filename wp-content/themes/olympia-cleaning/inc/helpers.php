<?php
/**
 * Business details, images, URLs. Everything reads from the Olympia Booking plugin settings
 * when it is active and falls back to placeholders when it is not.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function olympia_biz() {
	$fallback = array(
		'rate'           => 57,
		'currency'       => 'AUD',
		'business_phone' => '0400 000 000',
		'business_email' => 'hello@example.com.au',
		'business_abn'   => 'ABN 00 000 000 000',
		'whatsapp'       => '0400000000',
		'facebook'       => '',
		'instagram'      => '',
		'min_hours'      => 2,
		'services'       => array(
			array( 'key' => 'standard', 'label' => 'Regular Home Clean', 'price' => '' ),
			array( 'key' => 'one-off', 'label' => 'One-off Clean', 'price' => 'TBC' ),
			array( 'key' => 'deep-clean', 'label' => 'Deep Clean', 'price' => 'TBC' ),
			array( 'key' => 'end-of-lease', 'label' => 'End of Lease Clean', 'price' => 'TBC' ),
		),
	);
	if ( function_exists( 'olympia_settings' ) ) {
		return array_merge( $fallback, olympia_settings() );
	}
	return $fallback;
}

function olympia_contact_email() {
	$b = olympia_biz();
	if ( ! empty( $b['owner_email'] ) && is_email( $b['owner_email'] ) ) {
		return $b['owner_email'];
	}
	return is_email( $b['business_email'] ) ? $b['business_email'] : get_option( 'admin_email' );
}

function olympia_phone_href() {
	$b = olympia_biz();
	return 'tel:' . preg_replace( '/[^0-9+]/', '', $b['business_phone'] );
}

/** wa.me link. Australian numbers starting 0 become +61. */
function olympia_whatsapp_url( $text = '' ) {
	$b      = olympia_biz();
	$digits = preg_replace( '/\D/', '', $b['whatsapp'] );
	if ( 0 === strpos( $digits, '0' ) ) {
		$digits = '61' . substr( $digits, 1 );
	}
	$url = 'https://wa.me/' . $digits;
	if ( '' !== $text ) {
		$url .= '?text=' . rawurlencode( $text );
	}
	return $url;
}

/** URL of a page by slug, or home. */
function olympia_page_url( $slug ) {
	$p = get_page_by_path( $slug );
	return $p ? get_permalink( $p ) : home_url( '/' . $slug . '/' );
}

function olympia_book_url() {
	return olympia_page_url( 'book' );
}

function olympia_price_text( $service ) {
	$b = olympia_biz();
	$raw = trim( (string) $service['price'] );
	$cur = '$';
	if ( '' === $raw ) {
		return array( $cur . rtrim( rtrim( number_format( (float) $b['rate'], 2 ), '0' ), '.' ), '/hr', false );
	}
	if ( is_numeric( $raw ) ) {
		return array( $cur . rtrim( rtrim( number_format( (float) $raw, 2 ), '0' ), '.' ), '/hr', false );
	}
	return array( 'Price TBC', '', true );
}

/** Image slots: key => label, size, placeholder file. */
function olympia_image_slots() {
	return array(
		'hero'     => array( 'label' => 'Hero image', 'w' => 1200, 'h' => 900 ),
		'about'    => array( 'label' => 'About image', 'w' => 1200, 'h' => 900 ),
		'services' => array( 'label' => 'Services image', 'w' => 1200, 'h' => 800 ),
		'how'      => array( 'label' => 'How it works image', 'w' => 1200, 'h' => 800 ),
	);
}

/** Output an image for a slot: Customizer override if set, otherwise the SVG placeholder. Lazy loaded. */
function olympia_slot_image( $slot, $alt = '', $eager = false ) {
	$slots = olympia_image_slots();
	if ( ! isset( $slots[ $slot ] ) ) {
		return '';
	}
	$id    = absint( get_theme_mod( 'olympia_image_' . $slot ) );
	$attrs = array(
		'loading'  => $eager ? 'eager' : 'lazy',
		'decoding' => 'async',
	);
	if ( $eager ) {
		$attrs['fetchpriority'] = 'high';
	}
	if ( $id && wp_attachment_is_image( $id ) ) {
		$attrs['alt'] = $alt;
		return wp_get_attachment_image( $id, 'large', false, $attrs );
	}
	$s = $slots[ $slot ];
	return sprintf(
		'<img src="%s" alt="%s" width="%d" height="%d" loading="%s" decoding="async">',
		esc_url( get_template_directory_uri() . '/assets/img/' . $slot . '.svg' ),
		esc_attr( $alt ),
		(int) $s['w'],
		(int) $s['h'],
		$eager ? 'eager' : 'lazy'
	);
}

function olympia_logo_url() {
	$choice = get_theme_mod( 'olympia_logo_choice', 'a' );
	$choice = in_array( $choice, array( 'a', 'b' ), true ) ? $choice : 'a';
	return get_template_directory_uri() . '/assets/img/logo-option-' . $choice . '.svg';
}

function olympia_map_query() {
	$q = trim( (string) get_theme_mod( 'olympia_map_query', 'Melbourne VIC, Australia' ) );
	return '' === $q ? 'Melbourne VIC, Australia' : $q;
}

function olympia_service_area_text() {
	return get_theme_mod( 'olympia_service_area', 'Melbourne CBD, inner suburbs, and the eastern, western, northern and south-eastern suburbs' );
}

function olympia_fallback_menu() {
	echo '<ul>';
	foreach ( array( 'services' => 'Services', 'book' => 'Book Online', 'about' => 'About Us', 'contact' => 'Contact' ) as $slug => $label ) {
		echo '<li><a href="' . esc_url( olympia_page_url( $slug ) ) . '">' . esc_html( $label ) . '</a></li>';
	}
	echo '</ul>';
}

/** True when the booking plugin is active and takes payment online (Stripe on). Used to keep copy accurate. */
function olympia_pays_online() {
	return function_exists( 'olympia_stripe_active' ) && function_exists( 'olympia_settings' ) && olympia_stripe_active( olympia_settings() );
}
