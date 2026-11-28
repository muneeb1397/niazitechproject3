<?php
/**
 * Setup routine: creates pages from content/pages/*.html, builds menus, sets the front page and
 * permalinks. Safe to run again: existing pages are kept unless $overwrite is true.
 * Run from Tools > Olympia Setup, on theme activation, or from PHP: olympia_run_setup().
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function olympia_setup_pages() {
	return array(
		'home'           => array( 'title' => 'Home', 'menu' => false ),
		'services'       => array( 'title' => 'Services', 'menu' => true ),
		'book'           => array( 'title' => 'Book Online', 'menu' => true ),
		'about'          => array( 'title' => 'About Us', 'menu' => true ),
		'contact'        => array( 'title' => 'Contact', 'menu' => true ),
		'privacy-policy' => array( 'title' => 'Privacy Policy', 'menu' => false ),
		'terms'          => array( 'title' => 'Terms', 'menu' => false ),
	);
}

function olympia_run_setup( $overwrite = false ) {
	$log = array();
	$ids = array();
	foreach ( olympia_setup_pages() as $slug => $def ) {
		$file    = get_template_directory() . '/content/pages/' . $slug . '.html';
		$content = file_exists( $file ) ? file_get_contents( $file ) : '';
		$page    = get_page_by_path( $slug );
		// WordPress creates a draft privacy page on install. Replace that draft with ours.
		$core_draft = $page && 'draft' === $page->post_status && (int) get_option( 'wp_page_for_privacy_policy' ) === (int) $page->ID;
		if ( $page && ! $overwrite && ! $core_draft ) {
			$ids[ $slug ] = $page->ID;
			$log[]        = "Kept page $slug";
			continue;
		}
		$args = array(
			'post_title'   => $def['title'],
			'post_name'    => $slug,
			'post_content' => $content,
			'post_status'  => 'publish',
			'post_type'    => 'page',
		);
		if ( $page ) {
			$args['ID'] = $page->ID;
			$id         = wp_update_post( wp_slash( $args ) );
			$log[]      = "Updated page $slug";
		} else {
			$id    = wp_insert_post( wp_slash( $args ) );
			$log[] = "Created page $slug";
		}
		if ( $id && ! is_wp_error( $id ) ) {
			$ids[ $slug ] = $id;
		}
	}

	if ( ! empty( $ids['privacy-policy'] ) ) {
		update_option( 'wp_page_for_privacy_policy', $ids['privacy-policy'] );
	}
	if ( ! empty( $ids['home'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
	}
	if ( get_option( 'permalink_structure' ) !== '/%postname%/' ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$log[] = 'Set permalinks to post name';
	}
	if ( 'Just another WordPress site' === get_option( 'blogdescription' ) || '' === get_option( 'blogdescription' ) ) {
		update_option( 'blogdescription', 'House cleaning in Melbourne' );
	}
	if ( in_array( get_option( 'blogname' ), array( '', 'My WordPress Website', 'WordPress' ), true ) || 0 === strpos( (string) get_option( 'blogname' ), 'My WordPress' ) ) {
		update_option( 'blogname', 'Olympia Cleaning House' );
	}

	// Menus.
	$locations = get_theme_mod( 'nav_menu_locations', array() );
	$primary   = olympia_setup_menu( 'Olympia Primary', $ids, true );
	$footer    = olympia_setup_menu( 'Olympia Footer', $ids, false );
	if ( $primary ) {
		$locations['primary'] = $primary;
	}
	if ( $footer ) {
		$locations['footer'] = $footer;
	}
	set_theme_mod( 'nav_menu_locations', $locations );

	flush_rewrite_rules();
	update_option( 'olympia_setup_done', time() );
	return $log;
}

function olympia_setup_menu( $name, $ids, $primary ) {
	$menu = wp_get_nav_menu_object( $name );
	if ( $menu ) {
		return (int) $menu->term_id;
	}
	$menu_id = wp_create_nav_menu( $name );
	if ( is_wp_error( $menu_id ) ) {
		return 0;
	}
	$order = $primary
		? array( 'services' => 'Services', 'book' => 'Book Online', 'about' => 'About Us', 'contact' => 'Contact' )
		: array( 'services' => 'Services', 'about' => 'About Us', 'contact' => 'Contact', 'privacy-policy' => 'Privacy Policy', 'terms' => 'Terms' );
	$pos = 1;
	foreach ( $order as $slug => $label ) {
		if ( empty( $ids[ $slug ] ) ) {
			continue;
		}
		wp_update_nav_menu_item( $menu_id, 0, array(
			'menu-item-title'     => $label,
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $ids[ $slug ],
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
			'menu-item-position'  => $pos++,
		) );
	}
	return (int) $menu_id;
}

add_action( 'after_switch_theme', function () {
	if ( ! get_option( 'olympia_setup_done' ) ) {
		olympia_run_setup();
	}
} );

add_action( 'admin_menu', function () {
	add_management_page( 'Olympia Setup', 'Olympia Setup', 'manage_options', 'olympia-setup', 'olympia_setup_page' );
} );

function olympia_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$log = null;
	if ( isset( $_POST['olympia_setup_run'] ) && check_admin_referer( 'olympia_setup' ) ) {
		$log = olympia_run_setup( ! empty( $_POST['olympia_overwrite'] ) );
	}
	?>
	<div class="wrap">
		<h1>Olympia Setup</h1>
		<p>Creates the Home, Services, Book Online, About Us, Contact, Privacy Policy and Terms pages, the Primary and Footer menus, sets the front page and uses post name permalinks.</p>
		<?php if ( null !== $log ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( implode( '. ', $log ) ); ?>.</p></div>
		<?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'olympia_setup' ); ?>
			<p><label><input type="checkbox" name="olympia_overwrite" value="1"> Replace the content of existing pages with the theme defaults (your edits will be lost)</label></p>
			<p><button class="button button-primary" type="submit" name="olympia_setup_run" value="1">Run setup</button></p>
		</form>
	</div>
	<?php
}
