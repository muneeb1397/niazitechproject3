<?php
/**
 * Settings storage (one option, Settings API) and the Settings admin page.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function olympia_settings() {
	$defaults = olympia_defaults();
	$saved    = get_option( 'olympia_settings', array() );
	$s        = array_merge( $defaults, is_array( $saved ) ? $saved : array() );
	if ( '' === $s['owner_email'] ) {
		$s['owner_email'] = get_option( 'admin_email' );
	}
	return apply_filters( 'olympia_settings', $s );
}

function olympia_blocked_dates() {
	$b = get_option( 'olympia_blocked_dates', array() );
	return is_array( $b ) ? $b : array();
}

function olympia_today() {
	return wp_date( 'Y-m-d' );
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'olympia_settings_group',
			'olympia_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'olympia_sanitize_settings',
				'default'           => array(),
			)
		);
	}
);

function olympia_sanitize_rows( $rows, $existing_keys_unique = true ) {
	$out  = array();
	$seen = array();
	foreach ( (array) $rows as $row ) {
		$label = isset( $row['label'] ) ? sanitize_text_field( wp_unslash( $row['label'] ) ) : '';
		if ( '' === $label ) {
			continue;
		}
		$key = isset( $row['key'] ) ? sanitize_title( wp_unslash( $row['key'] ) ) : '';
		if ( '' === $key ) {
			$key = sanitize_title( $label );
		}
		$base = $key;
		$i    = 2;
		while ( isset( $seen[ $key ] ) ) {
			$key = $base . '-' . $i++;
		}
		$seen[ $key ] = true;
		$price        = isset( $row['price'] ) ? trim( sanitize_text_field( wp_unslash( $row['price'] ) ) ) : '';
		if ( '' !== $price && ! is_numeric( $price ) ) {
			$price = 'TBC';
		}
		$out[] = array( 'key' => $key, 'label' => $label, 'price' => $price );
	}
	return $out;
}

function olympia_sanitize_settings( $in ) {
	$d   = olympia_defaults();
	$in  = is_array( $in ) ? wp_unslash( $in ) : array();
	$txt = function ( $k ) use ( $in, $d ) {
		return isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : $d[ $k ];
	};
	$out = array();
	foreach ( array( 'from_name', 'business_phone', 'business_abn', 'whatsapp', 'customer_subject', 'owner_subject', 'cancel_subject', 'stripe_publishable', 'stripe_secret', 'stripe_webhook_secret' ) as $k ) {
		$out[ $k ] = $txt( $k );
	}
	foreach ( array( 'customer_intro', 'cancel_intro' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : $d[ $k ];
	}
	foreach ( array( 'owner_email', 'from_email', 'business_email' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? sanitize_email( $in[ $k ] ) : '';
	}
	foreach ( array( 'facebook', 'instagram' ) as $k ) {
		$out[ $k ] = isset( $in[ $k ] ) ? esc_url_raw( $in[ $k ] ) : '';
	}
	$rate              = isset( $in['rate'] ) ? (float) $in['rate'] : 57;
	$out['rate']       = $rate > 0 ? round( $rate, 2 ) : 57;
	$min               = isset( $in['min_hours'] ) ? (float) $in['min_hours'] : 2;
	$out['min_hours']  = max( 0.5, round( $min * 2 ) / 2 );
	$max               = isset( $in['max_hours'] ) ? (float) $in['max_hours'] : 8;
	$out['max_hours']  = max( $out['min_hours'], round( $max * 2 ) / 2 );
	$out['currency']   = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', isset( $in['currency'] ) ? $in['currency'] : 'AUD' ), 0, 3 ) ) ?: 'AUD';
	$out['slots']      = implode( "\n", olympia_parse_slots( isset( $in['slots'] ) ? $in['slots'] : $d['slots'] ) );
	$out['open_days']  = array_values( array_intersect( array( 0, 1, 2, 3, 4, 5, 6 ), array_map( 'intval', isset( $in['open_days'] ) ? (array) $in['open_days'] : array() ) ) );
	$out['slot_capacity']  = max( 1, (int) ( isset( $in['slot_capacity'] ) ? $in['slot_capacity'] : 1 ) );
	$out['lead_days']      = max( 0, (int) ( isset( $in['lead_days'] ) ? $in['lead_days'] : 1 ) );
	$out['max_days_ahead'] = min( 365, max( 1, (int) ( isset( $in['max_days_ahead'] ) ? $in['max_days_ahead'] : 60 ) ) );
	$out['stripe_enabled']    = empty( $in['stripe_enabled'] ) ? 0 : 1;
	$out['send_cancel_email'] = empty( $in['send_cancel_email'] ) ? 0 : 1;
	$services                 = olympia_sanitize_rows( isset( $in['services'] ) ? $in['services'] : array() );
	$out['services']          = $services ? $services : $d['services'];
	$out['extras']            = olympia_sanitize_rows( isset( $in['extras'] ) ? $in['extras'] : array() );
	return $out;
}

function olympia_price_rows( $name, $rows, $hint ) {
	$rows   = array_values( $rows );
	$rows[] = array( 'key' => '', 'label' => '', 'price' => '' );
	$rows[] = array( 'key' => '', 'label' => '', 'price' => '' );
	echo '<table class="widefat striped" style="max-width:640px"><thead><tr><th>Name</th><th>Price (' . esc_html( $hint ) . ')</th></tr></thead><tbody>';
	foreach ( $rows as $i => $r ) {
		printf(
			'<tr><td><input type="hidden" name="olympia_settings[%1$s][%2$d][key]" value="%3$s"><input type="text" class="regular-text" name="olympia_settings[%1$s][%2$d][label]" value="%4$s"></td><td><input type="text" class="small-text" name="olympia_settings[%1$s][%2$d][price]" value="%5$s" placeholder="TBC"></td></tr>',
			esc_attr( $name ),
			(int) $i,
			esc_attr( $r['key'] ),
			esc_attr( $r['label'] ),
			esc_attr( $r['price'] )
		);
	}
	echo '</tbody></table>';
}

function olympia_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = olympia_settings();
	$f = function ( $key, $type = 'text', $class = 'regular-text' ) use ( $s ) {
		printf( '<input type="%s" class="%s" name="olympia_settings[%s]" value="%s">', esc_attr( $type ), esc_attr( $class ), esc_attr( $key ), esc_attr( $s[ $key ] ) );
	};
	$days = array( 1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 0 => 'Sun' );
	?>
	<div class="wrap">
		<h1>Olympia Booking Settings</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'olympia_settings_group' ); ?>

			<h2>Pricing and hours</h2>
			<table class="form-table" role="presentation">
				<tr><th>Hourly rate</th><td><?php $f( 'rate', 'number', 'small-text' ); ?> per hour (default 57)</td></tr>
				<tr><th>Minimum hours</th><td><?php $f( 'min_hours', 'number', 'small-text' ); ?> (default 2)</td></tr>
				<tr><th>Maximum hours</th><td><?php $f( 'max_hours', 'number', 'small-text' ); ?> online booking limit</td></tr>
				<tr><th>Currency</th><td><?php $f( 'currency', 'text', 'small-text' ); ?> (AUD)</td></tr>
			</table>

			<h2>Services</h2>
			<p>Leave the price blank to use the hourly rate. Enter a number to set a different hourly rate for that service. Enter <code>TBC</code> to charge the hourly rate as an estimate and tell the customer the final price is to be confirmed.</p>
			<?php olympia_price_rows( 'services', $s['services'], 'hourly rate, blank or TBC' ); ?>

			<h2>Extras</h2>
			<p>Fixed price added to the booking. Use <code>TBC</code> or leave blank if the price is not set yet. Customers see "TBC" and the extra adds nothing to the total.</p>
			<?php olympia_price_rows( 'extras', $s['extras'], 'fixed, or TBC' ); ?>

			<h2>Availability</h2>
			<table class="form-table" role="presentation">
				<tr><th>Opening days</th><td>
					<?php
					foreach ( $days as $n => $label ) {
						printf( '<label style="margin-right:12px"><input type="checkbox" name="olympia_settings[open_days][]" value="%d"%s> %s</label>', (int) $n, checked( in_array( $n, array_map( 'intval', $s['open_days'] ), true ), true, false ), esc_html( $label ) );
					}
					?>
				</td></tr>
				<tr><th>Time slots</th><td><textarea name="olympia_settings[slots]" rows="5" cols="12"><?php echo esc_textarea( $s['slots'] ); ?></textarea><p class="description">One start time per line, 24 hour format (08:00).</p></td></tr>
				<tr><th>Bookings per slot</th><td><?php $f( 'slot_capacity', 'number', 'small-text' ); ?> teams available at once</td></tr>
				<tr><th>Earliest booking</th><td><?php $f( 'lead_days', 'number', 'small-text' ); ?> days from today</td></tr>
				<tr><th>Furthest booking</th><td><?php $f( 'max_days_ahead', 'number', 'small-text' ); ?> days from today</td></tr>
			</table>
			<p>Block holidays and days off under <a href="<?php echo esc_url( admin_url( 'admin.php?page=olympia-blocked' ) ); ?>">Blocked Dates</a>.</p>

			<h2>Payments (Stripe)</h2>
			<table class="form-table" role="presentation">
				<tr><th>Take payment online</th><td><label><input type="checkbox" name="olympia_settings[stripe_enabled]" value="1" <?php checked( $s['stripe_enabled'], 1 ); ?>> Enable Stripe Checkout (default OFF: customers pay after the clean)</label></td></tr>
				<tr><th>Publishable key</th><td><?php $f( 'stripe_publishable' ); ?></td></tr>
				<tr><th>Secret key</th><td><?php $f( 'stripe_secret', 'password' ); ?></td></tr>
				<tr><th>Webhook signing secret</th><td><?php $f( 'stripe_webhook_secret', 'password' ); ?><p class="description">Webhook URL to add in Stripe: <code><?php echo esc_html( rest_url( 'olympia/v1/stripe-webhook' ) ); ?></code> (events: checkout.session.completed and checkout.session.expired)</p></td></tr>
			</table>

			<h2>Emails</h2>
			<table class="form-table" role="presentation">
				<tr><th>Owner notification email</th><td><?php $f( 'owner_email', 'email' ); ?></td></tr>
				<tr><th>From name</th><td><?php $f( 'from_name' ); ?></td></tr>
				<tr><th>From email</th><td><?php $f( 'from_email', 'email' ); ?><p class="description">Optional. Leave blank to use the WordPress default. For reliable delivery use an SMTP plugin (see docs/BOOKING-PLUGIN.md).</p></td></tr>
				<tr><th>Customer subject</th><td><?php $f( 'customer_subject' ); ?><p class="description">Placeholders: {reference} {name}</p></td></tr>
				<tr><th>Customer intro text</th><td><textarea name="olympia_settings[customer_intro]" rows="3" class="large-text"><?php echo esc_textarea( $s['customer_intro'] ); ?></textarea></td></tr>
				<tr><th>Owner subject</th><td><?php $f( 'owner_subject' ); ?></td></tr>
				<tr><th>Cancellation subject</th><td><?php $f( 'cancel_subject' ); ?></td></tr>
				<tr><th>Cancellation intro text</th><td><textarea name="olympia_settings[cancel_intro]" rows="3" class="large-text"><?php echo esc_textarea( $s['cancel_intro'] ); ?></textarea></td></tr>
				<tr><th>Email customer on cancel</th><td><label><input type="checkbox" name="olympia_settings[send_cancel_email]" value="1" <?php checked( $s['send_cancel_email'], 1 ); ?>> Send by default when a booking is cancelled in admin</label></td></tr>
			</table>

			<h2>Business details</h2>
			<p>Placeholders until the client supplies the real details.</p>
			<table class="form-table" role="presentation">
				<tr><th>Phone</th><td><?php $f( 'business_phone' ); ?></td></tr>
				<tr><th>Email</th><td><?php $f( 'business_email', 'email' ); ?></td></tr>
				<tr><th>ABN</th><td><?php $f( 'business_abn' ); ?></td></tr>
				<tr><th>WhatsApp number</th><td><?php $f( 'whatsapp' ); ?></td></tr>
				<tr><th>Facebook URL</th><td><?php $f( 'facebook', 'url' ); ?></td></tr>
				<tr><th>Instagram URL</th><td><?php $f( 'instagram', 'url' ); ?></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
