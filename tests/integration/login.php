<?php
/**
 * Phone login: phone data, one-time codes, rate limits, users and privacy.
 *
 * @package SMSManager
 */

// phpcs:disable -- Test suite.

require __DIR__ . '/bootstrap.php';

use SMSManager\Login\Otp;
use SMSManager\Login\RateLimiter;
use SMSManager\Login\Users;
use SMSManager\Login\Handler;
use SMSManager\Login\Login;
use SMSManager\Phone;

global $wpdb;

$backup = smsm_t_backup( array( 'smsm_settings', 'smsm_gateways', 'smsm_login' ) );
$codes  = get_transient( 'smsm_test_codes' );
$start  = smsm_t_max_log_id();
$first  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(id) FROM %i', Otp::table() ) );
$mails  = array();
$users  = array();

// Every test runs from its own address, so real requests on this site do not count.
$ip = 1;
add_filter( 'smsm_client_ip', function () use ( &$ip ) { return '198.51.100.' . $ip; } );
add_filter( 'pre_wp_mail', function ( $null, $atts ) use ( &$mails ) { $mails[] = $atts; return true; }, 10, 2 );

$age = function ( $seconds ) use ( $wpdb, $first ) {
	$wpdb->query( $wpdb->prepare( 'UPDATE %i SET created_at = DATE_SUB(created_at, INTERVAL %d SECOND) WHERE id > %d', Otp::table(), $seconds, $first ) );
};
$last_code = function () {
	$codes = Otp::get_test_codes();
	return end( $codes )['code'];
};

smsm_update_options( array( 'enabled' => 'no', 'test_mode' => 'yes' ) );
$defaults = array( 'enabled' => 'yes', 'countries' => array( 'US', 'JM' ), 'hourly_cap' => 0 );
update_option( 'smsm_login', $defaults );

echo "Phone numbers\n";
smsm_t_equals( array( 'JM' ), Phone::get_countries( '+18765550123' ), '+1 876 is Jamaica' );
smsm_t_assert( in_array( 'US', Phone::get_countries( '+15005550006' ), true ), 'the Twilio test number stays valid' );
smsm_t_equals( '+18095550100', Phone::format( '809 555 0100', 'DO' ), '10 digits in the Dominican Republic' );
smsm_t_equals( '+8801711111111', Phone::format( '01711111111', 'BD' ), 'national number in Bangladesh' );
smsm_t_assert( Phone::is_valid( '+8801711111111' ), 'a Bangladeshi mobile number is valid' );
smsm_t_assert( ! Phone::is_valid( '+88012' . '34' ), 'a short number is not valid' );
smsm_t_assert( ! Phone::is_valid( '+441' . '2345' ), 'a UK number with too few digits is not valid' );
foreach ( array( '+447911123456', '+393401234567', '+61412345678', '+33612345678', '+919876543210', '+971501234567', '+2348031234567', '+4915112345678', '+77011234567' ) as $number ) {
	smsm_t_assert( Phone::is_valid( $number ), $number . ' is valid' );
}

echo "\nCodes\n";
$phone  = '+15005550006';
$result = Otp::request( $phone, 'login' );
smsm_t_assert( is_array( $result ) && 60 === $result['resend'] && 300 === $result['expires'], 'a code can be requested, also with automatic SMS off' );
$row = \SMSManager\Logs::get( smsm_t_max_log_id() );
$code = $last_code();
smsm_t_assert( 6 === strlen( $code ), 'the code has 6 digits' );
smsm_t_assert( false === strpos( $row->message, $code ), 'the log does not hold the code' );
smsm_t_equals( 'otp_login', $row->context, 'log context' );
$raw = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT 1', Otp::table() ), ARRAY_A );
smsm_t_assert( false === strpos( wp_json_encode( $raw ), $code ) && false === strpos( wp_json_encode( $raw ), '5005550006' ) && false === strpos( wp_json_encode( $raw ), '198.51' ), 'the table holds no code, number or IP address' );
smsm_t_assert( is_wp_error( Otp::verify( $phone, 'login', '000000' === $code ? '111111' : '000000' ) ), 'a wrong code fails' );
smsm_t_assert( is_wp_error( Otp::verify( $phone, 'reset', $code ) ), 'a code does not work for another purpose' );
smsm_t_assert( is_wp_error( Otp::verify( '+15005550009', 'login', $code ) ), 'a code does not work for another number' );
$token = Otp::verify( $phone, 'login', $code );
smsm_t_assert( is_string( $token ), 'the right code returns a token' );
smsm_t_assert( is_wp_error( Otp::verify( $phone, 'login', $code ) ), 'a code works once' );
smsm_t_assert( Otp::check_token( $phone, 'login', $token ) && ! Otp::check_token( $phone, 'register', $token ), 'the token is bound to its purpose' );
smsm_t_assert( Otp::use_token( $phone, 'login', $token ) && ! Otp::use_token( $phone, 'login', $token ), 'the token works once' );

$wait = Otp::request( $phone, 'login' );
smsm_t_equals( 'smsm_otp_wait', is_wp_error( $wait ) ? $wait->get_error_code() : '', 'a second code has to wait' );

$age( 61 );
Otp::request( $phone, 'login' );
$code  = $last_code();
$wrong = '000000' === $code ? '111111' : '000000';
for ( $i = 0; $i < 5; $i++ ) { $error = Otp::verify( $phone, 'login', $wrong ); }
$error = Otp::verify( $phone, 'login', $code );
smsm_t_equals( 'smsm_otp_attempts', is_wp_error( $error ) ? $error->get_error_code() : '', 'the right code fails after 5 wrong ones' );

$age( 61 );
Otp::request( $phone, 'login' );
$wpdb->query( $wpdb->prepare( 'UPDATE %i SET expires_at = %s WHERE id > %d', Otp::table(), gmdate( 'Y-m-d H:i:s', time() - 1 ), $first ) );
smsm_t_assert( is_wp_error( Otp::verify( $phone, 'login', $last_code() ) ), 'an expired code fails' );

echo "\nLimits\n";
$ip = 2;
$blocked = Otp::request( '+447911123456', 'login' );
smsm_t_equals( 'country', is_wp_error( $blocked ) ? $blocked->get_error_data()['reason'] : '', 'other countries are blocked' );
smsm_t_assert( is_array( Otp::request( '+447911123456', 'login', array( 'skip_country' => true ) ) ), 'a linked number can skip the country check' );
smsm_t_assert( is_array( Otp::request( '+18765550123', 'login' ) ), 'Jamaica is allowed' );
update_option( 'smsm_login', array_merge( $defaults, array( 'countries' => array( 'US' ) ) ) );
smsm_t_assert( ! RateLimiter::is_country_allowed( '+18765550123' ), 'Jamaica is not covered by the United States' );
update_option( 'smsm_login', array_merge( $defaults, array( 'countries' => array() ) ) );
smsm_t_equals( array( Phone::get_default_country() ), RateLimiter::get_countries(), 'only the store country by default' );
update_option( 'smsm_login', $defaults );

$ip = 3;
$n  = 0;
for ( $i = 0; $i < 7; $i++ ) {
	$age( 61 );
	$result = Otp::request( '+15005550011', 'login' );
	$n     += is_array( $result ) ? 1 : 0;
}
smsm_t_equals( 5, $n, '5 codes per number and hour' );
smsm_t_equals( 'phone', $result->get_error_data()['reason'], 'then the number is blocked' );

$ip = 4;
update_option( 'smsm_login', array_merge( $defaults, array( 'ip_limit' => 3 ) ) );
$n = 0;
for ( $i = 0; $i < 5; $i++ ) { $n += is_array( Otp::request( '+1500555002' . $i, 'login', array( 'send' => 0 !== $i % 2 ) ) ) ? 1 : 0; }
smsm_t_equals( 3, $n, 'the limit per IP address counts unknown numbers too' );

$ip   = 5;
$sent = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status IN ('sent','verified','used','failed') AND created_at > %s", Otp::table(), gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ) ) );
update_option( 'smsm_login', array_merge( $defaults, array( 'hourly_cap' => $sent + 1 ) ) );
delete_transient( 'smsm_otp_alert' );
$mails = array();
Otp::request( '+15005550031', 'login' );
$capped = Otp::request( '+15005550032', 'login' );
Otp::request( '+15005550033', 'login' );
smsm_t_equals( 'cap', is_wp_error( $capped ) ? $capped->get_error_data()['reason'] : '', 'the site-wide cap stops codes' );
smsm_t_equals( 1, count( $mails ), 'the owner gets one email' );
smsm_t_assert( is_array( Otp::request( '+15005550034', '2fa', array( 'skip_cap' => true ) ) ), 'a two-factor code can skip the cap' );
delete_transient( 'smsm_otp_alert' );
update_option( 'smsm_login', $defaults );

echo "\nMessages\n";
smsm_t_assert( false !== strpos( Otp::get_message( '123456', 'login', 'Hello' ), '123456' ), 'a template without {code} still gets the code' );
update_option( 'smsm_login', array_merge( $defaults, array( 'webotp' => 'yes' ) ) );
smsm_t_assert( (bool) preg_match( '/\n@' . preg_quote( wp_parse_url( home_url(), PHP_URL_HOST ), '/' ) . ' #123456$/', Otp::get_message( '123456', 'login' ) ), 'the autofill line is the last line' );
update_option( 'smsm_login', $defaults );

echo "\nUsers\n";
$make = function ( $login, $role ) use ( &$users ) {
	$id = wp_insert_user( array( 'user_login' => $login . wp_rand(), 'user_pass' => 'Pass-' . $login, 'user_email' => $login . wp_rand() . '@example.test', 'role' => $role ) );
	$users[] = $id;
	return $id;
};
$alex  = $make( 'smsmalex', 'subscriber' );
$sam   = $make( 'smsmsam', 'subscriber' );
$admin = $make( 'smsmadmin', 'administrator' );
smsm_t_equals( true, Users::set_phone( $alex, '+15005550041' ), 'a number can be linked' );
smsm_t_equals( $alex, Users::find( '+15005550041' )->ID, 'and found' );
smsm_t_equals( '+15005550041', get_user_meta( $alex, 'billing_phone', true ), 'the billing phone follows' );
smsm_t_assert( is_wp_error( Users::set_phone( $sam, '+15005550041' ) ), 'a number belongs to one user' );
smsm_t_assert( Users::can_use_otp( get_userdata( $alex ) ) && ! Users::can_use_otp( get_userdata( $admin ) ), 'administrators cannot log in by SMS by default' );

update_user_meta( $sam, 'billing_phone', '(500) 555-0042' );
update_user_meta( $sam, 'billing_country', 'US' );
smsm_t_equals( null, Users::find( '+15005550042' ), 'billing phones are ignored by default' );
update_user_meta( $sam, 'billing_phone', '5005550042' );
update_option( 'smsm_login', array_merge( $defaults, array( 'billing_phone' => 'yes' ) ) );
smsm_t_equals( $sam, Users::find( '+15005550042' ) ? Users::find( '+15005550042' )->ID : 0, 'a billing phone works when allowed' );
update_user_meta( $admin, 'billing_phone', '+15005550042' );
smsm_t_equals( null, Users::find( '+15005550042' ), 'a billing phone of two users matches nobody' );
delete_user_meta( $admin, 'billing_phone' );
update_option( 'smsm_login', $defaults );

echo "\nPhone and password\n";
$login = ( new ReflectionClass( Login::class ) )->newInstanceWithoutConstructor();
$user  = $login->authenticate_phone( null, '+1 500 555 0041', 'Pass-smsmalex' );
smsm_t_equals( $alex, $user instanceof WP_User ? $user->ID : 0, 'logs in with phone and password' );
$error = $login->authenticate_phone( null, '+15005550041', 'wrong' );
smsm_t_assert( is_wp_error( $error ) && false === strpos( $error->get_error_message(), 'smsmalex' ), 'a wrong password does not reveal the username' );
smsm_t_equals( null, $login->authenticate_phone( null, 'someone', 'x' ), 'usernames are left to WordPress' );

echo "\nAccounts\n";
$new = Handler::create_user( '+15005550051', 'smsm' . wp_rand() . '@example.test', 'Kim' );
smsm_t_assert( is_int( $new ), 'an account can be created from a number' );
if ( is_int( $new ) ) {
	$users[] = $new;
	smsm_t_equals( '+15005550051', Users::get_phone( $new ), 'with its number' );
	smsm_t_equals( 'Kim', get_userdata( $new )->first_name, 'and first name' );
	smsm_t_assert( ! array_intersect( array( 'administrator', 'editor' ), get_userdata( $new )->roles ), 'and a normal role' );
}
smsm_t_assert( 0 !== strpos( Handler::get_redirect( get_userdata( $alex ), 'https://evil.example/' ), 'https://evil' ), 'redirects stay on this site' );
smsm_t_equals( home_url( '/shop/' ), Handler::get_redirect( get_userdata( $alex ), home_url( '/shop/' ) ), 'a page of this site is kept' );

echo "\nPrivacy\n";
$privacy = ( new ReflectionClass( \SMSManager\Privacy::class ) )->newInstanceWithoutConstructor();
$email   = get_userdata( $alex )->user_email;
smsm_t_assert( false !== strpos( wp_json_encode( $privacy->export( $email ) ), '+15005550041' ), 'the export has the login number' );
$privacy->erase( $email );
smsm_t_equals( '', Users::get_phone( $alex ), 'the eraser removes it' );

echo "\nPurge\n";
$age( 31 * DAY_IN_SECONDS );
Otp::purge();
smsm_t_equals( 0, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE id > %d', Otp::table(), $first ) ), 'old rows are deleted' );

require_once ABSPATH . 'wp-admin/includes/user.php';
array_map( 'wp_delete_user', $users );
smsm_t_delete_logs_since( $start );
false === $codes ? delete_transient( 'smsm_test_codes' ) : set_transient( 'smsm_test_codes', $codes, 300 );
smsm_t_restore( $backup );
smsm_t_done();
