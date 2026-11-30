<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
$b    = olympia_biz();
$book = olympia_book_url();
$rate = rtrim( rtrim( number_format( (float) $b['rate'], 2 ), '0' ), '.' );
$map  = 'https://www.google.com/maps?q=' . rawurlencode( olympia_map_query() ) . '&output=embed';
?>

<section class="hero" id="hero">
	<div class="wrap hero__grid">
		<div>
			<span class="eyebrow">House cleaning Melbourne</span>
			<h1>Come home to a clean, fresh house</h1>
			<p class="hero__lead">Olympia Cleaning House looks after Melbourne homes with careful, reliable cleaning. Choose your hours, pick a time and book online in about two minutes.</p>
			<ul class="hero__points">
				<li>Regular cleans from $<?php echo esc_html( $rate ); ?> per hour</li>
				<li>See your price before you book</li>
				<li><?php echo olympia_pays_online() ? 'Secure online payment' : 'Pay after the clean'; ?></li>
			</ul>
			<div class="btn-row">
				<a class="btn" href="<?php echo esc_url( $book ); ?>">Book Now</a>
				<a class="btn btn--ghost" href="<?php echo esc_url( olympia_page_url( 'services' ) ); ?>">See services</a>
			</div>
		</div>
		<div class="media"><?php echo olympia_slot_image( 'hero', 'A bright, freshly cleaned living room', true ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	</div>
</section>

<section class="section" id="services">
	<div class="wrap">
		<div class="section__head">
			<span class="eyebrow">Our services</span>
			<h2>A clean for every kind of home</h2>
			<p>From weekly upkeep to a one-time reset. Not sure which one you need? Start with a regular clean and tell us what matters most.</p>
		</div>
		<?php echo do_shortcode( '[olympia_services_list]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
</section>

<section class="section section--soft" id="how-it-works">
	<div class="wrap">
		<div class="section__head">
			<span class="eyebrow">How it works</span>
			<h2>Three easy steps</h2>
		</div>
		<ol class="steps">
			<li><h3>Tell us about your home</h3><p>Choose a service, the number of hours and any extras. Your price updates as you go.</p></li>
			<li><h3>Pick a day and time</h3><p>Select a date and a time slot that suits you, then enter your address and contact details.</p></li>
			<li><h3>Relax while we clean</h3><p>We arrive with the equipment and products, and clean your home. <?php echo olympia_pays_online() ? 'You pay securely online when you book.' : 'You pay once the job is done.'; ?></p></li>
		</ol>
	</div>
</section>

<section class="section" id="why-us">
	<div class="wrap">
		<div class="section__head">
			<span class="eyebrow">Why choose us</span>
			<h2>Careful cleaning, simple booking</h2>
		</div>
		<ul class="grid grid--4 why" style="padding:0;margin:0">
			<li class="card"><h3>Clear pricing</h3><p>Hours multiplied by the hourly rate. No surprises on the day.</p></li>
			<li class="card"><h3>Local team</h3><p>We are based in Melbourne and know the suburbs we serve.</p></li>
			<li class="card"><h3>Supplies included</h3><p>We bring the products and equipment so you do not have to.</p></li>
			<li class="card"><h3>Flexible bookings</h3><p>Weekly, fortnightly, monthly or a single visit. Change it when life changes.</p></li>
		</ul>
	</div>
</section>

<section class="section section--soft" id="reviews">
	<div class="wrap">
		<div class="section__head">
			<span class="eyebrow">Reviews</span>
			<h2>What customers say</h2>
			<p>Sample reviews shown until real customer reviews are added.</p>
		</div>
		<div class="grid grid--3">
			<figure class="card review"><div class="stars" aria-label="5 out of 5 stars"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg></div><p>&ldquo;Placeholder review. The home felt brand new after the visit and booking was easy.&rdquo;</p><footer>Customer name, Suburb</footer></figure>
			<figure class="card review"><div class="stars" aria-label="5 out of 5 stars"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg></div><p>&ldquo;Placeholder review. On time, polite and thorough in the kitchen and bathrooms.&rdquo;</p><footer>Customer name, Suburb</footer></figure>
			<figure class="card review"><div class="stars" aria-label="5 out of 5 stars"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M10 1.5l2.6 5.6 6.1.7-4.5 4.2 1.2 6L10 15l-5.4 3 1.2-6L1.3 7.8l6.1-.7z" fill="currentColor"/></svg></div><p>&ldquo;Placeholder review. We now book a fortnightly clean and it has made weekends easier.&rdquo;</p><footer>Customer name, Suburb</footer></figure>
		</div>
	</div>
</section>

<section class="section" id="service-area">
	<div class="wrap split">
		<div>
			<span class="eyebrow">Service area</span>
			<h2>Cleaning across Melbourne</h2>
			<p><?php echo esc_html( olympia_service_area_text() ); ?>.</p>
			<p>Enter your postcode or suburb in the booking form and we will confirm straight away whether we cover you.</p>
			<p><a class="btn btn--blue" href="<?php echo esc_url( $book ); ?>">Check my area and book</a></p>
		</div>
		<div class="map">
			<!-- Keyless Google Maps embed, lazy-loaded. -->
			<iframe title="Map of our Melbourne service area" src="<?php echo esc_url( $map ); ?>" width="600" height="300" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
		</div>
	</div>
</section>

<section class="section section--soft faq" id="faq">
	<div class="wrap" style="max-width:800px">
		<div class="section__head">
			<span class="eyebrow">FAQ</span>
			<h2>Common questions</h2>
		</div>
		<details><summary>Do I need to be home?</summary><p>No. Many customers leave access instructions in the booking form. If you prefer to be home, that is fine too.</p></details>
		<details><summary>What do I need to provide?</summary><p>Nothing. We bring the products and equipment. If you want us to use a particular product, tell us in the booking notes.</p></details>
		<details><summary>How is the price worked out?</summary><p>The price is the number of hours multiplied by the hourly rate, plus any extras with a set price. You see the total before you confirm. The minimum booking is <?php echo esc_html( $b['min_hours'] ); ?> hours.</p></details>
		<details><summary>When do I pay?</summary><p><?php echo olympia_pays_online() ? 'You pay securely online by card when you confirm your booking.' : 'You pay after the clean. We will confirm the payment options when you book.'; ?></p></details>
		<details><summary>How many hours should I book?</summary><p>As a guide, a small unit takes 2 to 3 hours and a family home 3 to 5 hours. Contact us if you are unsure and we will help you decide.</p></details>
		<details><summary>Can I change or cancel a booking?</summary><p>Yes. Contact us as early as you can. See our <a href="<?php echo esc_url( olympia_page_url( 'terms' ) ); ?>">terms</a> for details.</p></details>
	</div>
</section>

<section class="section cta" id="book-now">
	<div class="wrap">
		<h2>Ready for a spotless home?</h2>
		<p>Book your house clean online, or get in touch if you have a question first.</p>
		<div class="btn-row">
			<a class="btn" href="<?php echo esc_url( $book ); ?>">Book Now</a>
			<a class="btn btn--ghost" href="<?php echo esc_url( olympia_page_url( 'contact' ) ); ?>">Contact us</a>
		</div>
	</div>
</section>

<?php get_footer();
