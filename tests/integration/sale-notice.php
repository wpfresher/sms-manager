<?php
/**
 * The seasonal sale notice: dates, screens, access and hiding. Works with Pro active or not.
 *
 * @package SMSManager
 */

// phpcs:disable -- Test suite.

require __DIR__ . '/bootstrap.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use SMSManager\Admin\Admin;
use SMSManager\Admin\ReviewNotice;
use SMSManager\Admin\SaleNotice;

$previous = get_current_user_id();
$admins   = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
$user     = (int) $admins[0];
wp_set_current_user( $user );
$metas = array();
foreach ( array( SaleNotice::META, 'smsm_review_notice' ) as $key ) {
	$metas[ $key ] = get_user_meta( $user, $key );
	delete_user_meta( $user, $key );
}
$options = smsm_t_backup( array( 'smsm_sent_count', 'smsm_installed_at' ) );

echo "Dates\n";
smsm_t_assert( SaleNotice::is_running( strtotime( '2026-12-24 00:00:00 UTC' ) ), 'runs on 24 December' );
smsm_t_assert( SaleNotice::is_running( strtotime( '2027-01-03 23:59:59 UTC' ) ), 'runs until the end of 3 January' );
smsm_t_assert( ! SaleNotice::is_running( strtotime( '2027-01-04 00:00:00 UTC' ) ), 'over on 4 January' );

echo "Hiding\n";
smsm_t_assert( ! SaleNotice::is_hidden(), 'visible by default' );
SaleNotice::hide( time() + 2 * DAY_IN_SECONDS );
smsm_t_assert( SaleNotice::is_hidden(), 'hidden after "Remind me later"' );
SaleNotice::hide( time() - 1 );
smsm_t_assert( ! SaleNotice::is_hidden(), 'back once the time has passed' );
SaleNotice::hide( 0 );
smsm_t_assert( SaleNotice::is_hidden(), 'hidden for good' );
update_user_meta( $user, SaleNotice::META, array( 'an_older_sale' => 0 ) );
smsm_t_assert( ! SaleNotice::is_hidden(), 'hiding an older sale does not hide this one' );
delete_user_meta( $user, SaleNotice::META );

echo "Screens and access\n";
$shows  = SaleNotice::is_running( time() ) && ! smsm_is_pro_active();
$notice = ( new ReflectionClass( SaleNotice::class ) )->newInstanceWithoutConstructor();
$html   = function () use ( $notice ) {
	ob_start();
	$notice->render();
	return ob_get_clean();
};
set_current_screen( 'plugins' );
smsm_t_equals( $shows, SaleNotice::should_show(), 'Plugins screen: ' . ( $shows ? 'shown' : 'not shown (Pro is active or the sale is over)' ) );
smsm_t_equals( $shows, false !== strpos( $html(), 'XMAS60' ), 'the markup matches' );
set_current_screen( 'dashboard' );
smsm_t_assert( ! SaleNotice::should_show(), 'not on the WordPress dashboard' );
set_current_screen( get_plugin_page_hookname( 'smsm-setup', 'sms-manager' ) );
smsm_t_assert( ! SaleNotice::should_show(), 'not in the setup wizard' );
set_current_screen( Admin::get_screen_ids()[0] );
smsm_t_equals( $shows, SaleNotice::should_show(), 'SMS Manager dashboard' );

update_option( 'smsm_sent_count', 10 );
update_option( 'smsm_installed_at', time() - 8 * DAY_IN_SECONDS );
smsm_t_equals( ! $shows, ReviewNotice::should_show(), 'the review request waits for the sale notice' );
SaleNotice::hide( 0 );
smsm_t_assert( ReviewNotice::should_show(), 'the review request shows once the sale notice is hidden' );
delete_user_meta( $user, SaleNotice::META );

wp_set_current_user( 0 );
smsm_t_assert( ! SaleNotice::should_show(), 'not without manage_options' );

foreach ( $metas as $key => $values ) {
	delete_user_meta( $user, $key );
	foreach ( $values as $value ) {
		add_user_meta( $user, $key, $value );
	}
}
smsm_t_restore( $options );
wp_set_current_user( $previous );

smsm_t_done();
