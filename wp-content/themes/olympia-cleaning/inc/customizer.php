<?php
/**
 * Customizer: logo choice, image overrides for each photo slot, map and service area.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function olympia_customize_register( $wp_customize ) {
	$wp_customize->add_section( 'olympia_brand', array( 'title' => 'Olympia branding', 'priority' => 30 ) );

	$wp_customize->add_setting( 'olympia_logo_choice', array( 'default' => 'a', 'sanitize_callback' => function ( $v ) { return 'b' === $v ? 'b' : 'a'; } ) );
	$wp_customize->add_control( 'olympia_logo_choice', array(
		'section' => 'olympia_brand',
		'label'   => 'Header logo',
		'type'    => 'radio',
		'choices' => array( 'a' => 'Option A (house and laurel)', 'b' => 'Option B (sparkle monogram)' ),
	) );

	foreach ( olympia_image_slots() as $slot => $def ) {
		$wp_customize->add_setting( 'olympia_image_' . $slot, array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'olympia_image_' . $slot, array(
			'section'   => 'olympia_brand',
			'label'     => $def['label'] . ' (' . $def['w'] . 'x' . $def['h'] . ')',
			'mime_type' => 'image',
		) ) );
	}

	$wp_customize->add_section( 'olympia_area', array( 'title' => 'Olympia service area', 'priority' => 31 ) );
	$wp_customize->add_setting( 'olympia_map_query', array( 'default' => 'Melbourne VIC, Australia', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'olympia_map_query', array( 'section' => 'olympia_area', 'label' => 'Map address or area', 'type' => 'text' ) );
	$wp_customize->add_setting( 'olympia_service_area', array( 'default' => 'Melbourne CBD, inner suburbs, and the eastern, western, northern and south-eastern suburbs', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'olympia_service_area', array( 'section' => 'olympia_area', 'label' => 'Service area text', 'type' => 'text' ) );
}
add_action( 'customize_register', 'olympia_customize_register' );
