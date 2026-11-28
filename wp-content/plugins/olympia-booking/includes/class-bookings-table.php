<?php
/**
 * Bookings list table with status views, date filter and search.
 * Loaded on demand because WP_List_Table is only available in admin.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Olympia_Bookings_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct( array( 'singular' => 'booking', 'plural' => 'bookings', 'ajax' => false ) );
	}

	public function get_columns() {
		return array(
			'reference' => 'Reference',
			'customer'  => 'Customer',
			'service'   => 'Service',
			'when'      => 'Date and time',
			'hours'     => 'Hours',
			'total'     => 'Total',
			'payment'   => 'Payment',
			'status'    => 'Status',
		);
	}

	protected function get_sortable_columns() {
		return array( 'when' => array( 'when', true ), 'reference' => array( 'reference', false ) );
	}

	private function current_status() {
		$st = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		return isset( olympia_statuses()[ $st ] ) ? $st : '';
	}

	protected function get_views() {
		$cur   = $this->current_status();
		$views = array();
		$all   = array( '' => 'All' ) + olympia_statuses();
		foreach ( $all as $k => $label ) {
			$url          = olympia_bookings_url( $k ? array( 'status' => $k ) : array() );
			$views[ $k ?: 'all' ] = sprintf( '<a href="%s"%s>%s</a>', esc_url( $url ), $cur === $k ? ' class="current"' : '', esc_html( $label ) );
		}
		return $views;
	}

	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
		$to   = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		echo '<div class="alignleft actions">From <input type="date" name="from" value="' . esc_attr( $from ) . '"> To <input type="date" name="to" value="' . esc_attr( $to ) . '">';
		if ( $this->current_status() ) {
			echo '<input type="hidden" name="status" value="' . esc_attr( $this->current_status() ) . '">';
		}
		submit_button( 'Filter', '', 'filter_action', false );
		echo '</div>';
	}

	public function prepare_items() {
		$per   = 20;
		$paged = max( 1, isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 );
		$meta  = array( 'relation' => 'AND' );
		if ( $this->current_status() ) {
			$meta[] = array( 'key' => '_olympia_status', 'value' => $this->current_status() );
		}
		$from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
		$to   = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		if ( olympia_valid_date( $from ) ) {
			$meta[] = array( 'key' => '_olympia_date', 'value' => $from, 'compare' => '>=' );
		}
		if ( olympia_valid_date( $to ) ) {
			$meta[] = array( 'key' => '_olympia_date', 'value' => $to, 'compare' => '<=' );
		}
		$args = array(
			'post_type'      => 'olympia_booking',
			'post_status'    => 'any',
			'posts_per_page' => $per,
			'paged'          => $paged,
			'meta_query'     => $meta,
		);
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
		$order   = ( isset( $_GET['order'] ) && 'asc' === strtolower( sanitize_key( wp_unslash( $_GET['order'] ) ) ) ) ? 'ASC' : 'DESC';
		if ( 'when' === $orderby ) {
			$args['meta_key'] = '_olympia_date';
			$args['orderby']  = 'meta_value';
			$args['order']    = $order;
		} else {
			$args['orderby'] = 'ID';
			$args['order']   = $order;
		}
		if ( ! empty( $_GET['s'] ) ) {
			$term = sanitize_text_field( wp_unslash( $_GET['s'] ) );
			$args['meta_query'][] = array(
				'relation' => 'OR',
				array( 'key' => '_olympia_name', 'value' => $term, 'compare' => 'LIKE' ),
				array( 'key' => '_olympia_email', 'value' => $term, 'compare' => 'LIKE' ),
				array( 'key' => '_olympia_phone', 'value' => $term, 'compare' => 'LIKE' ),
				array( 'key' => '_olympia_suburb', 'value' => $term, 'compare' => 'LIKE' ),
			);
		}
		$q = new WP_Query( $args );
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
		$this->items           = array();
		foreach ( $q->posts as $post ) {
			$this->items[] = olympia_get_booking( $post->ID );
		}
		$this->set_pagination_args( array( 'total_items' => (int) $q->found_posts, 'per_page' => $per ) );
	}

	protected function column_default( $b, $col ) {
		return '';
	}

	protected function column_reference( $b ) {
		$edit    = olympia_bookings_url( array( 'action' => 'edit', 'booking' => $b['id'] ) );
		$actions = array( 'edit' => '<a href="' . esc_url( $edit ) . '">View / Edit</a>' );
		if ( 'cancelled' !== $b['status'] ) {
			$cancel            = wp_nonce_url( admin_url( 'admin-post.php?action=olympia_cancel_booking&booking=' . (int) $b['id'] ), 'olympia_cancel_booking_' . $b['id'] );
			$actions['cancel'] = '<a href="' . esc_url( $cancel ) . '" onclick="return confirm(\'Cancel this booking?\');">Cancel</a>';
		}
		return '<strong><a href="' . esc_url( $edit ) . '">' . esc_html( $b['reference'] ) . '</a></strong>' . $this->row_actions( $actions );
	}

	protected function column_customer( $b ) {
		return esc_html( $b['name'] ) . '<br><small>' . esc_html( $b['phone'] . ' | ' . $b['suburb'] . ' ' . $b['postcode'] ) . '</small>';
	}

	protected function column_service( $b ) {
		return esc_html( $b['service_label'] );
	}

	protected function column_when( $b ) {
		return esc_html( $b['date'] . ' ' . $b['slot'] );
	}

	protected function column_hours( $b ) {
		return esc_html( $b['hours'] );
	}

	protected function column_total( $b ) {
		return esc_html( olympia_money( $b['total'] ) ) . ( $b['tbc'] ? ' <small>+TBC</small>' : '' );
	}

	protected function column_payment( $b ) {
		return esc_html( $b['payment_method'] . ' / ' . $b['payment_status'] );
	}

	protected function column_status( $b ) {
		$all = olympia_statuses();
		return esc_html( isset( $all[ $b['status'] ] ) ? $all[ $b['status'] ] : $b['status'] );
	}
}
