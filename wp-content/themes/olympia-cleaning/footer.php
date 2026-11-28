<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$b = olympia_biz();
?>
</main>
<footer class="site-footer">
	<div class="wrap">
		<div class="footer-grid">
			<div>
				<h2><?php bloginfo( 'name' ); ?></h2>
				<p>Friendly, reliable house cleaning in Melbourne.</p>
				<p><?php echo esc_html( $b['business_abn'] ); ?></p>
			</div>
			<div>
				<h2>Links</h2>
				<?php
				wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'fallback_cb' => 'olympia_fallback_menu', 'depth' => 1 ) );
				?>
			</div>
			<div>
				<h2>Service area</h2>
				<p><?php echo esc_html( olympia_service_area_text() ); ?></p>
				<p><a href="<?php echo esc_url( olympia_book_url() ); ?>">Check your suburb when you book</a></p>
			</div>
			<div>
				<h2>Get in touch</h2>
				<ul>
					<li><a href="<?php echo esc_url( olympia_phone_href() ); ?>"><?php echo esc_html( $b['business_phone'] ); ?></a></li>
					<li><a href="mailto:<?php echo esc_attr( $b['business_email'] ); ?>"><?php echo esc_html( $b['business_email'] ); ?></a></li>
					<li><a href="<?php echo esc_url( olympia_whatsapp_url() ); ?>" rel="noopener" target="_blank">WhatsApp</a></li>
					<?php if ( ! empty( $b['facebook'] ) ) : ?><li><a href="<?php echo esc_url( $b['facebook'] ); ?>" rel="noopener" target="_blank">Facebook</a></li><?php endif; ?>
					<?php if ( ! empty( $b['instagram'] ) ) : ?><li><a href="<?php echo esc_url( $b['instagram'] ); ?>" rel="noopener" target="_blank">Instagram</a></li><?php endif; ?>
				</ul>
			</div>
		</div>
		<div class="footer-bottom">
			&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>.
			<a href="<?php echo esc_url( olympia_page_url( 'privacy-policy' ) ); ?>">Privacy Policy</a> |
			<a href="<?php echo esc_url( olympia_page_url( 'terms' ) ); ?>">Terms</a>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
