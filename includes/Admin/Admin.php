<?php

namespace SMSManager\Admin;

use SMSManager\Gateways\Gateway;
use SMSManager\Logs;
use SMSManager\Notifications\Stock;
use SMSManager\Notifications\WooCommerce;
use SMSManager\Notifications\WordPress;
use SMSManager\Sender;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The SMS Manager admin menu, screens and form handlers.
 *
 * Every form posts to admin-post.php and checks the capability first, then the nonce.
 *
 * @since 1.0.0
 * @package SMSManager
 */
class Admin {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'redirect_old_settings_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'admin_notices', array( $this, 'status_notices' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SMSM_FILE ), array( $this, 'action_links' ) );
		add_filter( 'set-screen-option', array( $this, 'set_screen_option' ), 10, 3 );

		add_action( 'admin_post_smsm_save_settings', array( $this, 'save_settings' ) );
		add_action( 'admin_post_smsm_save_gateways', array( $this, 'save_gateways' ) );
		add_action( 'admin_post_smsm_save_notifications', array( $this, 'save_notifications' ) );
		add_action( 'admin_post_smsm_send_test', array( $this, 'send_test' ) );
		add_action( 'admin_post_smsm_log_action', array( $this, 'log_action' ) );
	}

	/**
	 * Get the admin screen IDs of the plugin.
	 *
	 * @since 2.0.0
	 * @return string[]
	 */
	public static function get_screen_ids() {
		$ids = array();

		// Hook names depend on the translated menu title, so build them the way WordPress does.
		foreach ( array( 'sms-manager', 'smsm-notifications', 'smsm-gateways', 'smsm-logs', 'smsm-settings', 'smsm-setup' ) as $page ) {
			$hook = get_plugin_page_hookname( $page, 'sms-manager' === $page ? '' : 'sms-manager' );
			if ( $hook ) {
				$ids[] = $hook;
			}
		}

		/**
		 * Filter the screen IDs where SMS Manager loads its admin assets and notices.
		 *
		 * @param string[] $screen_ids Screen IDs.
		 *
		 * @since 2.0.0
		 */
		return (array) apply_filters( 'smsm_screen_ids', $ids );
	}

	/**
	 * Whether the current screen is an SMS Manager screen.
	 *
	 * @since 2.0.0
	 * @return bool
	 */
	public static function is_plugin_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && in_array( $screen->id, self::get_screen_ids(), true );
	}

	/**
	 * Register the menu.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function register_menu() {
		$capability = smsm_get_capability();

		add_menu_page(
			__( 'SMS Manager', 'sms-manager' ),
			__( 'SMS Manager', 'sms-manager' ),
			$capability,
			'sms-manager',
			array( $this, 'render_dashboard' ),
			'dashicons-smartphone',
			58
		);

		add_submenu_page( 'sms-manager', __( 'Dashboard', 'sms-manager' ), __( 'Dashboard', 'sms-manager' ), $capability, 'sms-manager', array( $this, 'render_dashboard' ) );
		add_submenu_page( 'sms-manager', __( 'Notifications', 'sms-manager' ), __( 'Notifications', 'sms-manager' ), $capability, 'smsm-notifications', array( $this, 'render_notifications' ) );
		add_submenu_page( 'sms-manager', __( 'Gateways', 'sms-manager' ), __( 'Gateways', 'sms-manager' ), $capability, 'smsm-gateways', array( $this, 'render_gateways' ) );
		$logs_hook = add_submenu_page( 'sms-manager', __( 'SMS Log', 'sms-manager' ), __( 'Logs', 'sms-manager' ), $capability, 'smsm-logs', array( $this, 'render_logs' ) );
		add_submenu_page( 'sms-manager', __( 'Settings', 'sms-manager' ), __( 'Settings', 'sms-manager' ), $capability, 'smsm-settings', array( $this, 'render_settings' ) );

		add_action( 'load-' . $logs_hook, array( $this, 'logs_screen_options' ) );

		/**
		 * Fires after the SMS Manager menu is registered. Add submenus with parent `sms-manager`.
		 *
		 * @since 2.0.0
		 */
		do_action( 'smsm_admin_menu' );
	}

	/**
	 * Send the 1.x settings URL to the new screens.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function redirect_old_settings_page() {
		global $pagenow;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect.
		if ( 'options-general.php' === $pagenow && isset( $_GET['page'] ) && 'sms-manager' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			wp_safe_redirect( smsm_admin_url( 'gateways' ) );
			exit;
		}
	}

	/**
	 * Load the admin assets on the plugin screens and the order screen.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function enqueue_scripts() {
		$screen   = get_current_screen();
		$is_order = $screen && in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true );

		if ( ! self::is_plugin_screen() && ! $is_order ) {
			return;
		}

		$css = SMSM_ASSETS_PATH . 'css/admin.asset.php';
		$js  = SMSM_ASSETS_PATH . 'js/admin.asset.php';
		$css = file_exists( $css ) ? require $css : array(
			'dependencies' => array(),
			'version'      => SMSM_VERSION,
		);
		$js  = file_exists( $js ) ? require $js : array(
			'dependencies' => array(),
			'version'      => SMSM_VERSION,
		);

		wp_enqueue_style( 'smsm-admin', SMSM_ASSETS_URL . 'css/admin.css', array(), $css['version'] );
		wp_style_add_data( 'smsm-admin', 'rtl', 'replace' );
		wp_enqueue_script( 'smsm-admin', SMSM_ASSETS_URL . 'js/admin.js', $js['dependencies'], $js['version'], true );
		wp_set_script_translations( 'smsm-admin', 'sms-manager', SMSM_PATH . 'languages' );

		wp_localize_script(
			'smsm-admin',
			'smsmAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'smsm_order_sms' ),
				'sample'  => self::get_sample_replacements(),
				'i18n'    => array(
					/* translators: 1: number of characters, 2: number of SMS parts, 3: encoding name */
					'counter' => __( '%1$d characters · %2$d SMS · %3$s', 'sms-manager' ),
					'gsm'     => __( 'GSM-7', 'sms-manager' ),
					'unicode' => __( 'Unicode', 'sms-manager' ),
					'sending' => __( 'Sending…', 'sms-manager' ),
					'empty'   => __( 'Write a message first.', 'sms-manager' ),
				),
			)
		);
	}

	/**
	 * Sample merge tag values for the live preview.
	 *
	 * @since 2.0.0
	 * @return array
	 */
	protected static function get_sample_replacements() {
		$total = function_exists( 'wc_price' ) ? smsm_to_plain_text( wc_price( 49.90 ) ) : '49.90';

		return array(
			'{first_name}'         => __( 'Alex', 'sms-manager' ),
			'{last_name}'          => __( 'Smith', 'sms-manager' ),
			'{display_name}'       => __( 'Alex Smith', 'sms-manager' ),
			'{username}'           => 'alex',
			'{user_email}'         => 'alex@example.com',
			'{user_role}'          => translate_user_role( 'Subscriber' ),
			'{product_name}'       => __( 'Coffee mug', 'sms-manager' ),
			'{product_sku}'        => 'MUG-01',
			'{stock_quantity}'     => '2',
			'{product_url}'        => home_url( '/product/coffee-mug/' ),
			'{order_number}'       => '1042',
			'{order_status}'       => __( 'Processing', 'sms-manager' ),
			'{order_total}'        => $total,
			'{total_amount}'       => '49.90',
			'{order_date}'         => date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
			'{billing_first_name}' => __( 'Alex', 'sms-manager' ),
			'{billing_last_name}'  => __( 'Smith', 'sms-manager' ),
			'{billing_phone}'      => '+15005550006',
			'{payment_method}'     => __( 'Cash on delivery', 'sms-manager' ),
			'{shipping_method}'    => __( 'Flat rate', 'sms-manager' ),
			'{order_items_count}'  => '2',
			'{customer_note}'      => __( 'Your parcel is on its way.', 'sms-manager' ),
			'{view_order_url}'     => home_url( '/my-account/view-order/1042/' ),
			'{site_name}'          => smsm_to_plain_text( get_bloginfo( 'name' ) ),
			'{site_url}'           => home_url( '/' ),
		);
	}

	/**
	 * Show test mode and "sending is off" banners on the plugin screens.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function status_notices() {
		if ( ! self::is_plugin_screen() || ! current_user_can( smsm_get_capability() ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( $screen && get_plugin_page_hookname( 'smsm-setup', 'sms-manager' ) === $screen->id ) {
			return;
		}

		if ( smsm_is_test_mode() ) {
			printf(
				'<div class="notice notice-warning smsm-test-banner"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
				esc_html__( 'Test mode is on.', 'sms-manager' ),
				esc_html__( 'Messages are written to the SMS log and are not sent.', 'sms-manager' ),
				esc_url( smsm_admin_url( 'gateways' ) ),
				esc_html__( 'Turn it off', 'sms-manager' )
			);
		}

		if ( ! smsm_is_enabled() ) {
			printf(
				'<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
				esc_html__( 'SMS sending is turned off, so no automatic SMS are sent.', 'sms-manager' ),
				esc_url( smsm_admin_url( 'settings' ) ),
				esc_html__( 'Turn it on', 'sms-manager' )
			);
		}
	}

	/**
	 * Add action links to the plugin.
	 *
	 * @param array $links The plugin action links.
	 *
	 * @since 1.4.0
	 * @return array
	 */
	public function action_links( $links ) {
		$action_links = array(
			'settings' => sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( smsm_admin_url() ),
				esc_html__( 'Settings', 'sms-manager' )
			),
		);

		return array_merge( $action_links, $links );
	}

	/**
	 * Add the per-page screen option to the log.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function logs_screen_options() {
		add_screen_option(
			'per_page',
			array(
				'default' => 20,
				'option'  => 'smsm_logs_per_page',
			)
		);
	}

	/**
	 * Save the log per-page screen option.
	 *
	 * @param mixed  $status The value to save, false to skip.
	 * @param string $option The option name.
	 * @param mixed  $value  The value.
	 *
	 * @since 2.0.0
	 * @return mixed
	 */
	public function set_screen_option( $status, $option, $value ) {
		return 'smsm_logs_per_page' === $option ? min( 200, max( 1, absint( $value ) ) ) : $status;
	}

	/**
	 * Render the dashboard.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function render_dashboard() {
		$this->check_access();

		$counts  = Logs::count_by_status( 30 );
		$gateway = smsm_gateways()->get_active();
		$recent  = Logs::query( array( 'per_page' => 5 ) );

		require __DIR__ . '/views/dashboard.php';
	}

	/**
	 * Render the notifications screen.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function render_notifications() {
		$this->check_access();

		$has_woocommerce = smsm_is_woocommerce_active();
		$statuses        = $has_woocommerce ? WooCommerce::get_statuses() : array();
		$settings        = smsm_get_notification_settings();
		$tabs            = self::get_notification_tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only tab switch.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$tab = isset( $tabs[ $tab ] ) ? $tab : (string) key( $tabs );

		$alerts_class = self::get_alerts_class( $tab );
		$merge_tags   = '' !== $alerts_class ? call_user_func( array( $alerts_class, 'get_merge_tags' ) ) : WooCommerce::get_merge_tags();

		require __DIR__ . '/views/notifications.php';
	}

	/**
	 * Get the tabs of the Notifications screen. The order and stock tabs need WooCommerce.
	 *
	 * @since 2.2.0
	 * @return array Tab ID => label.
	 */
	public static function get_notification_tabs() {
		$tabs = array();

		if ( smsm_is_woocommerce_active() ) {
			$tabs = array(
				'customer' => __( 'Customer SMS', 'sms-manager' ),
				'admin'    => __( 'Admin SMS', 'sms-manager' ),
				'other'    => __( 'Order notes', 'sms-manager' ),
				'stock'    => __( 'Stock', 'sms-manager' ),
			);
		}

		$tabs['wordpress'] = __( 'WordPress', 'sms-manager' ); // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Tab ID.

		return $tabs;
	}

	/**
	 * Get the class that holds the alerts of a tab.
	 *
	 * @param string $tab The tab ID.
	 *
	 * @since 2.2.0
	 * @return string The class name, or empty for the order tabs.
	 */
	protected static function get_alerts_class( $tab ) {
		if ( 'stock' === $tab ) {
			return Stock::class;
		}

		return 'wordpress' === $tab ? WordPress::class : ''; // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- Tab ID.
	}

	/**
	 * Render the gateways screen.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function render_gateways() {
		$this->check_access();

		$gateways = smsm_gateways()->get_all();
		$active   = (string) smsm_get_option( 'gateway' );

		require __DIR__ . '/views/gateways.php';
	}

	/**
	 * Render the log.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function render_logs() {
		$this->check_access();

		$table = new ListTables\LogsTable();
		$table->prepare_items();

		require __DIR__ . '/views/logs.php';
	}

	/**
	 * Render the settings screen.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function render_settings() {
		$this->check_access();

		/**
		 * Filter the tabs of the Settings screen. Render a custom tab with the `smsm_settings_tab_{tab}` action.
		 *
		 * @param array $tabs Tab ID => label.
		 *
		 * @since 2.0.0
		 */
		$tabs = (array) apply_filters( 'smsm_settings_tabs', array( 'general' => __( 'General', 'sms-manager' ) ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only tab switch.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		$tab = isset( $tabs[ $tab ] ) ? $tab : 'general';

		require __DIR__ . '/views/settings.php';
	}

	/**
	 * Whether the sidebar is printed by Admin::footer().
	 *
	 * @var bool
	 * @since 2.0.0
	 */
	protected static $sidebar = false;

	/**
	 * Open a screen: the full-width plugin header, the page heading and the layout.
	 * Close it with Admin::footer().
	 *
	 * @param string $title The screen title.
	 * @param array  $args  {
	 *     Optional. Screen options.
	 *
	 *     @type string $subtitle A short line under the title.
	 *     @type bool   $sidebar  Whether the screen has the sidebar. Default true.
	 * }
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function header( $title, $args = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Used by the view.
		$args = wp_parse_args(
			$args,
			array(
				'subtitle' => '',
				'sidebar'  => true,
			)
		);

		/**
		 * Filter whether an SMS Manager screen shows the sidebar.
		 *
		 * @param bool   $sidebar Whether to show the sidebar.
		 * @param string $title   The screen title.
		 *
		 * @since 2.0.0
		 */
		$args['sidebar'] = (bool) apply_filters( 'smsm_admin_sidebar', (bool) $args['sidebar'], $title );
		self::$sidebar   = $args['sidebar'];

		require __DIR__ . '/views/header.php';
	}

	/**
	 * Close a screen opened with Admin::header(), with the sidebar when it has one.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function footer() {
		$sidebar = self::$sidebar;

		require __DIR__ . '/views/footer.php';
	}

	/**
	 * Mark the plugin screens that use the full-width layout.
	 *
	 * @param string $classes Space-separated body classes.
	 *
	 * @since 2.0.0
	 * @return string
	 */
	public function body_class( $classes ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( self::is_plugin_screen() && ! ( $screen && get_plugin_page_hookname( 'smsm-setup', 'sms-manager' ) === $screen->id ) ) {
			$classes .= ' smsm-admin-screen';
		}

		return $classes;
	}

	/**
	 * Print a gateway settings field.
	 *
	 * @param Gateway $gateway The gateway.
	 * @param array   $field   The field.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public static function render_gateway_field( $gateway, $field ) {
		$id        = 'smsm-' . $gateway->get_id() . '-' . $field['id'];
		$name      = 'smsm_gateways[' . $gateway->get_id() . '][' . $field['id'] . ']';
		$value     = $gateway->get_setting( $field['id'] );
		$is_secret = Gateway::is_secret_field( $field );

		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . ( ! empty( $field['required'] ) ? ' <span class="smsm-required" aria-hidden="true">*</span>' : '' ) . '</label></th><td>';

		if ( 'select' === $field['type'] ) {
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( (array) $field['options'] as $key => $label ) {
				echo '<option value="' . esc_attr( $key ) . '" ' . selected( $value, $key, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'textarea' === $field['type'] ) {
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4" class="large-text code"' . ( $is_secret && '' !== $value ? ' placeholder="' . esc_attr__( 'Saved. Leave blank to keep.', 'sms-manager' ) . '"' : '' ) . '>' . ( $is_secret ? '' : esc_textarea( $value ) ) . '</textarea>';
		} elseif ( $is_secret ) {
			echo '<input type="password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" class="regular-text" autocomplete="new-password" placeholder="' . ( '' !== $value ? esc_attr( str_repeat( '•', 16 ) ) : '' ) . '" />';
		} else {
			echo '<input type="' . ( 'url' === $field['type'] ? 'url' : 'text' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="regular-text" autocomplete="off" />';
		}

		$description = isset( $field['description'] ) ? (string) $field['description'] : '';
		if ( $is_secret ) {
			$description = trim( $description . ' ' . ( '' !== $value ? __( 'Saved and encrypted. Leave blank to keep it, or enter a new value to replace it.', 'sms-manager' ) : __( 'Stored encrypted.', 'sms-manager' ) ) );
		}

		if ( '' !== $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}

		echo '</td></tr>';
	}

	/**
	 * Stop when the user may not manage SMS Manager.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	protected function check_access() {
		if ( ! current_user_can( smsm_get_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'sms-manager' ) );
		}
	}

	/**
	 * Check the capability, then the nonce, of a form handler.
	 *
	 * @param string $action The nonce action.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	protected function verify_request( $action ) {
		if ( ! current_user_can( smsm_get_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'sms-manager' ) );
		}

		check_admin_referer( $action );
	}

	/**
	 * Redirect back with a notice.
	 *
	 * @param string $url     The URL.
	 * @param string $message The notice.
	 * @param string $type    success or error.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	protected function back( $url, $message, $type = 'success' ) {
		// The setup wizard reuses these handlers and asks to come back to its next step.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Every caller has verified the nonce.
		$return = isset( $_POST['smsm_return'] ) ? esc_url_raw( wp_unslash( $_POST['smsm_return'] ) ) : '';
		if ( '' !== $return && 0 === strpos( $return, admin_url() ) ) {
			$url = $return;
		}

		sms_manager()->flash_notice( $message, $type );
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Save the general settings.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function save_settings() {
		$this->verify_request( 'smsm_save_settings' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in verify_request().
		$retention = isset( $_POST['log_retention'] ) ? absint( $_POST['log_retention'] ) : 30;
		$values    = array(
			'enabled'            => isset( $_POST['enabled'] ) ? 'yes' : 'no',
			'send_in_background' => isset( $_POST['send_in_background'] ) ? 'yes' : 'no',
			'log_retention'      => in_array( $retention, self::get_retention_options(), true ) ? $retention : 30,
		);

		/**
		 * Filter the general settings before they are saved.
		 *
		 * @param array $values The sanitized values.
		 *
		 * @since 2.0.0
		 */
		smsm_update_options( (array) apply_filters( 'smsm_sanitize_settings', $values ) );
		update_option( 'smsm_delete_data_on_uninstall', isset( $_POST['delete_data_on_uninstall'] ) ? 'yes' : 'no' );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$this->back( smsm_admin_url( 'settings' ), __( 'Settings saved.', 'sms-manager' ) );
	}

	/**
	 * The log retention choices, in days.
	 *
	 * @since 2.0.0
	 * @return int[]
	 */
	public static function get_retention_options() {
		/**
		 * Filter the log retention choices, in days. 0 means forever.
		 *
		 * @param int[] $days The choices.
		 *
		 * @since 2.0.0
		 */
		return array_map( 'absint', (array) apply_filters( 'smsm_log_retention_options', array( 7, 14, 30 ) ) );
	}

	/**
	 * Save the gateway settings.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function save_gateways() {
		$this->verify_request( 'smsm_save_gateways' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in verify_request().
		$gateways = smsm_gateways()->get_all();
		$active   = isset( $_POST['gateway'] ) ? sanitize_key( wp_unslash( $_POST['gateway'] ) ) : '';
		$active   = isset( $gateways[ $active ] ) ? $active : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field below.
		$posted = isset( $_POST['smsm_gateways'] ) && is_array( $_POST['smsm_gateways'] ) ? wp_unslash( $_POST['smsm_gateways'] ) : array();
		$saved  = get_option( 'smsm_gateways', array() );
		$saved  = is_array( $saved ) ? $saved : array();

		foreach ( $gateways as $id => $gateway ) {
			if ( ! isset( $posted[ $id ] ) || ! is_array( $posted[ $id ] ) ) {
				continue;
			}

			$values = isset( $saved[ $id ] ) && is_array( $saved[ $id ] ) ? $saved[ $id ] : array();

			foreach ( $gateway->get_fields() as $field ) {
				$raw = isset( $posted[ $id ][ $field['id'] ] ) ? (string) $posted[ $id ][ $field['id'] ] : '';

				if ( 'textarea' === $field['type'] ) {
					$value = sanitize_textarea_field( $raw );
				} elseif ( 'url' === $field['type'] ) {
					$value = esc_url_raw( trim( $raw ), array( 'https' ) );
				} elseif ( 'select' === $field['type'] ) {
					$value = isset( $field['options'][ $raw ] ) ? $raw : ( isset( $field['default'] ) ? $field['default'] : '' );
				} else {
					$value = trim( sanitize_text_field( $raw ) );
				}

				if ( Gateway::is_secret_field( $field ) ) {
					// A blank secret keeps the saved one.
					if ( '' === trim( $value ) ) {
						continue;
					}
					$value = smsm_encrypt( $value );
				}

				$values[ $field['id'] ] = $value;
			}

			$saved[ $id ] = $values;
		}

		update_option( 'smsm_gateways', $saved );
		smsm_update_options(
			array(
				'gateway'   => $active,
				'test_mode' => isset( $_POST['test_mode'] ) ? 'yes' : 'no',
			)
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		smsm_gateways()->reset();
		$gateway = smsm_gateways()->get_active();

		if ( $gateway && ! $gateway->is_configured() ) {
			$this->back(
				smsm_admin_url( 'gateways' ),
				sprintf(
					/* translators: %s: gateway name */
					__( 'Gateways saved, but %s is missing required settings.', 'sms-manager' ),
					$gateway->get_name()
				),
				'warning'
			);
		}

		$this->back( smsm_admin_url( 'gateways' ), __( 'Gateways saved. Send a test SMS to check the connection.', 'sms-manager' ) );
	}

	/**
	 * Save the notification settings.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function save_notifications() {
		$this->verify_request( 'smsm_save_notifications' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in verify_request().
		$settings = smsm_get_notification_settings();
		$bad      = array();
		$tab      = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'customer';

		if ( ! isset( self::get_notification_tabs()[ $tab ] ) ) {
			$this->back( smsm_admin_url( 'notifications' ), __( 'Nothing was saved. Try again.', 'sms-manager' ), 'error' );
		}

		$alerts_class = self::get_alerts_class( $tab );
		$statuses     = smsm_is_woocommerce_active() ? array_keys( WooCommerce::get_statuses() ) : array();

		if ( '' !== $alerts_class ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field below.
			$posted = isset( $_POST['alerts'] ) && is_array( $_POST['alerts'] ) ? wp_unslash( $_POST['alerts'] ) : array();

			foreach ( array_keys( call_user_func( array( $alerts_class, 'get_alerts' ) ) ) as $id ) {
				$item  = isset( $posted[ $id ] ) && is_array( $posted[ $id ] ) ? $posted[ $id ] : array();
				$valid = array();

				foreach ( smsm_parse_phone_list( isset( $item['recipients'] ) ? sanitize_textarea_field( $item['recipients'] ) : '' ) as $phone ) {
					$formatted = smsm_format_phone_number( $phone, smsm_get_default_country() );
					if ( smsm_is_valid_phone_number( $formatted ) ) {
						$valid[] = $formatted;
					} else {
						$bad[] = $phone;
					}
				}

				$settings['alerts'][ $id ] = array(
					'enabled'    => isset( $item['enabled'] ) ? 'yes' : 'no',
					'template'   => isset( $item['template'] ) ? sanitize_textarea_field( $item['template'] ) : '',
					'recipients' => implode( "\n", array_unique( $valid ) ),
				);
			}
		} elseif ( in_array( $tab, array( 'customer', 'admin' ), true ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field below.
			$posted = isset( $_POST['notifications'] ) && is_array( $_POST['notifications'] ) ? wp_unslash( $_POST['notifications'] ) : array();

			$settings[ $tab ] = array();
			foreach ( $statuses as $status ) {
				$item = isset( $posted[ $status ] ) && is_array( $posted[ $status ] ) ? $posted[ $status ] : array();

				$settings[ $tab ][ $status ] = array(
					'enabled'  => isset( $item['enabled'] ) ? 'yes' : 'no',
					'template' => isset( $item['template'] ) ? sanitize_textarea_field( $item['template'] ) : '',
				);
			}

			if ( 'admin' === $tab ) {
				$phones = isset( $_POST['admin_phones'] ) ? sanitize_textarea_field( wp_unslash( $_POST['admin_phones'] ) ) : '';
				$valid  = array();
				$bad    = array();

				foreach ( array_filter( array_map( 'trim', preg_split( '/[\s,;]+/', $phones ) ) ) as $phone ) {
					$formatted = smsm_format_phone_number( $phone, function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_base_country() : '' );
					if ( smsm_is_valid_phone_number( $formatted ) ) {
						$valid[] = $formatted;
					} else {
						$bad[] = $phone;
					}
				}

				$settings['admin_phones'] = implode( "\n", array_unique( $valid ) );
			}
		} else {
			$settings['customer_note'] = array(
				'enabled'  => isset( $_POST['customer_note_enabled'] ) ? 'yes' : 'no',
				'template' => isset( $_POST['customer_note_template'] ) ? sanitize_textarea_field( wp_unslash( $_POST['customer_note_template'] ) ) : '',
			);
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		update_option( 'smsm_notifications', $settings );

		if ( ! empty( $bad ) ) {
			$this->back(
				smsm_admin_url( 'notifications', array( 'tab' => $tab ) ),
				sprintf(
					/* translators: %s: comma separated phone numbers */
					__( 'Notifications saved. These numbers are not valid international numbers and were removed: %s', 'sms-manager' ),
					implode( ', ', $bad )
				),
				'warning'
			);
		}

		$this->back( smsm_admin_url( 'notifications', array( 'tab' => $tab ) ), __( 'Notifications saved.', 'sms-manager' ) );
	}

	/**
	 * Send a test SMS.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function send_test() {
		$this->verify_request( 'smsm_send_test' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in verify_request().
		$phone    = isset( $_POST['test_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['test_phone'] ) ) : '';
		$message  = isset( $_POST['test_message'] ) && '' !== trim( sanitize_textarea_field( wp_unslash( $_POST['test_message'] ) ) ) ? sanitize_textarea_field( wp_unslash( $_POST['test_message'] ) ) : smsm_get_test_message();
		$redirect = isset( $_POST['redirect'] ) ? esc_url_raw( wp_unslash( $_POST['redirect'] ) ) : smsm_admin_url();
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		update_user_meta( get_current_user_id(), 'smsm_test_phone', $phone );

		$country = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_base_country() : '';
		$result  = smsm_send_sms(
			$phone,
			$message,
			array(
				'country'   => $country,
				'context'   => 'test',
				'immediate' => true,
				'force'     => true,
			)
		);

		if ( is_wp_error( $result ) ) {
			$this->back(
				$redirect,
				sprintf(
					/* translators: %s: error message */
					__( 'The test SMS was not sent: %s', 'sms-manager' ),
					$result->get_error_message()
				),
				'error'
			);
		}

		$this->back(
			$redirect,
			smsm_is_test_mode()
				? __( 'Test mode is on, so the SMS was written to the log and not sent.', 'sms-manager' )
				: __( 'Test SMS sent. Check your phone, and the SMS log for the details.', 'sms-manager' )
		);
	}

	/**
	 * Resend or delete log rows.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function log_action() {
		if ( ! current_user_can( smsm_get_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'sms-manager' ) );
		}

		// Row links carry the smsm_log_action nonce; the bulk form carries the list table's own nonce.
		$nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'smsm_log_action' ) && ! wp_verify_nonce( $nonce, 'bulk-smsm-logs' ) ) {
			wp_die( esc_html__( 'The link you followed has expired.', 'sms-manager' ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Verified in verify_request().
		$action = isset( $_REQUEST['log_action'] ) ? sanitize_key( wp_unslash( $_REQUEST['log_action'] ) ) : '';
		if ( '-1' === $action || '' === $action ) {
			$action = isset( $_REQUEST['log_action2'] ) ? sanitize_key( wp_unslash( $_REQUEST['log_action2'] ) ) : '';
		}
		$ids = isset( $_REQUEST['log'] ) ? array_map( 'absint', (array) wp_unslash( $_REQUEST['log'] ) ) : array();
		// phpcs:enable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing

		$url = smsm_admin_url( 'logs' );

		if ( empty( $ids ) ) {
			$this->back( $url, __( 'Select at least one SMS.', 'sms-manager' ), 'warning' );
		}

		if ( 'delete' === $action ) {
			$deleted = Logs::delete( $ids );
			$this->back(
				$url,
				sprintf(
					/* translators: %d: number of messages */
					_n( '%d SMS deleted from the log.', '%d SMS deleted from the log.', $deleted, 'sms-manager' ),
					$deleted
				)
			);
		}

		if ( 'resend' === $action ) {
			$sent   = 0;
			$errors = array();
			foreach ( $ids as $id ) {
				$result = Sender::resend( $id );
				if ( is_wp_error( $result ) ) {
					$errors[] = $result->get_error_message();
				} else {
					++$sent;
				}
			}

			if ( ! empty( $errors ) ) {
				$this->back( $url, implode( ' ', array_unique( $errors ) ), 'error' );
			}

			$this->back(
				$url,
				sprintf(
					/* translators: %d: number of messages */
					_n( '%d SMS sent again.', '%d SMS sent again.', $sent, 'sms-manager' ),
					$sent
				)
			);
		}

		$this->back( $url, __( 'Choose an action.', 'sms-manager' ), 'warning' );
	}
}
