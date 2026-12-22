<!--
Title: Developers
Slug: developers
Permalink: https://beautifulplugins.com/docs/sms-manager/developers/
SEO Title: Developer Reference — Hooks, smsm_send_sms() & Gateways | SMS Manager
Meta Description: Send SMS from code with smsm_send_sms(), change order messages with filters, react to sent and failed SMS, and add your own SMS gateway to SMS Manager.
-->

# Developers

This page is for developers who want to send SMS from their own code, change what SMS Manager sends, or add a gateway. Every hook below is part of the free plugin. SMS Manager Pro hooks are marked **Pro**.

## Sending an SMS from code

```php
$log_id = smsm_send_sms( '+447700900123', 'Your table is ready.' );

if ( is_wp_error( $log_id ) ) {
	error_log( $log_id->get_error_message() );
}
```

`smsm_send_sms( $to, $message, $args = array() )` sends through the active gateway (or test mode), records the SMS in the log and returns the log entry ID, or a `WP_Error`. It returns `smsm_disabled` while **Send automatic SMS** is off, unless you pass `force`.

| Argument | Type | What it does |
|---|---|---|
| `country` | string | Two-letter country code used to format a national number, for example `GB`. |
| `context` | string | What triggered the SMS, shown in the log's **Source** column, for example `booking_reminder`. |
| `object_type`, `object_id` | string, int | The related object, for example `order` and its ID. |
| `dedupe_key` | string | SMS with the same key sent in the last 10 minutes are skipped (`smsm_duplicate`). |
| `immediate` | bool | Send now instead of in the background. |
| `sensitive` | bool | Mask digits in the log, for one-time codes. Implies `immediate`, and the SMS cannot be resent. |
| `gateway` | string | Send through this gateway ID instead of the active one. |
| `force` | bool | Send even when automatic SMS are off. |
| `data` | array | Extra values for the gateway, for example `code`. They are not logged, and are passed on only when the SMS is sent immediately. |

A complete example, a one-time code:

```php
$code   = wp_rand( 100000, 999999 );
$result = smsm_send_sms(
	$phone,
	sprintf( 'Your login code is %d', $code ),
	array(
		'context'   => 'login_code',
		'sensitive' => true,
		'force'     => true,
	)
);
```

### Other helper functions

| Function | Returns |
|---|---|
| `smsm_format_phone_number( $phone, $country = '' )` | The number in E.164 format (`+447700900123`). |
| `smsm_is_valid_phone_number( $phone )` | Whether a number is a valid E.164 number. |
| `smsm_count_segments( $message )` | `encoding` (`gsm` or `unicode`), `characters`, `segments` and `per_segment`. |
| `smsm_gateways()` | The gateway registry: `get_all()`, `get( $id )`, `get_active()`. |
| `smsm_is_enabled()`, `smsm_is_test_mode()` | The main switch and test mode. |
| `smsm_is_login_enabled()` | Whether phone login is on. |
| `smsm_get_login_option( $key )` | A **Login & OTP** setting, for example `countries`. |
| `smsm_get_option( $key )` | A general setting: `enabled`, `gateway`, `test_mode`, `log_retention`, `send_in_background`. |

## Actions

| Action | Arguments | Fires |
|---|---|---|
| `smsm_loaded` | — | After SMS Manager has loaded its classes. Hook your integration here. |
| `smsm_message_sent` | `$log_id`, `$gateway`, `$result` | After a gateway accepted an SMS. `$result['id']` is the gateway's message ID. |
| `smsm_message_failed` | `$log_id`, `$error` | After the last attempt of an SMS failed. |
| `smsm_admin_menu` | — | After the SMS Manager menu is registered. Add submenus with parent `sms-manager`. |
| `smsm_settings_tab_{tab}` | — | To render a custom tab added with `smsm_settings_tabs`. |
| `smsm_dashboard_after`, `smsm_gateways_after`, `smsm_logs_after`, `smsm_settings_general_after` | — | At the end of those screens. |
| `smsm_notifications_after` | `$tab` | At the end of the Notifications screen. |

Example: alert your team in Slack when an SMS fails.

```php
add_action( 'smsm_message_failed', function ( $log_id, $error ) {
	$entry = \SMSManager\Logs::get( $log_id );
	my_slack_notify( sprintf( 'SMS to %s failed: %s', $entry->recipient, $error ) );
}, 10, 2 );
```

## Filters

| Filter | Arguments | Use it to |
|---|---|---|
| `smsm_before_send` | `$data` (`to`, `message`, `args`) | Change the number or message before an SMS is logged and sent. Return a `WP_Error` to stop it; the log shows it as **Skipped**. |
| `smsm_order_sms_template` | `$template`, `$order`, `$status`, `$recipient` | Choose the template of an order SMS. **Pro** template rules use it. |
| `smsm_order_sms_replacements` | `$replacements`, `$order` | Add or change merge tags. |
| `smsm_merge_tags` | `$tags` | List your own tags above the message fields (tag ⇒ label). |
| `smsm_order_sms_message` | `$message`, `$order` | Change the final order SMS text. |
| `smsm_formatted_phone_number` | `$formatted`, `$phone`, `$country` | Change how numbers are formatted. |
| `smsm_is_valid_phone_number` | `$valid`, `$phone` | Accept or reject numbers. |
| `smsm_register_gateways` | `$classes` | Add gateways (class names or instances). |
| `smsm_gateway_chain` | `$chain`, `$to`, `$args` | Change the gateways tried for an SMS, in order. **Pro** failover and routing use it. |
| `smsm_gateway_request_args` | `$args`, `$url`, `$gateway` | Change the HTTP request sent to a gateway, for example the timeout. |
| `smsm_log_retention_options` | `$days` | The choices of **Keep the SMS log for** (0 = Forever). |
| `smsm_log_retention_days` | `$days` | Override the retention period. 0 keeps entries forever. |
| `smsm_log_context_label` | `$label`, `$context` | The text shown in the log's **Source** column. |
| `smsm_log_gateway_name` | `$name`, `$item` | The gateway name shown in the log. |
| `smsm_capability` | `$capability` | Who can manage SMS Manager (default `manage_options`). |
| `smsm_privacy_phones` | `$phones`, `$email` | Numbers to include in personal data exports and erasures. |
| `smsm_admin_sidebar` | `$sidebar`, `$title` | Show or hide the sidebar on a screen (shown on Notifications, Gateways and Settings). |
| `smsm_settings_tabs`, `smsm_admin_nav_items`, `smsm_screen_ids`, `smsm_sanitize_settings` | — | Extend the admin screens. |
| `smsmp_rule_conditions`, `smsmp_rule_matches` (**Pro**) | `$conditions`; `$match`, `$order`, `$condition`, `$value` | Add your own template rule conditions. |

Example: add a `{tracking_number}` merge tag from order meta.

```php
add_filter( 'smsm_merge_tags', function ( $tags ) {
	$tags['{tracking_number}'] = 'Tracking number';
	return $tags;
} );

add_filter( 'smsm_order_sms_replacements', function ( $replacements, $order ) {
	$replacements['{tracking_number}'] = (string) $order->get_meta( '_tracking_number' );
	return $replacements;
}, 10, 2 );
```

Example: a **Pro** rule condition for orders with a coupon.

```php
add_filter( 'smsmp_rule_conditions', function ( $conditions ) {
	$conditions['coupon'] = 'Order uses coupon';
	return $conditions;
} );

add_filter( 'smsmp_rule_matches', function ( $match, $order, $condition, $value ) {
	if ( 'coupon' === $condition ) {
		$match = in_array( strtolower( $value ), array_map( 'strtolower', $order->get_coupon_codes() ), true );
	}
	return $match;
}, 10, 4 );
```

## Phone login hooks

| Hook | Type | Arguments | Use it to |
|---|---|---|---|
| `smsm_phone_verified` | Action | `$user_id`, `$phone` | React when a verified number is linked to a user. |
| `smsm_otp_message` | Filter | `$message`, `$code`, `$purpose` | Change the SMS that carries a code. |
| `smsm_otp_allowed` | Filter | `$allowed`, `$phone`, `$purpose` | Refuse a code by returning a `WP_Error`. |
| `smsm_user_can_use_otp` | Filter | `$allowed`, `$user` | Choose who can log in or reset the password with a code. |
| `smsm_login_redirect` | Filter | `$url`, `$user`, `$requested` | Change the page after an SMS login. |
| `smsm_login_form_args` | Filter | `$args` | Change the arguments of the form. |
| `smsm_client_ip` | Filter | `$ip` | Return the visitor's address behind a proxy or CDN. |
| `smsm_otp_purposes` | Filter | `$purposes` | Let your own form verify a number. |
| `smsm_phone_linking_enabled` | Filter | `$enabled` | Let users add a login number while phone login is off. |
| `smsm_default_login_options` | Filter | `$defaults` | Change the default settings. |
| `smsm_locate_template` | Filter | `$file`, `$name` | Load a template from another place. |

The purposes are `login`, `register`, `reset` and `link`. **Pro** adds `cod` and `2fa`.

To change the markup of the form, copy `templates/login/form.php` to `sms-manager/login/form.php` in your theme. **Pro** templates go to `sms-manager-pro/` in your theme.

Example: use the visitor's address from Cloudflare. Do this only when all traffic comes through Cloudflare, because anyone else can send this header.

```php
add_filter( 'smsm_client_ip', function ( $ip ) {
	return isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) : $ip;
} );
```

### Pro hooks

**Pro.**

| Hook | Type | Arguments | Use it to |
|---|---|---|---|
| `smsmp_order_verification_required` | Filter | `$required`, `$order` | Choose which orders the customer has to confirm. |
| `smsmp_order_confirmed` | Action | `$order`, `$how` (`verified` or `manual`) | React when an order is confirmed. |
| `smsmp_two_factor_active` | Filter | `$active` | Pause two-factor login. |

## Adding a gateway

A gateway extends `\SMSManager\Gateways\Gateway` and implements `get_name()`, `get_fields()` and `send()`. The base class stores the settings (secrets encrypted), builds the settings form and records the result.

```php
add_action( 'smsm_loaded', function () {
	class My_SMS_Gateway extends \SMSManager\Gateways\Gateway {
		protected $id = 'my-sms';

		public function get_name() {
			return 'My SMS';
		}

		public function get_fields() {
			return array(
				array( 'id' => 'api_key', 'label' => 'API key', 'type' => 'password', 'required' => true, 'description' => '' ),
				array( 'id' => 'sender', 'label' => 'Sender', 'type' => 'text', 'required' => true, 'description' => '' ),
			);
		}

		public function send( $to, $message, $args = array() ) {
			$response = $this->request(
				'https://api.my-sms.example/send',
				array(
					'headers' => array( 'Authorization' => 'Bearer ' . $this->get_setting( 'api_key' ) ),
					'body'    => array( 'to' => $this->digits( $to ), 'text' => $message, 'from' => $this->get_setting( 'sender' ) ),
				)
			);

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			if ( 200 !== $response['code'] ) {
				return $this->error( isset( $response['data']['error'] ) ? $response['data']['error'] : 'HTTP ' . $response['code'], $response['code'] );
			}

			return array( 'id' => isset( $response['data']['id'] ) ? (string) $response['data']['id'] : '' );
		}
	}
} );

add_filter( 'smsm_register_gateways', function ( $gateways ) {
	$gateways[] = 'My_SMS_Gateway';
	return $gateways;
} );
```

Field types are `text`, `password` (stored encrypted), `url`, `textarea` and `select` (with `options` and `default`). Add `'secret' => true` to encrypt any other field. `request()` returns `code`, `body` and `data` (the decoded JSON), and `error()` builds the message shown in the log: "My SMS: … (code …)".

## Database

The SMS log is the `{prefix}smsm_logs` table, read and written through `\SMSManager\Logs` (`insert()`, `update()`, `get()`, `query()`, `delete()`). Codes are hashed in `{prefix}smsm_otp`. Settings are the options `smsm_settings`, `smsm_gateways`, `smsm_notifications` and `smsm_login`. **Pro** settings are in `smsmp_settings`.

## Related

- [Phone Login & OTP](https://beautifulplugins.com/docs/sms-manager/login-otp/)
- [Gateways](https://beautifulplugins.com/docs/sms-manager/gateways/)
- [Notifications](https://beautifulplugins.com/docs/sms-manager/notifications/)
