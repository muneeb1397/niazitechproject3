<?php
/**
 * Contact form: [olympia_contact_form]. Nonce, honeypot, time trap, sanitising, wp_mail.
 * Also [olympia_services_list] and [olympia_contact_details] shortcodes used by page content.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function olympia_contact_details_shortcode() {
	$b = olympia_biz();
	ob_start();
	?>
	<ul class="contact-list">
		<li>Phone: <a href="<?php echo esc_url( olympia_phone_href() ); ?>"><?php echo esc_html( $b['business_phone'] ); ?></a></li>
		<li>Email: <a href="mailto:<?php echo esc_attr( $b['business_email'] ); ?>"><?php echo esc_html( $b['business_email'] ); ?></a></li>
		<li><?php echo esc_html( $b['business_abn'] ); ?></li>
		<li>Service area: <?php echo esc_html( olympia_service_area_text() ); ?></li>
	</ul>
	<p><a class="btn btn--wa" href="<?php echo esc_url( olympia_whatsapp_url( 'Hi Olympia Cleaning, I would like a cleaning quote.' ) ); ?>" rel="noopener" target="_blank">Chat on WhatsApp</a></p>
	<?php
	return ob_get_clean();
}
add_shortcode( 'olympia_contact_details', 'olympia_contact_details_shortcode' );

function olympia_contact_form_shortcode() {
	$status = isset( $_GET['olympia_contact'] ) ? sanitize_key( wp_unslash( $_GET['olympia_contact'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	ob_start();
	if ( 'sent' === $status ) {
		echo '<div class="alert alert--ok" role="status">Thanks, your message has been sent. We will reply as soon as we can.</div>';
	} elseif ( 'error' === $status ) {
		echo '<div class="alert alert--err" role="alert">Sorry, we could not send your message. Please check the fields and try again, or call us.</div>';
	}
	?>
	<form class="olympia-contact" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="olympia_contact">
		<input type="hidden" name="olympia_ts" value="<?php echo (int) time(); ?>">
		<?php wp_nonce_field( 'olympia_contact', 'olympia_nonce' ); ?>
		<div class="olympia-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="olympia_website" tabindex="-1" autocomplete="off"></label></div>
		<div class="form-row"><label for="oc-name">Your name</label><input id="oc-name" name="name" type="text" required maxlength="100" autocomplete="name"></div>
		<div class="form-row"><label for="oc-email">Email</label><input id="oc-email" name="email" type="email" required maxlength="150" autocomplete="email"></div>
		<div class="form-row"><label for="oc-phone">Phone (optional)</label><input id="oc-phone" name="phone" type="tel" maxlength="30" autocomplete="tel"></div>
		<div class="form-row"><label for="oc-msg">Message</label><textarea id="oc-msg" name="message" rows="5" required maxlength="3000"></textarea></div>
		<button class="btn btn--blue" type="submit">Send message</button>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'olympia_contact_form', 'olympia_contact_form_shortcode' );

function olympia_handle_contact() {
	$back = wp_get_referer() ? remove_query_arg( 'olympia_contact', wp_get_referer() ) : home_url( '/' );
	$fail = add_query_arg( 'olympia_contact', 'error', $back );
	$ok   = add_query_arg( 'olympia_contact', 'sent', $back );

	if ( ! isset( $_POST['olympia_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['olympia_nonce'] ) ), 'olympia_contact' ) ) {
		wp_safe_redirect( $fail );
		exit;
	}
	// Honeypot or a form submitted in under 3 seconds: pretend success, send nothing.
	$ts = isset( $_POST['olympia_ts'] ) ? (int) $_POST['olympia_ts'] : 0;
	if ( ! empty( $_POST['olympia_website'] ) || ( time() - $ts ) < 3 ) {
		wp_safe_redirect( $ok );
		exit;
	}
	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	if ( '' === $name || ! is_email( $email ) || '' === $message ) {
		wp_safe_redirect( $fail );
		exit;
	}
	$subject = 'Website enquiry from ' . str_replace( array( "\r", "\n" ), ' ', $name );
	$body    = "Name: $name\nEmail: $email\nPhone: $phone\n\n$message\n";
	$headers = array( 'Reply-To: ' . $name . ' <' . $email . '>' );
	$sent    = wp_mail( olympia_contact_email(), $subject, $body, $headers );
	wp_safe_redirect( $sent ? $ok : $fail );
	exit;
}
add_action( 'admin_post_nopriv_olympia_contact', 'olympia_handle_contact' );
add_action( 'admin_post_olympia_contact', 'olympia_handle_contact' );

/** [olympia_services_list]: cards read from the booking plugin settings. */
function olympia_services_list_shortcode() {
	$b    = olympia_biz();
	$info = array(
		'standard'     => array( 'Ongoing weekly, fortnightly or monthly cleans to keep your home fresh. Kitchens, bathrooms, floors, dusting and general tidying.', array( 'Same team where possible', 'Cleaning products and equipment included', 'Minimum ' . $b['min_hours'] . ' hours' ) ),
		'one-off'      => array( 'A single visit for a touch up, a spring clean or before guests arrive.', array( 'No ongoing commitment', 'Add extras such as oven or fridge', 'Choose the hours you need' ) ),
		'deep-clean'   => array( 'A slower, more detailed clean for build-up in kitchens, bathrooms and hard to reach spots.', array( 'Extra attention to detail', 'Great as a fresh start', 'Add extras on request' ) ),
		'end-of-lease' => array( 'A thorough clean of a rental property when you move out, ready for the final inspection.', array( 'Work through a room by room checklist', 'Ask us about the bond clean checklist', 'Book early for busy month ends' ) ),
	);
	ob_start();
	echo '<div class="grid grid--2">';
	foreach ( $b['services'] as $svc ) {
		list( $amount, $unit, $tbc ) = olympia_price_text( $svc );
		$k    = $svc['key'];
		$text = isset( $info[ $k ] ) ? $info[ $k ] : array( 'Talk to us about this service, or book online.', array() );
		echo '<article class="card card--accent"><h3>' . esc_html( $svc['label'] ) . '</h3>';
		if ( $tbc ) {
			echo '<p class="price price--tbc">Price TBC</p>';
		} else {
			echo '<p class="price"><small>from</small> ' . esc_html( $amount ) . '<small>' . esc_html( $unit ) . ' AUD</small></p>';
		}
		echo '<p>' . esc_html( $text[0] ) . '</p>';
		if ( $text[1] ) {
			echo '<ul>';
			foreach ( $text[1] as $li ) {
				echo '<li>' . esc_html( $li ) . '</li>';
			}
			echo '</ul>';
		}
		echo '<p class="card__cta"><a class="btn btn--sm" href="' . esc_url( add_query_arg( 'service', $k, olympia_book_url() ) ) . '">Book ' . esc_html( $svc['label'] ) . '</a></p></article>';
	}
	echo '</div>';
	return ob_get_clean();
}
add_shortcode( 'olympia_services_list', 'olympia_services_list_shortcode' );

/** [olympia_image slot="about" alt="..."]: placeholder or Customizer image for a slot. */
function olympia_image_shortcode( $atts ) {
	$a = shortcode_atts( array( 'slot' => 'about', 'alt' => '' ), $atts );
	return '<div class="media" style="margin:0 0 24px">' . olympia_slot_image( sanitize_key( $a['slot'] ), $a['alt'] ) . '</div>';
}
add_shortcode( 'olympia_image', 'olympia_image_shortcode' );
