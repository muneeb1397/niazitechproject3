<?php
/**
 * Admin: bookings list (WP_List_Table), view/edit, cancel, blocked dates, settings page.
 * Capability: manage_options (administrators).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Olympia Bookings', 'Olympia', 'manage_options', 'olympia-bookings', 'olympia_render_bookings_page', 'dashicons-calendar-alt', 26 );
		add_submenu_page( 'olympia-bookings', 'Bookings', 'Bookings', 'manage_options', 'olympia-bookings', 'olympia_render_bookings_page' );
		add_submenu_page( 'olympia-bookings', 'Blocked Dates', 'Blocked Dates', 'manage_options', 'olympia-blocked', 'olympia_render_blocked_page' );
		add_submenu_page( 'olympia-bookings', 'Settings', 'Settings', 'manage_options', 'olympia-settings', 'olympia_render_settings_page' );
	}
);

function olympia_bookings_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'olympia-bookings' ), $args ), admin_url( 'admin.php' ) );
}

function olympia_render_bookings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	if ( 'edit' === $action && ! empty( $_GET['booking'] ) ) {
		olympia_render_booking_edit( (int) $_GET['booking'] );
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
	require_once __DIR__ . '/class-bookings-table.php';
	$table = new Olympia_Bookings_Table();
	$table->prepare_items();
	echo '<div class="wrap"><h1>Bookings</h1>';
	if ( ! empty( $_GET['olympia_msg'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['olympia_msg'] ) ) ) . '</p></div>';
	}
	echo '<form method="get"><input type="hidden" name="page" value="olympia-bookings">';
	$table->views();
	$table->search_box( 'Search bookings', 'olympia-search' );
	$table->display();
	echo '</form></div>';
}

function olympia_render_booking_edit( $id ) {
	$b = olympia_get_booking( $id );
	if ( ! $b ) {
		echo '<div class="wrap"><h1>Booking not found</h1></div>';
		return;
	}
	$s = olympia_settings();
	echo '<div class="wrap"><h1>Booking ' . esc_html( $b['reference'] ) . '</h1>';
	if ( ! empty( $_GET['olympia_msg'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['olympia_msg'] ) ) ) . '</p></div>';
	}
	echo '<p><a href="' . esc_url( olympia_bookings_url() ) . '">&larr; All bookings</a></p>';
	echo '<h2>Customer</h2><p>' . esc_html( $b['name'] ) . ' | <a href="tel:' . esc_attr( $b['phone'] ) . '">' . esc_html( $b['phone'] ) . '</a> | <a href="mailto:' . esc_attr( $b['email'] ) . '">' . esc_html( $b['email'] ) . '</a><br>' . esc_html( $b['address'] . ', ' . $b['suburb'] . ' ' . $b['postcode'] ) . '<br>Pets: ' . esc_html( $b['pets'] ) . ' | Access: ' . esc_html( $b['access'] ) . ' | Parking: ' . esc_html( $b['parking'] ) . '<br>Notes: ' . esc_html( $b['notes'] ) . '</p>';
	echo '<p>Extras: ' . esc_html( $b['extras'] ? implode( ', ', $b['extras'] ) : 'none' ) . ( $b['tbc'] ? ' | Still to be priced: ' . esc_html( implode( ', ', $b['tbc'] ) ) : '' ) . '<br>Payment: ' . esc_html( $b['payment_method'] . ' / ' . $b['payment_status'] ) . '</p>';
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="olympia_save_booking">
		<input type="hidden" name="booking" value="<?php echo (int) $b['id']; ?>">
		<?php wp_nonce_field( 'olympia_save_booking_' . $b['id'] ); ?>
		<h2>Edit</h2>
		<table class="form-table" role="presentation">
			<tr><th>Status</th><td><select name="status">
				<?php foreach ( olympia_statuses() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $b['status'], $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select></td></tr>
			<tr><th>Date</th><td><input type="date" name="date" value="<?php echo esc_attr( $b['date'] ); ?>"></td></tr>
			<tr><th>Time slot</th><td><input type="time" name="slot" value="<?php echo esc_attr( $b['slot'] ); ?>"></td></tr>
			<tr><th>Hours</th><td><input type="number" step="0.5" min="0.5" name="hours" value="<?php echo esc_attr( $b['hours'] ); ?>" class="small-text"></td></tr>
			<tr><th>Total (<?php echo esc_html( $s['currency'] ); ?>)</th><td><input type="number" step="0.01" min="0" name="total" value="<?php echo esc_attr( $b['total'] ); ?>" class="small-text"><p class="description">Edit if extras marked TBC are priced or the hours change.</p></td></tr>
			<tr><th>Payment status</th><td><select name="payment_status">
				<?php foreach ( array( 'pay_after' => 'Pay after clean', 'unpaid' => 'Unpaid', 'paid' => 'Paid' ) as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $b['payment_status'], $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select></td></tr>
			<tr><th>Internal notes</th><td><textarea name="admin_notes" rows="4" class="large-text"><?php echo esc_textarea( $b['admin_notes'] ); ?></textarea></td></tr>
		</table>
		<p><label><input type="checkbox" name="notify" value="1"> Email the customer if I reschedule or cancel this booking (confirming always emails them)</label></p>
		<?php submit_button( 'Save booking' ); ?>
	</form>
	<?php if ( 'cancelled' !== $b['status'] ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Cancel this booking?');">
		<input type="hidden" name="action" value="olympia_cancel_booking">
		<input type="hidden" name="booking" value="<?php echo (int) $b['id']; ?>">
		<?php wp_nonce_field( 'olympia_cancel_booking_' . $b['id'] ); ?>
		<label><input type="checkbox" name="notify" value="1" <?php checked( $s['send_cancel_email'], 1 ); ?>> Email the customer</label>
		<?php submit_button( 'Cancel booking', 'delete', 'submit', false ); ?>
	</form>
	<?php endif; ?>
	</div>
	<?php
}

add_action(
	'admin_post_olympia_save_booking',
	function () {
		$id = isset( $_POST['booking'] ) ? (int) $_POST['booking'] : 0;
		if ( ! current_user_can( 'manage_options' ) || ! $id ) {
			wp_die( 'Not allowed.', 403 );
		}
		check_admin_referer( 'olympia_save_booking_' . $id );
		$p      = wp_unslash( $_POST );
		$fields = array();
		if ( isset( $p['status'] ) && isset( olympia_statuses()[ $p['status'] ] ) ) {
			$fields['status'] = $p['status'];
		}
		if ( isset( $p['date'] ) && olympia_valid_date( $p['date'] ) ) {
			$fields['date'] = $p['date'];
		}
		if ( isset( $p['slot'] ) && preg_match( '/^\d{2}:\d{2}$/', $p['slot'] ) ) {
			$fields['slot'] = $p['slot'];
		}
		if ( isset( $p['hours'] ) && is_numeric( $p['hours'] ) && (float) $p['hours'] > 0 ) {
			$fields['hours'] = (float) $p['hours'];
		}
		if ( isset( $p['total'] ) && is_numeric( $p['total'] ) && (float) $p['total'] >= 0 ) {
			$fields['total'] = round( (float) $p['total'], 2 );
		}
		if ( isset( $p['payment_status'] ) && in_array( $p['payment_status'], array( 'pay_after', 'unpaid', 'paid' ), true ) ) {
			$fields['payment_status'] = $p['payment_status'];
		}
		$fields['admin_notes'] = isset( $p['admin_notes'] ) ? sanitize_textarea_field( $p['admin_notes'] ) : '';
		$old = olympia_get_booking( $id );
		if ( ! $old ) {
			wp_die( 'Booking not found.', 404 );
		}
		$warn = '';
		$moved = ( isset( $fields['date'] ) && $fields['date'] !== $old['date'] ) || ( isset( $fields['slot'] ) && $fields['slot'] !== $old['slot'] );
		if ( $moved ) {
			$s    = olympia_settings();
			$nd   = isset( $fields['date'] ) ? $fields['date'] : $old['date'];
			$ns   = isset( $fields['slot'] ) ? $fields['slot'] : $old['slot'];
			$dow  = (int) gmdate( 'w', strtotime( $nd . ' 12:00:00 UTC' ) );
			$prob = '';
			if ( ! in_array( $dow, array_map( 'intval', (array) $s['open_days'] ), true ) ) {
				$prob = 'we are closed on that day.';
			} elseif ( olympia_date_blocked( $nd, olympia_blocked_dates() ) ) {
				$prob = 'that date is blocked.';
			}
			$held = array_diff( olympia_slot_ids( $nd, $ns ), array( $id ) );
			if ( $prob ) {
				$warn = ' Warning: ' . $prob;
			} elseif ( count( $held ) >= (int) $s['slot_capacity'] ) {
				$warn = ' Warning: that slot is already full.';
			}
		}
		olympia_update_booking( $id, $fields );
		$msg = 'Booking saved.' . $warn;
		$new = olympia_get_booking( $id );
		if ( 'confirmed' === $new['status'] && 'confirmed' !== $old['status'] ) {
			// Confirming always emails the customer.
			olympia_send_confirmed_email( $new );
			$msg .= ' Customer emailed the confirmation.';
		} elseif ( 'cancelled' === $new['status'] && 'cancelled' !== $old['status'] ) {
			if ( ! empty( $p['notify'] ) || olympia_settings()['send_cancel_email'] ) {
				olympia_send_cancel_email( $new );
				$msg .= ' Customer emailed the cancellation.';
			}
		} elseif ( $moved && ! empty( $p['notify'] ) && 'cancelled' !== $new['status'] ) {
			olympia_send_confirmed_email( $new, 'Booking updated', 'Hi ' . $new['name'] . ', your booking details have changed. Please see the new details below.' );
			$msg .= ' Customer emailed the updated details.';
		}
		wp_safe_redirect( olympia_bookings_url( array( 'action' => 'edit', 'booking' => $id, 'olympia_msg' => $msg ) ) );
		exit;
	}
);

function olympia_cancel_booking( $id, $notify ) {
	$b = olympia_get_booking( $id );
	if ( ! $b || 'cancelled' === $b['status'] ) {
		return false;
	}
	olympia_update_booking( $id, array( 'status' => 'cancelled' ) );
	if ( $notify ) {
		olympia_send_cancel_email( olympia_get_booking( $id ) );
	}
	return true;
}

add_action(
	'admin_post_olympia_cancel_booking',
	function () {
		$id = isset( $_REQUEST['booking'] ) ? (int) $_REQUEST['booking'] : 0;
		if ( ! current_user_can( 'manage_options' ) || ! $id ) {
			wp_die( 'Not allowed.', 403 );
		}
		check_admin_referer( 'olympia_cancel_booking_' . $id );
		if ( isset( $_POST['booking'] ) ) {
			$notify = ! empty( $_POST['notify'] );
		} else {
			$notify = (bool) olympia_settings()['send_cancel_email'];
		}
		olympia_cancel_booking( $id, $notify );
		wp_safe_redirect( olympia_bookings_url( array( 'olympia_msg' => 'Booking cancelled.' . ( $notify ? ' Customer emailed.' : '' ) ) ) );
		exit;
	}
);

/* Blocked dates ---------------------------------------------------------- */

function olympia_render_blocked_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$blocked = olympia_blocked_dates();
	echo '<div class="wrap"><h1>Blocked Dates</h1>';
	if ( ! empty( $_GET['olympia_msg'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sanitize_text_field( wp_unslash( $_GET['olympia_msg'] ) ) ) . '</p></div>';
	}
	echo '<p>Customers cannot book a blocked date. Leave "To" empty for a single day.</p>';
	echo '<table class="widefat striped" style="max-width:720px"><thead><tr><th>From</th><th>To</th><th>Note</th><th></th></tr></thead><tbody>';
	if ( ! $blocked ) {
		echo '<tr><td colspan="4">No blocked dates.</td></tr>';
	}
	foreach ( $blocked as $i => $r ) {
		$del = wp_nonce_url( admin_url( 'admin-post.php?action=olympia_delete_blocked&index=' . (int) $i ), 'olympia_delete_blocked_' . $i );
		echo '<tr><td>' . esc_html( $r['from'] ) . '</td><td>' . esc_html( $r['to'] ) . '</td><td>' . esc_html( $r['note'] ) . '</td><td><a href="' . esc_url( $del ) . '">Remove</a></td></tr>';
	}
	echo '</tbody></table>';
	?>
	<h2>Add blocked date or range</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="olympia_add_blocked">
		<?php wp_nonce_field( 'olympia_add_blocked' ); ?>
		<p>From <input type="date" name="from" required> To <input type="date" name="to"> Note <input type="text" name="note" class="regular-text" placeholder="Public holiday"></p>
		<?php submit_button( 'Block dates', 'primary', 'submit', false ); ?>
	</form>
	</div>
	<?php
}

add_action(
	'admin_post_olympia_add_blocked',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 403 );
		}
		check_admin_referer( 'olympia_add_blocked' );
		$from = isset( $_POST['from'] ) ? sanitize_text_field( wp_unslash( $_POST['from'] ) ) : '';
		$to   = isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '';
		$note = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';
		$msg  = 'Please enter a valid date.';
		if ( olympia_valid_date( $from ) && ( '' === $to || ( olympia_valid_date( $to ) && $to >= $from ) ) ) {
			$list   = olympia_blocked_dates();
			$list[] = array( 'from' => $from, 'to' => $to, 'note' => $note );
			usort(
				$list,
				function ( $a, $b ) {
					return strcmp( $a['from'], $b['from'] );
				}
			);
			update_option( 'olympia_blocked_dates', $list, false );
			$msg = 'Dates blocked.';
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'olympia-blocked', 'olympia_msg' => $msg ), admin_url( 'admin.php' ) ) );
		exit;
	}
);

add_action(
	'admin_post_olympia_delete_blocked',
	function () {
		$i = isset( $_GET['index'] ) ? (int) $_GET['index'] : -1;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.', 403 );
		}
		check_admin_referer( 'olympia_delete_blocked_' . $i );
		$list = olympia_blocked_dates();
		if ( isset( $list[ $i ] ) ) {
			unset( $list[ $i ] );
			update_option( 'olympia_blocked_dates', array_values( $list ), false );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'olympia-blocked', 'olympia_msg' => 'Removed.' ), admin_url( 'admin.php' ) ) );
		exit;
	}
);
