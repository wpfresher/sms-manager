<!--
Title: Notifications
Slug: notifications
Permalink: https://beautifulplugins.com/docs/sms-manager/notifications/
SEO Title: WooCommerce Order SMS Templates & Merge Tags | SMS Manager
Meta Description: Set up customer and admin SMS for every WooCommerce order status, use merge tags, ask for consent at checkout, and add Pro rules and order verification.
-->

# Notifications

This page covers which SMS are sent, how to write them, and how to send an SMS by hand from an order. Messages are set up under **SMS Manager → Notifications**, in five tabs: **Customer SMS**, **Admin SMS**, **Order notes**, **Stock** and **WordPress**. Without WooCommerce, only the **WordPress** tab is shown. Contact Form 7 messages are set up in the form itself.

> **Important:** Automatic SMS go out only while **Send automatic SMS** is on under **SMS Manager → Settings**. A notice reminds you when it is off.

## Customer SMS

Choose which order statuses text the customer, and what each message says.

1. Go to **SMS Manager → Notifications → Customer SMS**.
2. Tick **Send** next to each status that should send an SMS.
3. Edit the message, or keep the default.
4. Click **Save notifications**.

Every WooCommerce status is listed, including custom statuses added by other plugins. The default messages:

| Status | Default message |
|---|---|
| Pending payment | Hi {billing_first_name}, we received order #{order_number}. It is waiting for payment. |
| Processing | Hi {billing_first_name}, thank you for order #{order_number} ({order_total}). We are getting it ready. |
| On hold | Hi {billing_first_name}, order #{order_number} is on hold. We will be in touch soon. |
| Completed | Your order#{order_number} is {order_status}. Thank you for shopping with us. |
| Cancelled | Order #{order_number} from {site_name} has been cancelled. |
| Refunded | Order #{order_number} from {site_name} has been refunded. |
| Failed | Payment for order #{order_number} failed. Please try again or contact {site_name}. |
| Other statuses | Your order #{order_number} from {site_name} is now {order_status}. |

New installs start with **Processing** and **Completed** turned on.

### Which number receives it

The order's billing phone, or the shipping phone when the billing phone is empty. A number without a leading + gets the calling code of the billing country, and a national 0 is dropped where the country uses one (`07700 900123` in the UK becomes `+447700900123`).

A number that is still not a valid international number is not sent. The SMS log shows it as **Failed** with the reason, and a note is added to the order.

To catch wrong numbers earlier, go to **SMS Manager → Settings → Checkout** and tick **Stop orders with a phone number that does not exist in the billing country**. It checks the length and the first digits and sends no SMS. An empty phone is allowed unless WooCommerce requires it.

### Asking for consent at checkout

Tick **Ask customers at checkout if they want SMS updates** under **SMS Manager → Settings → Checkout** to add a checkbox to the block and the classic checkout. It is never ticked in advance. You can change its text; the default is: Text me updates about this order

Customers who leave it empty get no automatic order SMS. The answer is saved on the order. Orders placed before you turned it on, and orders you create by hand, have no answer and still get their SMS. Admin SMS, SMS sent by hand and codes are not affected.

### Duplicate protection

The same SMS for the same order and status is sent at most once in 10 minutes, so switching an order back and forth does not text the customer twice. Sending by hand from the order screen is not limited.

## Admin SMS

Get an SMS yourself when an order reaches a status.

1. Go to **SMS Manager → Notifications → Admin SMS**.
2. Enter your numbers under **Admin phone numbers**, one per line, in international format.
3. Tick the statuses that should text you and edit the messages.
4. Click **Save notifications**.

Every number in the list gets every admin SMS that is turned on. The default for **Processing** is: New order #{order_number} from {billing_first_name} {billing_last_name}: {order_total}.

## Order notes

When you add a note to an order and choose **Note to customer**, SMS Manager can send it by SMS too.

1. Go to **SMS Manager → Notifications → Order notes**.
2. Under **Customer note SMS**, tick **Text the customer when you add a note to customer on an order.**
3. Edit the message. `{customer_note}` is the note text. The default is: Update on order #{order_number}: {customer_note}
4. Click **Save notifications**.

Private notes are never sent.

## Stock alerts

Get an SMS when a product runs low or sells out. Both alerts are off until you turn them on.

1. Go to **SMS Manager → Notifications → Stock**.
2. Tick **Low stock**, **Out of stock**, or both.
3. Under **Send to**, enter the numbers for this alert. Leave it empty to use the **Admin phone numbers**.
4. Edit the messages and click **Save notifications**.

| Alert | Sent when | Default message |
|---|---|---|
| **Low stock** | An order takes a product down to its low stock threshold | Low stock: {product_name} has {stock_quantity} left. |
| **Out of stock** | An order takes the last of a product | Out of stock: {product_name}. |

The thresholds are the ones of WooCommerce, under **WooCommerce → Settings → Products → Inventory** or on the product. The product needs **Track stock quantity for this product**. Each product sends each alert once a day at most, even when more orders come in.

## WordPress alerts

These work with and without WooCommerce, and are off until you turn them on.

1. Go to **SMS Manager → Notifications → WordPress**.
2. Tick the alerts you want.
3. For **New user, to the admins**, enter the numbers under **Send to**, or leave it empty to use the **Admin phone numbers**.
4. Edit the messages and click **Save notifications**.

| Alert | Who gets it | Default message |
|---|---|---|
| **New user, to the admins** | Your numbers, when someone registers or an account is created | New user on {site_name}: {display_name} ({user_email}). |
| **Welcome SMS, to the new user** | The new user, a minute after the account is created | Hi {first_name}, welcome to {site_name}! |

The welcome SMS goes to the user's [login number](https://beautifulplugins.com/docs/sms-manager/login-otp/#who-can-log-in-with-a-code), or the billing phone when there is none. Users without either get no SMS. Accounts created by the WordPress importer send no SMS.

## Contact Form 7

With the free [Contact Form 7](https://wordpress.org/plugins/contact-form-7/) plugin active, each form has an **SMS** tab.

1. Go to **Contact → Contact Forms**, open a form and click the **SMS** tab.
2. To text yourself, tick **Text me when someone sends this form**, and write the **Message to you**. Leave **Your phone numbers** empty to use the **Admin phone numbers**.
3. To text the visitor, tick **Text the person who sent this form**, choose the **Phone field** and write the **Message to the visitor**.
4. Click **Save**.

The messages take the form's own mail tags, for example `[your-name]`. SMS go out after a valid submission that is not spam, also when the email could not be sent. Messages are cut at 459 characters, which is three SMS.

> **Important:** Anyone can type any phone number in a form. To protect your balance, a form texts up to 30 visitors per hour, each number gets one SMS in 10 minutes, and links typed by the visitor are removed from the **Message to the visitor**. Use a spam protection such as Contact Form 7's Turnstile integration as well, and don't put the visitor's free text in that message.

## Merge tags

Click a tag above the messages to insert it where your cursor is. These tags work in order SMS:

| Tag | Replaced with |
|---|---|
| `{order_number}` | The order number |
| `{order_status}` | The status name, for example Processing |
| `{order_total}` | The total with currency, for example $49.90 |
| `{total_amount}` | The total without currency, for example 49.90 |
| `{order_date}` | The order date and time, in your store's date and time format |
| `{billing_first_name}` | The customer's first name |
| `{billing_last_name}` | The customer's last name |
| `{billing_phone}` | The billing phone |
| `{payment_method}` | The payment method title, for example Cash on delivery |
| `{shipping_method}` | The shipping method name |
| `{order_items_count}` | The number of items |
| `{customer_note}` | The note text (order note SMS only) |
| `{view_order_url}` | The link to the order in My Account (empty for guest orders) |
| `{site_name}` | Your store name |
| `{site_url}` | Your store URL |

Stock alerts have `{product_name}` (with the variation), `{product_sku}`, `{stock_quantity}` and `{product_url}`. WordPress alerts have `{first_name}` (or the display name), `{last_name}`, `{display_name}`, `{username}`, `{user_email}` and `{user_role}`. Both also have `{site_name}` and `{site_url}`.

## The SMS counter and preview

Under each message, the counter shows the characters, the number of SMS parts and the encoding, using the preview's sample values:

| Encoding | One SMS | Each part of a longer SMS |
|---|---|---|
| GSM-7 (standard Latin letters, digits, common symbols) | 160 characters | 153 characters |
| Unicode (emoji, non-Latin letters such as Bengali or Arabic) | 70 characters | 67 characters |

A few GSM-7 characters, such as € [ ] { } ^ ~ | and the backslash, count as two. One emoji or non-Latin letter switches the whole message to Unicode, and the counter turns amber to show it. Most gateways bill each part as one SMS.

The preview below the counter shows the message with sample order data.

## Sending an SMS from the order screen

The **Send SMS** box on the order edit screen texts the customer right away.

1. Open the order under **WooCommerce → Orders**.
2. In the **Send SMS** box, choose a template under **Use a template…** or write a message.
3. Click **Send SMS**.

The result appears under the button, the SMS is added to the order notes, and the box lists the SMS sent for the order with a **View in the SMS log** link. Messages sent by hand go out even when **Send automatic SMS** is off.

You can also choose **Send order SMS to customer** in the **Order actions** list to resend the SMS of the order's current status.

## Template rules

**Pro.** Send a different message when an order matches a condition, for example payment instructions for cash on delivery or opening hours for local pickup.

1. Go to **SMS Manager → Settings → Template rules**.
2. Under **When**, choose **Customer SMS** or **Admin SMS** and an order status, or **Any status**.
3. Under **And**, choose a condition and enter its value.
4. Under **Send this message instead**, write the message. Merge tags work as usual.
5. Click **Add rule** for more, then **Save template rules**.

| Condition | Value | Example |
|---|---|---|
| **Payment method is** | Payment method IDs | `cod`, `bacs` |
| **Shipping method is** | Shipping method IDs, or ID:instance | `local_pickup`, `flat_rate:3` |
| **Billing country is** | Two-letter country codes | `BD`, `IN` |
| **Order has a product in category** | Category slugs | `gift-cards` |
| **Order total is at least** | An amount | `100` |
| **Order total is below** | An amount | `20` |
| **Customer role is** | Role IDs, or `guest` without an account | `wholesale`, `guest` |
| **First order of the customer (yes or no)** | `yes` or `no` | `yes` |

Separate several values with commas. Rules are checked from top to bottom and the first match replaces the message. The status must still be turned on under **SMS Manager → Notifications**: rules change what is sent, not whether it is sent.

Example: for **Customer SMS · Processing** with **Payment method is** `cod`:

```
Hi {billing_first_name}, order #{order_number} is confirmed. Please have {order_total} ready for the courier.
```

## Order verification

**Pro.** Fake and mistyped cash on delivery orders cost you the delivery. Order verification keeps new orders on hold until the customer confirms them from the phone number on the order.

1. Go to **SMS Manager → Settings → Order verification**.
2. Tick **Ask customers to confirm their order by SMS**.
3. Choose the **Payment methods**: cash on delivery, bank transfer or check.
4. Set **Cancel after**. The default is 24 hours, and 0 never cancels.
5. Click **Save Changes**.

The checkout itself does not change. After placing the order, the customer gets an SMS with a code and a link. They enter the code on the thank-you page, or open the link and press the button there. The order then moves to the status it would normally have, and the usual order SMS go out.

| Good to know | |
|---|---|
| Known numbers | Logged-in customers who already [verified this number](https://beautifulplugins.com/docs/sms-manager/login-otp/#who-can-log-in-with-a-code) are not asked. You can turn this off. |
| Orders without a valid number | They are not held. |
| Customers who call you | Choose **Confirm the order without a code** in the **Order actions** list. |
| Your gateway is down | An order is never cancelled when no code could be sent. A note on the order tells you to check it. |
| Test mode | Customers get no code, and orders wait until you confirm them. The codes are listed under **Settings → Login & OTP**. |

## Related

- [Phone Login & OTP](https://beautifulplugins.com/docs/sms-manager/login-otp/)
- [SMS Log](https://beautifulplugins.com/docs/sms-manager/logs/)
- [Settings](https://beautifulplugins.com/docs/sms-manager/settings/)
- [Changing messages with filters](https://beautifulplugins.com/docs/sms-manager/developers/#filters)
