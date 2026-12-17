<?php
/**
 * Contract tests for every free gateway: the request each one builds, and how it reads the
 * provider's success and error responses (recorded from the providers' API docs).
 *
 * @package SMSManager
 */

// phpcs:disable -- Test suite.

require __DIR__ . '/bootstrap.php';

$to  = '+447700900123';
$msg = 'Hello 1042';

$cases = array(
	'twilio'      => array(
		'settings' => array( 'account_sid' => 'AC1', 'auth_token' => 'tok', 'from' => '+15005550006' ),
		'request'  => function ( $r ) {
			smsm_t_equals( 'https://api.twilio.com/2010-04-01/Accounts/AC1/Messages.json', $r['url'], 'twilio url' );
			smsm_t_equals( 'Basic ' . base64_encode( 'AC1:tok' ), $r['args']['headers']['Authorization'], 'twilio basic auth' );
			smsm_t_equals( array( 'To' => '+447700900123', 'Body' => 'Hello 1042', 'From' => '+15005550006' ), $r['args']['body'], 'twilio body' );
		},
		'ok'       => array( 201, '{"sid":"SM123","status":"queued"}' ),
		'ok_id'    => 'SM123',
		'error'    => array( 400, '{"code":21211,"message":"The \'To\' number is not a valid phone number.","status":400}' ),
		'error_in' => '21211',
	),
	'vonage'      => array(
		'settings' => array( 'api_key' => 'k', 'api_secret' => 's', 'from' => 'Shop' ),
		'request'  => function ( $r ) {
			smsm_t_equals( 'https://rest.nexmo.com/sms/json', $r['url'], 'vonage url' );
			smsm_t_equals( '447700900123', $r['args']['body']['to'], 'vonage digits-only number' );
			smsm_t_equals( 'Shop', $r['args']['body']['from'], 'vonage sender' );
		},
		'ok'       => array( 200, '{"message-count":"1","messages":[{"to":"447700900123","message-id":"0A00","status":"0"}]}' ),
		'ok_id'    => '0A00',
		'error'    => array( 200, '{"message-count":"1","messages":[{"status":"4","error-text":"Bad Credentials"}]}' ),
		'error_in' => 'Bad Credentials',
	),
	'plivo'       => array(
		'settings' => array( 'auth_id' => 'MA1', 'auth_token' => 't', 'from' => '+15005550006' ),
		'request'  => function ( $r ) {
			smsm_t_equals( 'https://api.plivo.com/v1/Account/MA1/Message/', $r['url'], 'plivo url' );
			$body = json_decode( $r['args']['body'], true );
			smsm_t_equals( '447700900123', $body['dst'], 'plivo dst' );
			smsm_t_equals( 'application/json', $r['args']['headers']['Content-Type'], 'plivo json' );
		},
		'ok'       => array( 202, '{"api_id":"x","message":"message(s) queued","message_uuid":["db3ce55a"]}' ),
		'ok_id'    => 'db3ce55a',
		'error'    => array( 400, '{"api_id":"x","error":"invalid dst number"}' ),
		'error_in' => 'invalid dst number',
	),
	'clickatell'  => array(
		'settings' => array( 'api_key' => 'KEY', 'from' => '' ),
		'request'  => function ( $r ) {
			smsm_t_equals( 'https://platform.clickatell.com/messages', $r['url'], 'clickatell url' );
			smsm_t_equals( 'KEY', $r['args']['headers']['Authorization'], 'clickatell key header' );
			$body = json_decode( $r['args']['body'], true );
			smsm_t_equals( array( '447700900123' ), $body['to'], 'clickatell to list' );
			smsm_t_assert( ! isset( $body['from'] ), 'clickatell no empty from' );
		},
		'ok'       => array( 202, '{"messages":[{"apiMessageId":"abc","accepted":true,"to":"447700900123","errorCode":null,"error":null,"errorDescription":null}],"errorCode":null}' ),
		'ok_id'    => 'abc',
		'error'    => array( 202, '{"messages":[{"apiMessageId":"","accepted":false,"to":"447700900123","errorCode":105,"errorDescription":"Invalid destination address."}]}' ),
		'error_in' => 'Invalid destination address.',
	),
	'telnyx'      => array(
		'settings' => array( 'api_key' => 'KEY', 'from' => '+15005550006', 'messaging_profile_id' => '' ),
		'request'  => function ( $r ) {
			smsm_t_equals( 'https://api.telnyx.com/v2/messages', $r['url'], 'telnyx url' );
			smsm_t_equals( 'Bearer KEY', $r['args']['headers']['Authorization'], 'telnyx bearer' );
			smsm_t_equals( '+447700900123', json_decode( $r['args']['body'], true )['to'], 'telnyx E.164 to' );
		},
		'ok'       => array( 200, '{"data":{"id":"40385f64","record_type":"message"}}' ),
		'ok_id'    => '40385f64',
		'error'    => array( 422, '{"errors":[{"code":"40310","title":"Invalid \'to\' address","detail":"The \'to\' address is invalid."}]}' ),
		'error_in' => '40310',
	),
	'textlocal'   => array(
		'settings' => array( 'region' => 'uk', 'api_key' => 'KEY', 'sender' => 'Shop' ),
		'request'  => function ( $r ) {
			smsm_t_equals( 'https://api.txtlocal.com/send/', $r['url'], 'textlocal uk url' );
			smsm_t_equals( '447700900123', $r['args']['body']['numbers'], 'textlocal numbers' );
		},
		'ok'       => array( 200, '{"balance":1162,"batch_id":123456789,"messages":[{"id":"1151346216","recipient":447700900123}],"status":"success"}' ),
		'ok_id'    => '1151346216',
		'error'    => array( 200, '{"errors":[{"code":3,"message":"Invalid login details"}],"status":"failure"}' ),
		'error_in' => 'Invalid login details',
	),
	'custom-http' => array(
		'settings' => array( 'url' => 'https://sms.example.com/send', 'method' => 'POST', 'body_format' => 'json', 'params' => "number={to_digits}\ntext={message}\nfrom={sender}", 'headers' => 'Authorization: Bearer X', 'sender' => 'Shop', 'success_text' => '"ok"' ),
		'request'  => function ( $r ) {
			smsm_t_equals( 'https://sms.example.com/send', $r['url'], 'custom url' );
			smsm_t_equals( 'Bearer X', $r['args']['headers']['Authorization'], 'custom header' );
			smsm_t_equals( array( 'number' => '447700900123', 'text' => 'Hello 1042', 'from' => 'Shop' ), json_decode( $r['args']['body'], true ), 'custom json params' );
		},
		'ok'       => array( 200, '{"result":"ok","id":"m-1"}' ),
		'ok_id'    => 'm-1',
		'error'    => array( 200, '{"result":"error","reason":"no credit"}' ),
		'error_in' => 'no credit',
	),
);

foreach ( $cases as $id => $case ) {
	echo "{$id}\n";
	$gateway = smsm_gateways()->get( $id );
	smsm_t_assert( $gateway instanceof \SMSManager\Gateways\Gateway, "{$id} registered" );
	$gateway->set_settings( $case['settings'] );
	smsm_t_assert( $gateway->is_configured(), "{$id} configured" );

	smsm_t_mock_http( function () use ( $case ) { return $case['ok']; } );
	$result = $gateway->send( $to, $msg );
	smsm_t_assert( is_array( $result ), "{$id} success parsed" );
	smsm_t_equals( $case['ok_id'], is_array( $result ) ? $result['id'] : null, "{$id} message id" );
	$case['request']( smsm_t_last_request() );

	smsm_t_mock_http( function () use ( $case ) { return $case['error']; } );
	$error = $gateway->send( $to, $msg );
	smsm_t_assert( is_wp_error( $error ) && false !== strpos( $error->get_error_message(), $case['error_in'] ), "{$id} error surfaced: " . ( is_wp_error( $error ) ? $error->get_error_message() : 'no error' ) );
}

echo "custom-http rejects http://\n";
$custom = smsm_gateways()->get( 'custom-http' );
$custom->set_settings( array_merge( $cases['custom-http']['settings'], array( 'url' => 'http://insecure.example.com' ) ) );
smsm_t_assert( is_wp_error( $custom->send( $to, $msg ) ), 'http URL refused' );

echo "Unicode messages\n";
$vonage = smsm_gateways()->get( 'vonage' );
$vonage->set_settings( $cases['vonage']['settings'] );
smsm_t_mock_http( function () use ( $cases ) { return $cases['vonage']['ok']; } );
$vonage->send( $to, 'আপনার অর্ডার' );
smsm_t_equals( 'unicode', smsm_t_last_request()['args']['body']['type'], 'vonage sends type=unicode' );

remove_all_filters( 'pre_http_request' );
smsm_gateways()->reset();
smsm_t_done();
