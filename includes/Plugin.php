<?php

namespace SMSManager;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Plugin class.
 *
 * @since 1.0.0
 * @package SMSManager
 */
class Plugin {
	/**
	 * Plugin file path.
	 *
	 * @var string
	 */
	protected $file;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	protected $version = '1.0.0';

	/**
	 * The single instance of the class.
	 *
	 * @since 1.0.0
	 * @var self
	 */
	public static $instance;

	/**
	 * Gets the single instance of the class.
	 * This method is used to create a new instance of the class.
	 *
	 * @param string $file The plugin file path.
	 * @param string $version The plugin version.
	 *
	 * @since 1.0.0
	 * @return static
	 */
	final public static function create( $file, $version = '1.0.0' ) {
		if ( null === self::$instance ) {
			self::$instance = new static( $file, $version );
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @param string $file The plugin file path.
	 * @param string $version The plugin version.
	 *
	 * @since 1.0.0
	 */
	public function __construct( $file, $version ) {
		$this->file    = $file;
		$this->version = $version;
		$this->define_constants();
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Define plugin constants.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function define_constants() {
		if ( ! defined( 'SMSM_VERSION' ) ) {
			define( 'SMSM_VERSION', $this->version );
		}

		if ( ! defined( 'SMSM_FILE' ) ) {
			define( 'SMSM_FILE', $this->file );
		}

		if ( ! defined( 'SMSM_PATH' ) ) {
			define( 'SMSM_PATH', plugin_dir_path( $this->file ) );
		}

		if ( ! defined( 'SMSM_URL' ) ) {
			define( 'SMSM_URL', plugin_dir_url( $this->file ) );
		}

		if ( ! defined( 'SMSM_ASSETS_PATH' ) ) {
			define( 'SMSM_ASSETS_PATH', SMSM_PATH . 'assets/' );
		}

		if ( ! defined( 'SMSM_ASSETS_URL' ) ) {
			define( 'SMSM_ASSETS_URL', SMSM_URL . 'assets/' );
		}
	}

	/**
	 * Include required files.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function includes() {
		require_once __DIR__ . '/functions.php';
	}

	/**
	 * Initialize hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	protected function init_hooks() {
		register_activation_hook( SMSM_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( SMSM_FILE, array( $this, 'deactivate' ) );
		add_action( 'admin_notices', array( $this, 'display_flash_notices' ), 12 );
		add_action( 'before_woocommerce_init', array( $this, 'declare_compatibility' ) );
		add_action( 'init', array( $this, 'init' ), 0 );
	}

	/**
	 * Declare compatibility with WooCommerce.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function declare_compatibility() {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SMSM_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', SMSM_FILE, true );
		}
	}

	/**
	 * Plugin activation hook.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function activate() {
		Installer::install();
	}

	/**
	 * Plugin deactivation hook. Settings and the log are kept.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function deactivate() {
		wp_clear_scheduled_hook( Queue::PURGE_HOOK );
	}

	/**
	 * Add a flash notice.
	 *
	 * @param string  $notice Notice message.
	 * @param string  $type This can be "info", "warning", "error" or "success", "success" as default.
	 * @param boolean $dismissible Whether the notice is-dismissible or not.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function flash_notice( $notice = '', $type = 'success', $dismissible = true ) {
		$notices          = get_option( 'smsm_flash_notices', array() );
		$notices          = is_array( $notices ) ? $notices : array();
		$dismissible_text = ( $dismissible ) ? 'is-dismissible' : '';

		// Add new notice.
		$notices[] = array(
			'notice'      => wp_strip_all_tags( $notice ),
			'type'        => sanitize_key( $type ),
			'dismissible' => $dismissible_text,
		);

		// Update the notices array.
		update_option( 'smsm_flash_notices', $notices, false );
	}

	/**
	 * Display flash notices.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function display_flash_notices() {
		$notices = get_option( 'smsm_flash_notices', array() );

		if ( empty( $notices ) || ! is_array( $notices ) ) {
			return;
		}

		foreach ( $notices as $notice ) {
			printf(
				'<div class="notice notice-%1$s %2$s"><p>%3$s</p></div>',
				esc_attr( $notice['type'] ),
				esc_attr( $notice['dismissible'] ),
				esc_html( $notice['notice'] )
			);
		}

		// Reset options to prevent notices being displayed forever.
		delete_option( 'smsm_flash_notices' );
	}

	/**
	 * Initialize the plugin.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function init() {
		// Run the upgrade routines after a plugin update.
		Installer::maybe_update();

		new Queue();
		new Privacy();
		new Login\Login();
		new Notifications\WordPress();
		new Webhooks();
		new Rest\Controller();
		new Abilities();
		new SiteHealth();

		if ( defined( 'WPCF7_VERSION' ) ) {
			new Integrations\ContactForm7();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'sms', Cli::class );
		}

		// Load the WooCommerce notifications only when WooCommerce is active.
		if ( smsm_is_woocommerce_active() ) {
			new Notifications\WooCommerce();
			new Notifications\Stock();
			new Checkout();
		}

		if ( is_admin() ) {
			new Admin\Admin();
			new Admin\Wizard();
			new Admin\LoginSettings();
			new Admin\Upsell();
			new Admin\SaleNotice();
			new Admin\ReviewNotice();

			if ( smsm_is_woocommerce_active() ) {
				new Admin\OrderMetabox();
			}
		}

		/**
		 * Fires when the plugin is initialized.
		 *
		 * @param Plugin $this The plugin instance.
		 *
		 * @since 1.0.0
		 */
		do_action( 'sms_manager_init', $this );

		/**
		 * Fires once SMS Manager has loaded. Add-ons boot on this action.
		 *
		 * @param Plugin $this The plugin instance.
		 *
		 * @since 2.0.0
		 */
		do_action( 'smsm_loaded', $this );
	}
}
