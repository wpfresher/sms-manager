<?php

namespace SMSManager\Admin\ListTables;

use SMSManager\Logs;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * The SMS log table.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class LogsTable extends \WP_List_Table {

	/**
	 * Constructor.
	 *
	 * @since 2.0.0
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'smsm-log',
				'plural'   => 'smsm-logs',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Get a filter from the request.
	 *
	 * @param string $key The query key.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	protected function get_filter( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
		return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	/**
	 * Get the columns.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'        => '<input type="checkbox" />',
			'date'      => __( 'Date', 'sms-manager' ),
			'recipient' => __( 'To', 'sms-manager' ),
			'message'   => __( 'Message', 'sms-manager' ),
			'status'    => __( 'Status', 'sms-manager' ),
			'gateway'   => __( 'Gateway', 'sms-manager' ),
			'source'    => __( 'Source', 'sms-manager' ),
		);
	}

	/**
	 * Load the rows.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function prepare_items() {
		$per_page = $this->get_items_per_page( 'smsm_logs_per_page', 20 );
		$args     = array(
			'status'    => sanitize_key( $this->get_filter( 'status' ) ),
			'gateway'   => sanitize_key( $this->get_filter( 'gateway' ) ),
			'search'    => $this->get_filter( 's' ),
			'object_id' => absint( $this->get_filter( 'order_id' ) ),
			'date_from' => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $this->get_filter( 'date_from' ) ) ? $this->get_filter( 'date_from' ) : '',
			'date_to'   => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $this->get_filter( 'date_to' ) ) ? $this->get_filter( 'date_to' ) : '',
			'per_page'  => $per_page,
			'page'      => $this->get_pagenum(),
		);

		if ( $args['object_id'] ) {
			$args['object_type'] = 'order';
		}

		$this->items = Logs::query( $args );
		$total       = Logs::query( array_merge( $args, array( 'count' => true ) ) );

		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
			)
		);
	}

	/**
	 * Status filter links.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	protected function get_views() {
		$current = $this->get_filter( 'status' );
		$views   = array(
			'all' => sprintf(
				'<a href="%1$s"%2$s>%3$s</a>',
				esc_url( smsm_admin_url( 'logs' ) ),
				'' === $current ? ' class="current" aria-current="page"' : '',
				esc_html__( 'All', 'sms-manager' )
			),
		);

		foreach ( Logs::get_statuses() as $status => $label ) {
			$views[ $status ] = sprintf(
				'<a href="%1$s"%2$s>%3$s</a>',
				esc_url( smsm_admin_url( 'logs', array( 'status' => $status ) ) ),
				$status === $current ? ' class="current" aria-current="page"' : '',
				esc_html( $label )
			);
		}

		return $views;
	}

	/**
	 * Bulk actions. Printed with custom names because the form posts to admin-post.php, which uses `action`.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array(
			'resend' => __( 'Send again', 'sms-manager' ),
			'delete' => __( 'Delete', 'sms-manager' ),
		);
	}

	/**
	 * Print the bulk action selector.
	 *
	 * @param string $which top or bottom.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	protected function bulk_actions( $which = '' ) {
		$name = 'top' === $which ? 'log_action' : 'log_action2';
		echo '<label for="' . esc_attr( $name ) . '" class="screen-reader-text">' . esc_html__( 'Select bulk action', 'sms-manager' ) . '</label>';
		echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '">';
		echo '<option value="-1">' . esc_html__( 'Bulk actions', 'sms-manager' ) . '</option>';
		foreach ( $this->get_bulk_actions() as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		submit_button( __( 'Apply', 'sms-manager' ), 'action', '', false, array( 'id' => 'doaction' . ( 'top' === $which ? '' : '2' ) ) );
	}

	/**
	 * Gateway and date filters.
	 *
	 * @param string $which top or bottom.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$gateway = $this->get_filter( 'gateway' );
		?>
		<div class="alignleft actions">
			<label class="screen-reader-text" for="smsm-filter-gateway"><?php esc_html_e( 'Filter by gateway', 'sms-manager' ); ?></label>
			<select id="smsm-filter-gateway" name="gateway" form="smsm-log-filters">
				<option value=""><?php esc_html_e( 'All gateways', 'sms-manager' ); ?></option>
				<option value="test" <?php selected( $gateway, 'test' ); ?>><?php esc_html_e( 'Test mode', 'sms-manager' ); ?></option>
				<?php foreach ( smsm_gateways()->get_all() as $id => $item ) : ?>
					<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $gateway, $id ); ?>><?php echo esc_html( $item->get_name() ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="screen-reader-text" for="smsm-filter-from"><?php esc_html_e( 'From date', 'sms-manager' ); ?></label>
			<input type="date" id="smsm-filter-from" name="date_from" value="<?php echo esc_attr( $this->get_filter( 'date_from' ) ); ?>" form="smsm-log-filters">
			<label class="screen-reader-text" for="smsm-filter-to"><?php esc_html_e( 'To date', 'sms-manager' ); ?></label>
			<input type="date" id="smsm-filter-to" name="date_to" value="<?php echo esc_attr( $this->get_filter( 'date_to' ) ); ?>" form="smsm-log-filters">
			<button type="submit" class="button" form="smsm-log-filters"><?php esc_html_e( 'Filter', 'sms-manager' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Message shown when there are no rows.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No SMS found.', 'sms-manager' );
	}

	/**
	 * Checkbox column.
	 *
	 * @param object $item The row.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	protected function column_cb( $item ) {
		return '<input type="checkbox" name="log[]" value="' . esc_attr( $item->id ) . '" />';
	}

	/**
	 * Date column with the row actions.
	 *
	 * @param object $item The row.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	protected function column_date( $item ) {
		$base    = array(
			'action'   => 'smsm_log_action',
			'log[]'    => $item->id,
			'_wpnonce' => wp_create_nonce( 'smsm_log_action' ),
		);
		$actions = array();

		if ( empty( $item->meta['sensitive'] ) ) {
			$actions['resend'] = '<a href="' . esc_url( add_query_arg( array_merge( $base, array( 'log_action' => 'resend' ) ), admin_url( 'admin-post.php' ) ) ) . '">' . esc_html__( 'Send again', 'sms-manager' ) . '</a>';
		}

		$actions['delete'] = '<a href="' . esc_url( add_query_arg( array_merge( $base, array( 'log_action' => 'delete' ) ), admin_url( 'admin-post.php' ) ) ) . '" class="submitdelete">' . esc_html__( 'Delete', 'sms-manager' ) . '</a>';

		return esc_html( get_date_from_gmt( $item->created_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) . $this->row_actions( $actions );
	}

	/**
	 * Recipient column.
	 *
	 * @param object $item The row.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	protected function column_recipient( $item ) {
		return '<span class="smsm-phone">' . esc_html( $item->recipient ) . '</span>';
	}

	/**
	 * Message column, with the gateway error under it.
	 *
	 * @param object $item The row.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	protected function column_message( $item ) {
		$html = '<div class="smsm-log-message">' . nl2br( esc_html( $item->message ) ) . '</div>';

		if ( $item->segments ) {
			/* translators: %d: number of SMS parts */
			$html .= '<span class="smsm-log-meta">' . esc_html( sprintf( _n( '%d SMS part', '%d SMS parts', $item->segments, 'sms-manager' ), $item->segments ) ) . '</span>';
		}

		if ( ! empty( $item->error ) ) {
			$html .= '<p class="smsm-log-error"><strong>' . esc_html__( 'Gateway response:', 'sms-manager' ) . '</strong> ' . esc_html( $item->error ) . '</p>';
		}

		return $html;
	}

	/**
	 * Status column.
	 *
	 * @param object $item The row.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	protected function column_status( $item ) {
		$statuses = Logs::get_statuses();
		$label    = isset( $statuses[ $item->status ] ) ? $statuses[ $item->status ] : $item->status;
		$html     = '<span class="smsm-status smsm-status--' . esc_attr( $item->status ) . '">' . esc_html( $label ) . '</span>';

		if ( $item->attempts > 1 ) {
			/* translators: %d: number of attempts */
			$html .= '<br><span class="smsm-log-meta">' . esc_html( sprintf( __( '%d attempts', 'sms-manager' ), $item->attempts ) ) . '</span>';
		}

		return $html;
	}

	/**
	 * Gateway column.
	 *
	 * @param object $item The row.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	protected function column_gateway( $item ) {
		if ( '' === $item->gateway ) {
			return '&ndash;';
		}

		$gateway = smsm_gateways()->get( $item->gateway );
		$name    = $gateway ? $gateway->get_name() : $item->gateway;

		/**
		 * Filter the gateway name shown in the log.
		 *
		 * @param string $name The name.
		 * @param object $item The log row.
		 *
		 * @since 2.1.0
		 */
		$html = esc_html( (string) apply_filters( 'smsm_log_gateway_name', $name, $item ) );

		if ( '' !== $item->gateway_message_id ) {
			$html .= '<br><code class="smsm-log-meta">' . esc_html( $item->gateway_message_id ) . '</code>';
		}

		return $html;
	}

	/**
	 * Source column: what triggered the SMS, linked to the order.
	 *
	 * @param object $item The row.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	protected function column_source( $item ) {
		$html = esc_html( self::get_context_label( $item->context ) );

		if ( 'order' === $item->object_type && $item->object_id && function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( $item->object_id );
			if ( $order ) {
				/* translators: %s: order number */
				$html .= '<br><a href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html( sprintf( __( 'Order #%s', 'sms-manager' ), $order->get_order_number() ) ) . '</a>';
			}
		} elseif ( 'user' === $item->object_type && $item->object_id ) {
			$user = get_userdata( $item->object_id );
			$link = $user ? get_edit_user_link( $user->ID ) : '';
			if ( $link ) {
				$html .= '<br><a href="' . esc_url( $link ) . '">' . esc_html( $user->display_name ) . '</a>';
			}
		} elseif ( in_array( $item->object_type, array( 'product', 'cf7_form' ), true ) && $item->object_id ) {
			// A variation is edited on its product.
			$parent = wp_get_post_parent_id( $item->object_id );
			$link   = 'product' === $item->object_type ? get_edit_post_link( $parent ? $parent : $item->object_id ) : admin_url( 'admin.php?page=wpcf7&action=edit&post=' . $item->object_id );
			$title  = get_the_title( $item->object_id );
			if ( $link && '' !== $title ) {
				$html .= '<br><a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a>';
			}
		}

		return $html;
	}

	/**
	 * Get a readable label for a log context.
	 *
	 * @param string $context The context.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public static function get_context_label( $context ) {
		$labels = array(
			'test'         => __( 'Test SMS', 'sms-manager' ),
			'manual'       => __( 'Sent by hand', 'sms-manager' ),
			'order_note'   => __( 'Order note', 'sms-manager' ),
			'otp_login'    => __( 'Login code', 'sms-manager' ),
			'otp_reset'    => __( 'Password reset code', 'sms-manager' ),
			'otp_register' => __( 'Registration code', 'sms-manager' ),
			'otp_link'     => __( 'Phone number check', 'sms-manager' ),
			'new_user'     => __( 'New user', 'sms-manager' ),
			'welcome'      => __( 'Welcome SMS', 'sms-manager' ),
			'low_stock'    => __( 'Low stock', 'sms-manager' ),
			'out_of_stock' => __( 'Out of stock', 'sms-manager' ),
			'cf7_admin'    => __( 'Contact form', 'sms-manager' ),
			'cf7_visitor'  => __( 'Contact form, to the visitor', 'sms-manager' ),
			'rest_api'     => __( 'REST API', 'sms-manager' ),
			'wp_cli'       => __( 'WP-CLI', 'sms-manager' ),
		);

		if ( isset( $labels[ $context ] ) ) {
			return $labels[ $context ];
		}

		if ( 0 === strpos( $context, 'order_' ) || 0 === strpos( $context, 'admin_' ) ) {
			$status = substr( $context, strpos( $context, '_' ) + 1 );
			$name   = function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $status ) : $status;

			return 0 === strpos( $context, 'admin_' )
				/* translators: %s: order status */
				? sprintf( __( 'Admin: %s', 'sms-manager' ), $name )
				/* translators: %s: order status */
				: sprintf( __( 'Order: %s', 'sms-manager' ), $name );
		}

		/**
		 * Filter the label of a custom log context.
		 *
		 * @param string $label   The label.
		 * @param string $context The context.
		 *
		 * @since 2.0.0
		 */
		return (string) apply_filters( 'smsm_log_context_label', $context, $context );
	}
}
