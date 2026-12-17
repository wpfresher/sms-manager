<!--
Title: Notifications
Slug: notifications
Permalink: https://beautifulplugins.com/docs/sms-manager/notifications/
SEO Title: WooCommerce Order SMS Templates & Merge Tags | SMS Manager
Meta Description: Set up customer and admin SMS for every WooCommerce order status, use merge tags, count SMS parts, send SMS from the order screen and add Pro template rules.
-->

# Notifications

This page covers which SMS are sent for WooCommerce orders, how to write them, and how to send an SMS by hand from an order. Messages are set up under **SMS Manager → Notifications**, in three tabs: **Customer SMS**, **Admin SMS** and **Order notes**.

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

## Merge tags

Click a tag above the messages to insert it where your cursor is.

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

## The SMS counter and preview

Under each message, the counter shows the characters, the number of SMS parts and the encoding, using the preview's sample values:

| Encoding | One SMS | Each part of a longer SMS |
|---|---|---|
| GSM-7 (standard Latin letters, digits, common symbols) | 160 characters | 153 characters |
| Unicode (emoji, non-Latin letters such as Bengali or Arabic) | 70 characters | 67 characters |

A few GSM-7 characters, such as `€ [ ] { } ^ ~ | \`, count as two. One emoji or non-Latin letter switches the whole message to Unicode, and the counter turns amber to show it. Most gateways bill each part as one SMS.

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

Separate several values with commas. Rules are checked from top to bottom and the first match replaces the message. The status must still be turned on under **SMS Manager → Notifications**: rules change what is sent, not whether it is sent.

Example: for **Customer SMS · Processing** with **Payment method is** `cod`:

```
Hi {billing_first_name}, order #{order_number} is confirmed. Please have {order_total} ready for the courier.
```

## Related

- [SMS Log](https://beautifulplugins.com/docs/sms-manager/logs/)
- [Settings](https://beautifulplugins.com/docs/sms-manager/settings/)
- [Changing messages with filters](https://beautifulplugins.com/docs/sms-manager/developers/#filters)
