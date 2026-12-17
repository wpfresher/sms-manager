<?php
/**
 * Tiny assertion helpers for the integration suites. Run each suite with
 * `wp eval-file wp-content/plugins/sms-manager/tests/integration/<suite>.php`.
 *
 * Suites back up every option they touch and restore it at the end, and delete the log rows,
 * orders and HTTP mocks they create. No request leaves the site: every gateway call is answered
 * by the pre_http_request mock.
 *
 * @package SMSManager
 */

// phpcs:disable -- Test helpers.

$GLOBALS['smsm_t'] = array( 'pass' => 0, 'fail' => 0 );

function smsm_t_assert( $condition, $label ) {
	if ( $condition ) {
		++$GLOBALS['smsm_t']['pass'];
		echo "  ok   {$label}\n";
	} else {
		++$GLOBALS['smsm_t']['fail'];
		echo "  FAIL {$label}\n";
	}
}

function smsm_t_equals( $expected, $actual, $label ) {
	smsm_t_assert( $expected === $actual, $label . ( $expected === $actual ? '' : ' (expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . ')' ) );
}

function smsm_t_done() {
	$t = $GLOBALS['smsm_t'];
	echo "\n{$t['pass']} passed, {$t['fail']} failed\n";
	if ( $t['fail'] > 0 ) {
		exit( 1 );
	}
}

function smsm_t_backup( $names ) {
	$backup = array();
	foreach ( $names as $name ) {
		$backup[ $name ] = get_option( $name, '__smsm_missing__' );
	}
	return $backup;
}

function smsm_t_restore( $backup ) {
	foreach ( $backup as $name => $value ) {
		if ( '__smsm_missing__' === $value ) {
			delete_option( $name );
		} else {
			update_option( $name, $value );
		}
	}
	smsm_gateways()->reset();
}

/**
 * Answer every outgoing HTTP request with a canned response and record it.
 *
 * @param callable $responder fn( $url, $args ) => array( code, body ).
 */
function smsm_t_mock_http( $responder ) {
	$GLOBALS['smsm_t_requests'] = array();
	remove_all_filters( 'pre_http_request' );
	add_filter(
		'pre_http_request',
		function ( $pre, $args, $url ) use ( $responder ) {
			$GLOBALS['smsm_t_requests'][] = array( 'url' => $url, 'args' => $args );
			list( $code, $body ) = $responder( $url, $args );
			return array(
				'headers'  => array(),
				'body'     => $body,
				'response' => array( 'code' => $code, 'message' => '' ),
				'cookies'  => array(),
				'filename' => null,
			);
		},
		10,
		3
	);
}

function smsm_t_last_request() {
	return end( $GLOBALS['smsm_t_requests'] );
}

function smsm_t_delete_logs_since( $id ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id > %d', \SMSManager\Logs::table(), $id ) );
}

function smsm_t_max_log_id() {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(id) FROM %i', \SMSManager\Logs::table() ) );
}
