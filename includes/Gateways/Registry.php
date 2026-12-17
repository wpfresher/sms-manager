<?php

namespace SMSManager\Gateways;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Holds the available gateways.
 *
 * Built on first use, after `smsm_loaded`, so add-ons can register gateways from their boot code.
 *
 * @since 2.0.0
 * @package SMSManager
 */
class Registry {

	/**
	 * The single instance.
	 *
	 * @var Registry|null
	 * @since 2.0.0
	 */
	protected static $instance = null;

	/**
	 * Gateways keyed by ID.
	 *
	 * @var Gateway[]|null
	 * @since 2.0.0
	 */
	protected $gateways = null;

	/**
	 * Get the instance.
	 *
	 * @since 2.0.0
	 * @return Registry
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Forget the built list, so the next call registers the gateways again (after saving settings).
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function reset() {
		$this->gateways = null;
	}

	/**
	 * Get every gateway that sends real messages, keyed by ID.
	 *
	 * @since 2.0.0
	 * @return Gateway[]
	 */
	public function get_all() {
		if ( null === $this->gateways ) {
			$classes = array(
				Twilio::class,
				Vonage::class,
				Plivo::class,
				Clickatell::class,
				Telnyx::class,
				Textlocal::class,
				CustomHttp::class,
			);

			/**
			 * Register SMS gateways.
			 *
			 * Add a class name that extends SMSManager\Gateways\Gateway, or a gateway instance.
			 *
			 * @param array $gateways Gateway class names or instances.
			 *
			 * @since 2.0.0
			 */
			$classes = apply_filters( 'smsm_register_gateways', $classes );

			$this->gateways = array();
			foreach ( (array) $classes as $class ) {
				$gateway = is_object( $class ) ? $class : ( is_string( $class ) && class_exists( $class ) ? new $class() : null );

				if ( $gateway instanceof Gateway && '' !== $gateway->get_id() && 'test' !== $gateway->get_id() ) {
					$this->gateways[ $gateway->get_id() ] = $gateway;
				}
			}
		}

		return $this->gateways;
	}

	/**
	 * Get a gateway by ID. `test` returns the test mode gateway.
	 *
	 * @param string $id The gateway ID.
	 *
	 * @since 2.0.0
	 * @return Gateway|null
	 */
	public function get( $id ) {
		if ( 'test' === $id ) {
			return new TestMode();
		}

		$all = $this->get_all();

		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Get the gateway selected in the settings.
	 *
	 * @since 2.0.0
	 * @return Gateway|null
	 */
	public function get_active() {
		return $this->get( (string) smsm_get_option( 'gateway' ) );
	}

	/**
	 * Get the gateways to try for a message, in order. The first that sends wins.
	 *
	 * @param string $to   E.164 phone number.
	 * @param array  $args The message arguments.
	 *
	 * @since 2.0.0
	 * @return Gateway[]
	 */
	public function get_chain( $to, $args = array() ) {
		if ( smsm_is_test_mode() ) {
			return array( new TestMode() );
		}

		$gateway = ! empty( $args['gateway'] ) ? $this->get( $args['gateway'] ) : $this->get_active();
		$chain   = $gateway ? array( $gateway ) : array();

		/**
		 * Filter the gateways tried for a message, in order. Pro uses it for failover and routing.
		 *
		 * @param Gateway[] $chain The gateways.
		 * @param string    $to    E.164 phone number.
		 * @param array     $args  The message arguments.
		 *
		 * @since 2.0.0
		 */
		$chain = apply_filters( 'smsm_gateway_chain', $chain, $to, $args );

		return array_values(
			array_filter(
				(array) $chain,
				function ( $item ) {
					return $item instanceof Gateway;
				}
			)
		);
	}
}
