<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#1E88E5">
<script>document.documentElement.className+=' js';</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content">Skip to content</a>
<header class="site-header">
	<div class="wrap site-header__bar">
		<a class="site-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?> home">
			<img src="<?php echo esc_url( olympia_logo_url() ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="220" height="48">
		</a>
		<nav id="primary-nav" class="primary-nav" aria-label="Primary">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'fallback_cb'    => 'olympia_fallback_menu',
				'depth'          => 1,
			) );
			?>
		</nav>
		<div class="site-header__actions">
			<a class="btn btn--sm" href="<?php echo esc_url( olympia_book_url() ); ?>">Book Now</a>
			<button class="nav-toggle" type="button" aria-controls="primary-nav" aria-expanded="false"><span class="screen-reader-text">Menu</span><span class="nav-toggle__bars" aria-hidden="true"></span></button>
		</div>
	</div>
</header>
<main id="content">
