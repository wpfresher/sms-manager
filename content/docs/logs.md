<!--
Title: SMS Log
Slug: logs
Permalink: https://beautifulplugins.com/docs/sms-manager/logs/
SEO Title: SMS Log, Retries & Reports | SMS Manager for WooCommerce
Meta Description: See every SMS SMS Manager sends, with gateway responses, filters, resend, retries and retention, plus Pro reports and CSV export.
-->

# SMS Log

Every SMS that SMS Manager sends, or tries to send, is recorded under **SMS Manager → Logs**. This page explains the statuses, filters, resending, retries and how long entries are kept, and the Pro reports and CSV export.

## What each entry shows

| Column | What it shows |
|---|---|
| **Date** | When the SMS was created, in your site's time zone. |
| **To** | The number in international format. |
| **Message** | The text sent, its number of SMS parts and, for failed SMS, the gateway's response. |
| **Status** | See below. |
| **Gateway** | The gateway that sent it, and the gateway's message ID. |
| **Source** | What triggered it: an order status, an admin SMS, an order note, a stock or WordPress alert, a contact form, a login code, a test SMS, the REST API, WP-CLI or an SMS sent by hand. It links to the order, product, user or form. |

## Statuses

| Status | Meaning |
|---|---|
| **Queued** | Waiting to be sent in the background, or waiting for a retry. |
| **Sent** | The gateway accepted the message. |
| **Delivered** | The gateway confirmed that the message reached the phone. See [Delivery reports](#delivery-reports). |
| **Failed** | The gateway refused it after every attempt, reported later that it could not be delivered, or the number was invalid. The error is shown under the message. |
| **Test** | Written by test mode, not sent. |
| **Skipped** | Stopped before sending, for example by a developer filter. |

## Delivery reports

**Sent** only means that the gateway accepted the message. When the gateway reports what happened next, the entry changes to **Delivered** or **Failed**. An order SMS that was not delivered is also noted on the order.

| Gateway | Setup |
|---|---|
| Twilio, Vonage, Plivo, Telnyx, Textlocal | Nothing to set up. The report address goes out with each message. |
| Clickatell | Copy the address under **SMS Manager → Gateways → Clickatell → Delivery reports**, and paste it as the status callback URL of your integration in the Clickatell portal. |
| WhatsApp (**Pro**) | See [WhatsApp](https://beautifulplugins.com/docs/sms-manager/gateways/#whatsapp). |
| Custom HTTP gateway and the **Pro** regional gateways | No reports. Their messages stay **Sent**. |

Each address is signed, so nobody else can change the log. Some networks never confirm delivery, and those messages stay **Sent**. Local sites without a public address get no reports.

## Filtering and searching

- Click a status above the table to show only those entries.
- Use **All gateways** and the two date fields, then **Filter**, to narrow by gateway and date.
- Use **Search SMS** to find a number or a word in the message.
- Open an order's entries from the **View in the SMS log** link in its **Send SMS** box.

Choose how many entries a page shows under **Screen Options**.

## Resending and deleting

Hover over an entry and click **Send again** to send the same message to the same number again through the active gateway. The resend is a new entry, so the original stays as it was. Click **Delete** to remove an entry, or tick several and use **Bulk actions**.

> **Note:** Codes are masked in the log, so a login code can't be read or resent. The same goes for messages a developer marks as sensitive.

## Background sending and retries

With **Send automatic SMS in the background** on (the default), order SMS are queued and sent a moment later by Action Scheduler (part of WooCommerce), or WP-Cron without WooCommerce. Checkout never waits for the gateway.

When a gateway returns an error, the SMS stays **Queued** and is tried again after 1 minute, then after 5 minutes. After 3 attempts it is marked **Failed**, and a note is added to the order.

Test SMS and SMS sent by hand from the order screen are sent immediately, so you see the result right away.

## How long entries are kept

Entries older than **Keep the SMS log for** (**SMS Manager → Settings**, 30 days by default) are deleted once a day. The free plugin offers 7, 14 or 30 days.

**Pro.** SMS Manager Pro adds 60, 90, 180 and 365 days, and **Forever**.

> **Important:** The log holds phone numbers and message text, which are personal data. Keep it only as long as you need it. SMS Manager adds the log to **Tools → Export Personal Data** and **Tools → Erase Personal Data**, so you can answer data requests.

## Reports

**Pro.** **SMS Manager → Reports** turns the log into a summary for the last 7, 30, 90 or 365 days.

| Report | What it shows |
|---|---|
| **Sent**, **Failed** | Messages the gateways accepted or refused. Test mode messages are not counted. |
| **Success rate** | Sent as a share of sent and failed. |
| **SMS parts billed** | The SMS parts of the sent messages, which is what most gateways charge for. |
| **Messages per day** | A chart of sent and failed messages per day. Hover over a day for its numbers. |
| **By gateway** | Sent, failed and SMS parts per gateway. Shows how much failover is used. |
| **By country** | Sent and failed per destination country, from the calling code. Countries that share a code are shown under the main one, for example +1 under the United States. |

Reports read the SMS log, so they cover only what the log still holds. Choose a longer retention period to keep more history.

## Exporting the log to CSV

**Pro.** Under the log table, **Export CSV** downloads every entry that matches the current status, gateway, date and search filters.

The file has one row per SMS with the ID, date, number, message, status, gateway, gateway message ID, error, attempts, SMS parts, source and order number. It is UTF-8, so non-Latin messages open correctly in spreadsheet apps.

## Related

- [Settings](https://beautifulplugins.com/docs/sms-manager/settings/)
- [Troubleshooting](https://beautifulplugins.com/docs/sms-manager/faq/#troubleshooting)
