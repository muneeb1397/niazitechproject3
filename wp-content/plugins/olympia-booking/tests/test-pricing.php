<?php
/**
 * CLI tests for pricing, area and date logic. No WordPress needed.
 * Run: npx @wp-playground/cli php --mount=$PWD:/repo -- /repo/wp-content/plugins/olympia-booking/tests/test-pricing.php
 * (or `php tests/test-pricing.php` with a native PHP). Exits non-zero on failure.
 */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $code;
		public $message;
		public function __construct( $code = '', $message = '' ) {
			$this->code    = $code;
			$this->message = $message;
		}
		public function get_error_code() {
			return $this->code;
		}
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $t ) {
		return $t instanceof WP_Error;
	}
}
require dirname( __DIR__ ) . '/includes/logic.php';

$fails = 0;
function olympia_t( $name, $cond ) {
	global $fails;
	echo ( $cond ? 'PASS ' : 'FAIL ' ) . $name . "\n";
	if ( ! $cond ) {
		$fails++;
	}
}

$s = olympia_defaults();
$s['extras'][0]['price'] = '20'; // Laundry priced for the test.

// Pricing.
$p = olympia_calculate_price( 'standard', 3, array(), $s );
olympia_t( '3h x 57 = 171', ! is_wp_error( $p ) && 171.0 === $p['total'] );
$p = olympia_calculate_price( 'standard', 2.5, array( 'laundry', 'oven' ), $s );
olympia_t( '2.5h + priced extra + TBC extra = 162.5', ! is_wp_error( $p ) && 162.5 === $p['total'] && array( 'Inside oven' ) === $p['tbc'] );
$p = olympia_calculate_price( 'standard', 1.5, array(), $s );
olympia_t( 'below minimum rejected', is_wp_error( $p ) && 'olympia_hours_min' === $p->get_error_code() );
$p = olympia_calculate_price( 'standard', 9, array(), $s );
olympia_t( 'above maximum rejected', is_wp_error( $p ) && 'olympia_hours_max' === $p->get_error_code() );
$p = olympia_calculate_price( 'standard', 2.25, array(), $s );
olympia_t( 'non half-hour rejected', is_wp_error( $p ) );
$p = olympia_calculate_price( 'nope', 3, array(), $s );
olympia_t( 'unknown service rejected', is_wp_error( $p ) );
$p = olympia_calculate_price( 'deep-clean', 3, array(), $s );
olympia_t( 'TBC service is an estimate at default rate', ! is_wp_error( $p ) && $p['estimate'] && 171.0 === $p['total'] );
$s2 = $s;
$s2['rate'] = 60;
$p = olympia_calculate_price( 'standard', 2, array(), $s2 );
olympia_t( 'configured rate is used', 120.0 === $p['total'] );

// Area.
foreach ( array( '3000', 'Richmond', 'richmond vic 3121', '3207', '3340', '3810', 'Sunbury' ) as $in ) {
	olympia_t( "in area: $in", olympia_check_area( $in )['ok'] );
}
foreach ( array( '2000', '4000', 'Sydney', '3250', '3999', '', '3208' ) as $in ) {
	olympia_t( "out of area: '$in'", ! olympia_check_area( $in )['ok'] );
}
olympia_t( 'out of area message', false !== strpos( olympia_out_of_area_message( $s ), 'do not currently service' ) );

// Slots and dates.
olympia_t( 'slot parsing', array( '08:00', '09:30' ) === olympia_parse_slots( "9:30\n08:00, bad" ) );
$blocked = array( array( 'from' => '2030-05-10', 'to' => '2030-05-12' ), array( 'from' => '2030-06-01', 'to' => '' ) );
olympia_t( 'blocked range middle', olympia_date_blocked( '2030-05-11', $blocked ) );
olympia_t( 'blocked single', olympia_date_blocked( '2030-06-01', $blocked ) );
olympia_t( 'not blocked', ! olympia_date_blocked( '2030-05-13', $blocked ) );
$today = '2030-05-01'; // Wednesday.
olympia_t( 'blocked date rejected', '' !== olympia_date_problem( '2030-05-10', $s, $blocked, $today ) );
olympia_t( 'open date accepted', '' === olympia_date_problem( '2030-05-08', $s, $blocked, $today ) ); // Wednesday.
olympia_t( 'Sunday closed', '' !== olympia_date_problem( '2030-05-05', $s, $blocked, $today ) );
olympia_t( 'past/too soon rejected', '' !== olympia_date_problem( '2030-05-01', $s, $blocked, $today ) );
olympia_t( 'too far rejected', '' !== olympia_date_problem( '2030-12-01', $s, $blocked, $today ) );
olympia_t( 'bad date rejected', '' !== olympia_date_problem( '2030-02-31', $s, $blocked, $today ) );

echo $fails ? "\n$fails FAILED\n" : "\nAll passed\n";
exit( $fails ? 1 : 0 );
