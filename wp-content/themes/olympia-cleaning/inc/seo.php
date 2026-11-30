<?php
/**
 * Lightweight SEO: titles, meta descriptions, Open Graph and JSON-LD. No plugin required.
 * Filters: olympia_seo_titles, olympia_seo_descriptions, olympia_seo_description, olympia_jsonld.
 * Canonical comes from WordPress core (rel_canonical). Sitemap comes from core wp-sitemap.xml.
 * Per-page override: custom fields olympia_seo_title and olympia_seo_description.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function olympia_seo_defaults() {
	$titles = array(
		'home'           => 'House Cleaning Melbourne | Olympia Cleaning House',
		'services'       => 'Cleaning Services Melbourne, Regular, Deep and End of Lease',
		'book'           => 'Book a House Clean in Melbourne Online',
		'about'          => 'About Olympia Cleaning House',
		'contact'        => 'Contact Olympia Cleaning House Melbourne',
		'privacy-policy' => 'Privacy Policy',
		'terms'          => 'Terms and Conditions',
	);
	$rate   = olympia_biz()['rate'];
	$rate   = '$' . rtrim( rtrim( number_format( (float) $rate, 2, '.', '' ), '0' ), '.' );
	$desc   = array(
		'home'           => 'Reliable house cleaning Melbourne families can book online in minutes. Regular, one-off, deep and end of lease cleans from ' . $rate . ' per hour. Get a spotless home.',
		'services'       => 'Regular home cleaning from ' . $rate . ' per hour, plus one-off, deep clean and end of lease cleaning across Melbourne. See what is included and book online.',
		'book'           => 'Book your house cleaning in Melbourne online. Choose a service, hours, date and time, see your price instantly and get a confirmation straight away.',
		'about'          => 'Meet the team behind Olympia Cleaning House, a Melbourne house cleaning business focused on careful, reliable cleans and friendly service.',
		'contact'        => 'Call, email or WhatsApp Olympia Cleaning House for a house cleaning quote in Melbourne, or send a message through our contact form.',
		'privacy-policy' => 'How Olympia Cleaning House collects, uses and protects your personal information when you book a house clean in Melbourne.',
		'terms'          => 'Terms and conditions for house cleaning bookings with Olympia Cleaning House in Melbourne, including bookings, cancellations and payment.',
	);
	return array(
		'titles'       => apply_filters( 'olympia_seo_titles', $titles ),
		'descriptions' => apply_filters( 'olympia_seo_descriptions', $desc ),
	);
}

function olympia_is_placeholder_contact( $value, $placeholder ) {
	$value = trim( (string) $value );
	return '' === $value || $value === $placeholder;
}

function olympia_seo_key() {
	if ( is_front_page() ) {
		return 'home';
	}
	if ( is_page() ) {
		return get_post_field( 'post_name', get_queried_object_id() );
	}
	return '';
}

function olympia_seo_title( $title ) {
	if ( is_singular() ) {
		$custom = get_post_meta( get_queried_object_id(), 'olympia_seo_title', true );
		if ( $custom ) {
			return $custom;
		}
	}
	$d   = olympia_seo_defaults();
	$key = olympia_seo_key();
	if ( $key && isset( $d['titles'][ $key ] ) ) {
		return 'home' === $key ? $d['titles'][ $key ] : $d['titles'][ $key ] . ' | ' . get_bloginfo( 'name' );
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'olympia_seo_title', 20 );

function olympia_seo_description() {
	$desc = '';
	if ( is_singular() ) {
		$desc = (string) get_post_meta( get_queried_object_id(), 'olympia_seo_description', true );
	}
	if ( '' === $desc ) {
		$d   = olympia_seo_defaults();
		$key = olympia_seo_key();
		if ( $key && isset( $d['descriptions'][ $key ] ) ) {
			$desc = $d['descriptions'][ $key ];
		} else {
			$desc = 'House cleaning in Melbourne by Olympia Cleaning House. Book online.';
		}
	}
	return apply_filters( 'olympia_seo_description', $desc );
}

function olympia_seo_head() {
	$desc  = olympia_seo_description();
	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink( get_queried_object_id() ) : home_url( '/' );
	echo '<meta name="description" content="' . esc_attr( $desc ) . "\">\n";
	echo '<meta property="og:type" content="website">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . "\">\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . "\">\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . "\">\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . "\">\n";
	echo '<meta property="og:locale" content="en_AU">' . "\n";
	echo '<meta name="twitter:card" content="summary">' . "\n";

	$b     = olympia_biz();
	$same  = array_values( array_filter( array( $b['facebook'], $b['instagram'] ) ) );
	$graph = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'LocalBusiness',
		'@id'         => home_url( '/#business' ),
		'name'        => get_bloginfo( 'name' ),
		'url'         => home_url( '/' ),
		'image'       => olympia_logo_url(),
		'priceRange'  => '$$',
		'areaServed'  => array( '@type' => 'City', 'name' => 'Melbourne' ),
		'address'     => array( '@type' => 'PostalAddress', 'addressLocality' => 'Melbourne', 'addressRegion' => 'VIC', 'addressCountry' => 'AU' ),
	);
	// Omit contact fields until the client replaces the placeholder defaults.
	if ( ! olympia_is_placeholder_contact( $b['business_phone'], '0400 000 000' ) ) {
		$graph['telephone'] = $b['business_phone'];
	}
	if ( ! olympia_is_placeholder_contact( $b['business_email'], 'hello@example.com.au' ) ) {
		$graph['email'] = $b['business_email'];
	}
	if ( $same ) {
		$graph['sameAs'] = $same;
	}
	$blocks = array( $graph );

	if ( 'services' === olympia_seo_key() ) {
		$offers = array();
		foreach ( $b['services'] as $svc ) {
			$raw   = trim( (string) $svc['price'] );
			$offer = array( '@type' => 'Offer', 'priceCurrency' => 'AUD' );
			if ( '' === $raw ) {
				$offer['price'] = (string) $b['rate'];
			} elseif ( is_numeric( $raw ) ) {
				$offer['price'] = $raw;
			}
			$offers[] = array(
				'@context'    => 'https://schema.org',
				'@type'       => 'Service',
				'name'        => $svc['label'],
				'serviceType' => 'House cleaning',
				'provider'    => array( '@id' => home_url( '/#business' ) ),
				'areaServed'  => array( '@type' => 'City', 'name' => 'Melbourne' ),
				'offers'      => $offer,
			);
		}
		$blocks = array_merge( $blocks, $offers );
	}
	$blocks = apply_filters( 'olympia_jsonld', $blocks );
	foreach ( $blocks as $block ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
	}
}
add_action( 'wp_head', 'olympia_seo_head', 5 );
