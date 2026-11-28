<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<section class="page-hero"><div class="wrap"><h1><?php echo is_404() ? 'Page not found' : esc_html( get_the_title() ?: get_bloginfo( 'name' ) ); ?></h1></div></section>
<div class="page-body"><div class="wrap"><div class="entry">
<?php
if ( is_404() ) {
	echo '<p>Sorry, we could not find that page. <a href="' . esc_url( home_url( '/' ) ) . '">Back to the home page</a> or <a href="' . esc_url( olympia_book_url() ) . '">book a clean</a>.</p>';
} elseif ( have_posts() ) {
	while ( have_posts() ) {
		the_post();
		echo '<article><h2><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h2>';
		the_excerpt();
		echo '</article>';
	}
	the_posts_pagination();
} else {
	echo '<p>Nothing here yet.</p>';
}
?>
</div></div></div>
<?php get_footer();
