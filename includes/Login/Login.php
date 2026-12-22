<?php

namespace SMSManager\Login;

use SMSManager\Phone;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Adds phone login to WordPress and WooCommerce: the login and lost password screens, My Account, a
 * shortcode and a block.
 *
 * @since 2.1.0
 * @package SMSManager
 */
class Login {

	/**
	 * Constructor.
	 *
	 * @since 2.1.0
	 */
	public function __construct() {
		new Handler();

		add_shortcode( 'smsm_login', array( $this, 'shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ), 20 );

		// These check smsm_is_phone_linking_enabled() when they run, because add-ons load later.
		add_action( 'show_user_profile', array( $this, 'profile_field' ) );
		add_action( 'edit_user_profile', array( $this, 'profile_field' ) );
		add_action( 'personal_options_update', array( $this, 'save_profile_field' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_profile_field' ) );
		add_action( 'woocommerce_after_edit_account_form', array( $this, 'my_account_phone' ) );

		if ( ! smsm_is_login_enabled() ) {
			return;
		}

		new Registration();

		add_filter( 'authenticate', array( $this, 'authenticate_phone' ), 19, 3 );

		if ( 'yes' === smsm_get_login_option( 'wp_login' ) ) {
			add_action( 'login_enqueue_scripts', array( $this, 'enqueue_wp_login' ) );
			add_action( 'login_form', array( $this, 'wp_login_form' ) );
			add_action( 'lostpassword_form', array( $this, 'lost_password_form' ) );
		}

		if ( 'yes' === smsm_get_login_option( 'my_account' ) ) {
			add_action( 'woocommerce_login_form_end', array( $this, 'my_account_form' ) );
			add_action( 'woocommerce_after_lost_password_form', array( $this, 'my_account_lost_password' ) );
		}
	}

	/**
	 * Let users type their phone number in the username field, with their password.
	 *
	 * @param \WP_User|\WP_Error|null $user     The user, or an error, from earlier callbacks.
	 * @param string                  $username The username field.
	 * @param string                  $password The password.
	 *
	 * @since 2.1.0
	 * @return \WP_User|\WP_Error|null
	 */
	public function authenticate_phone( $user, $username, $password ) {
		if ( $user instanceof \WP_User || 'yes' !== smsm_get_login_option( 'password_login' ) || '' === (string) $password ) {
			return $user;
		}

		if ( ! preg_match( '/^\+?[\d\s().\-]{7,24}$/', (string) $username ) || username_exists( $username ) ) {
			return $user;
		}

		$found = Users::find( Phone::format( $username, Phone::get_default_country() ) );
		if ( ! $found ) {
			// WordPress goes on and shows its own error for an unknown username.
			return $user;
		}

		$result = wp_authenticate_username_password( null, $found->user_login, $password );

		// The core message names the account, which would tell a stranger whose number it is.
		return is_wp_error( $result ) && 'incorrect_password' === $result->get_error_code()
			? new \WP_Error( 'smsm_incorrect_login', __( '<strong>Error:</strong> The phone number or the password is incorrect.', 'sms-manager' ) )
			: $result;
	}

	/**
	 * Load the assets in the head of wp-login.php.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function enqueue_wp_login() {
		Form::enqueue();
	}

	/**
	 * Print a form that opens from a link, for screens with their own form above it.
	 *
	 * @param string $label The link text.
	 * @param array  $args  Form arguments.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	protected function print_toggle( $label, $args ) {
		echo '<details class="smsm-login-toggle"><summary>' . esc_html( $label ) . '</summary>';
		echo Form::get( $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
		echo '</details>';
	}

	/**
	 * Add the form to the login form of wp-login.php.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function wp_login_form() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read only.
		if ( isset( $_REQUEST['interim-login'] ) ) {
			return;
		}

		$redirect = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$this->print_toggle( __( 'Log in with an SMS code', 'sms-manager' ), array( 'redirect' => $redirect ) );
	}

	/**
	 * Add the form to the lost password form of wp-login.php.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function lost_password_form() {
		if ( 'yes' === smsm_get_login_option( 'reset' ) ) {
			$this->print_toggle( __( 'Reset it with an SMS code', 'sms-manager' ), array( 'purpose' => 'reset' ) );
		}
	}

	/**
	 * Add the form to the My Account login form, which WooCommerce also shows at checkout.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function my_account_form() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only.
		$redirect = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';
		$redirect = '' === $redirect && is_checkout() ? wc_get_checkout_url() : $redirect;

		$this->print_toggle( __( 'Log in with an SMS code', 'sms-manager' ), array( 'redirect' => $redirect ) );
	}

	/**
	 * Add the form to the My Account lost password page.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function my_account_lost_password() {
		if ( 'yes' === smsm_get_login_option( 'reset' ) ) {
			$this->print_toggle( __( 'Reset it with an SMS code', 'sms-manager' ), array( 'purpose' => 'reset' ) );
		}
	}

	/**
	 * Get the text about the current login number.
	 *
	 * @param int $user_id The user ID.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	protected function get_phone_status( $user_id ) {
		$phone = Users::get_phone( $user_id );

		return '' === $phone
			? __( 'Add your mobile number to get login codes by SMS.', 'sms-manager' )
			/* translators: %s: phone number */
			: sprintf( __( 'Your login number is %s. Verify a new number to change it.', 'sms-manager' ), $phone );
	}

	/**
	 * Let customers add or change their login number in My Account → Account details.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function my_account_phone() {
		if ( ! smsm_is_phone_linking_enabled() || ( smsm_is_login_enabled() && 'yes' !== smsm_get_login_option( 'my_account' ) ) ) {
			return;
		}

		$form = Form::get(
			array(
				'purpose'     => 'link',
				'title'       => __( 'Login number', 'sms-manager' ),
				'description' => $this->get_phone_status( get_current_user_id() ),
			)
		);

		echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
	}

	/**
	 * Show the login number on the profile screens.
	 *
	 * Users verify their own number with a code. Administrators can set it for others.
	 *
	 * @param \WP_User $user The user.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function profile_field( $user ) {
		if ( ! smsm_is_phone_linking_enabled() ) {
			return;
		}

		$is_own = get_current_user_id() === (int) $user->ID;
		?>
		<h2><?php esc_html_e( 'Phone login', 'sms-manager' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><?php echo $is_own ? esc_html__( 'Login number', 'sms-manager' ) : '<label for="smsm_phone">' . esc_html__( 'Login number', 'sms-manager' ) . '</label>'; ?></th>
				<td>
					<?php
					if ( $is_own ) {
						$form = Form::get(
							array(
								'purpose'     => 'link',
								'description' => $this->get_phone_status( $user->ID ),
							)
						);

						echo $form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template.
					} else {
						wp_nonce_field( 'smsm_user_phone_' . $user->ID, 'smsm_phone_nonce', false );
						?>
						<input type="tel" name="smsm_phone" id="smsm_phone" value="<?php echo esc_attr( Users::get_phone( $user->ID ) ); ?>" class="regular-text" placeholder="+15005550006" autocomplete="off">
						<p class="description"><?php esc_html_e( 'In international format. Only enter a number you know belongs to this user: it can be used to log in.', 'sms-manager' ); ?></p>
						<?php
					}
					?>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save the login number an administrator set for another user.
	 *
	 * @param int $user_id The user ID.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function save_profile_field( $user_id ) {
		if ( ! isset( $_POST['smsm_phone'], $_POST['smsm_phone_nonce'] ) || get_current_user_id() === (int) $user_id || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['smsm_phone_nonce'] ) ), 'smsm_user_phone_' . $user_id ) ) {
			return;
		}

		$phone = Phone::format( sanitize_text_field( wp_unslash( $_POST['smsm_phone'] ) ), Phone::get_default_country() );
		if ( Users::get_phone( $user_id ) === $phone ) {
			return;
		}

		$result = Users::set_phone( $user_id, $phone );

		if ( is_wp_error( $result ) ) {
			add_action(
				'user_profile_update_errors',
				function ( $errors ) use ( $result ) {
					$errors->add( $result->get_error_code(), esc_html( $result->get_error_message() ) );
				}
			);
		}
	}

	/**
	 * Register the SMS Login block.
	 *
	 * @since 2.1.0
	 * @return void
	 */
	public function register_block() {
		$asset = SMSM_ASSETS_PATH . 'js/block-login.asset.php';
		$asset = file_exists( $asset ) ? require $asset : array(
			'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
			'version'      => SMSM_VERSION,
		);

		wp_register_script( 'smsm-block-login', SMSM_ASSETS_URL . 'js/block-login.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'smsm-block-login', 'sms-manager', SMSM_PATH . 'languages' );

		register_block_type(
			'sms-manager/login',
			array(
				'api_version'           => 3,
				'title'                 => __( 'SMS Login', 'sms-manager' ),
				'description'           => __( 'Let visitors log in with a code sent to their phone.', 'sms-manager' ),
				'category'              => 'widgets',
				'icon'                  => 'smartphone',
				'keywords'              => array( 'otp', 'phone', 'login' ),
				'attributes'            => array(
					'title'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'redirect' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'              => array(
					'html'    => false,
					'align'   => array( 'wide', 'full' ),
					'spacing' => array(
						'margin'  => true,
						'padding' => true,
					),
				),
				'editor_script_handles' => array( 'smsm-block-login' ),
				'render_callback'       => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Render the block.
	 *
	 * @param array $attributes The attributes.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public function render_block( $attributes ) {
		$html = $this->shortcode( $attributes );

		return '' === $html ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * Render the [smsm_login] shortcode.
	 *
	 * @param array|string $atts Attributes: title, redirect.
	 *
	 * @since 2.1.0
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'    => '',
				'redirect' => '',
			),
			(array) $atts,
			'smsm_login'
		);

		if ( ! smsm_is_login_enabled() ) {
			return current_user_can( smsm_get_capability() )
				? '<p>' . sprintf(
					/* translators: %s: link to the settings */
					esc_html__( 'Only you can see this: turn on phone login under %s to show the form here.', 'sms-manager' ),
					'<a href="' . esc_url( smsm_admin_url( 'settings', array( 'tab' => 'login' ) ) ) . '">' . esc_html__( 'SMS Manager → Settings → Login & OTP', 'sms-manager' ) . '</a>'
				) . '</p>'
				: '';
		}

		if ( is_user_logged_in() ) {
			$user = wp_get_current_user();

			return '<p class="smsm-login__logged-in">' . sprintf(
				/* translators: 1: user name, 2: log out link */
				esc_html__( 'You are logged in as %1$s. %2$s', 'sms-manager' ),
				'<strong>' . esc_html( $user->display_name ) . '</strong>',
				'<a href="' . esc_url( wp_logout_url( (string) get_permalink() ) ) . '">' . esc_html__( 'Log out', 'sms-manager' ) . '</a>'
			) . '</p>';
		}

		$login_url = smsm_is_woocommerce_active() ? wc_get_page_permalink( 'myaccount' ) : wp_login_url( $atts['redirect'] );

		return Form::get(
			array(
				'title'    => sanitize_text_field( $atts['title'] ),
				'redirect' => esc_url_raw( $atts['redirect'] ),
			)
		) . '<p class="smsm-login__password"><a href="' . esc_url( $login_url ) . '">' . esc_html__( 'Log in with a password instead', 'sms-manager' ) . '</a></p>';
	}
}
