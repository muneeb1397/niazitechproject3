<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
while ( have_posts() ) :
	the_post();
	$wide = in_array( get_post_field( 'post_name' ), array( 'book', 'services' ), true );
	?>
<section class="page-hero"><div class="wrap"><h1><?php the_title(); ?></h1></div></section>
<div class="page-body"><div class="wrap"><div class="entry<?php echo $wide ? ' entry--wide' : ''; ?>">
	<?php the_content(); ?>
</div></div></div>
	<?php
endwhile;
get_footer();
