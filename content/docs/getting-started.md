<!--
Title: Getting Started
Slug: getting-started
Permalink: https://beautifulplugins.com/docs/sms-manager/getting-started/
SEO Title: Getting Started with SMS Manager — Install & Send Your First SMS
Meta Description: Install SMS Manager, run the setup wizard, connect your SMS gateway or test mode, and send your first WooCommerce order SMS in about five minutes.
-->

# Getting Started

This page takes you from installing SMS Manager to your first order SMS in about five minutes. It also covers installing SMS Manager Pro and upgrading from version 1.x.

## Requirements

| | Minimum |
|---|---|
| WordPress | 6.5 |
| PHP | 7.4 |
| WooCommerce | 8.9, for order SMS |
| SMS gateway | An account with a [supported gateway](https://beautifulplugins.com/docs/sms-manager/gateways/), or test mode |
| SMS Manager Pro 1.1 (**Pro**) | SMS Manager 2.1.0 or later |

The gateways, the test SMS, phone login and the SMS log work without WooCommerce. Order SMS need it.

## Installing SMS Manager

1. In your dashboard, go to **Plugins → Add New**.
2. Search for **SMS Manager**.
3. Click **Install Now**, then **Activate**.

The setup wizard opens. If you close it, you can start it again with **Run the setup wizard** on **SMS Manager → Dashboard**.

## The setup wizard

### 1. Gateway

Choose how SMS are sent:

- **Test mode**: no account needed. Every SMS is written to the [SMS log](https://beautifulplugins.com/docs/sms-manager/logs/) and nothing is sent or charged. Use it to set up your messages first.
- **A gateway**: choose your provider and paste the credentials from its console. Each field says where to find the value.

Click **Save and continue**.

### 2. Test SMS

Enter your own number in international format, for example `+447700900123`, and click **Send test SMS**. In test mode the message appears in the log. With a gateway it arrives on your phone, or the notice shows the gateway's error.

### 3. Features

1. Tick the order statuses that send the customer an SMS. **Completed** is ticked by default.
2. Optionally enter your number under **Text me about new orders** to get an SMS for each new order.
3. Optionally tick **Let customers log in with an SMS code** to turn on [phone login](https://beautifulplugins.com/docs/sms-manager/login-otp/). Codes go only to numbers in your own country until you allow more.
4. Keep **Turn SMS sending on** ticked.
5. Click **Finish setup**.

Each status starts with a ready-made message. Edit them under **SMS Manager → Notifications**.

> **Tip:** Change the status of a test order to **Processing** or **Completed** and open **SMS Manager → Logs** to see the SMS it sent.

## Going live

When your messages look right in test mode:

1. Go to **SMS Manager → Gateways**.
2. Untick **Test mode**.
3. Select your gateway, enter its credentials and click **Save gateways**.
4. Send a test SMS from the same screen.

> **Important:** Many countries require a registered sender ID or template (for example DLT in India). If your gateway rejects messages, the log shows its error. Check your gateway's console for the rules that apply to your numbers.

## Installing SMS Manager Pro

**Pro.** SMS Manager Pro 1.1 needs the free SMS Manager 2.1.0 or later, active. Update the free plugin first.

1. Download `sms-manager-pro.zip` from your account on beautifulplugins.com.
2. Go to **Plugins → Add New → Upload Plugin**, choose the ZIP and click **Install Now**, then **Activate**.
3. On the **Plugins** screen, click **License** under SMS Manager Pro, enter your licence key and activate it.

The Pro features appear once the licence is active: the 20 Pro gateways under **SMS Manager → Gateways**, the **Failover & routing**, **Template rules**, **Order verification**, **2FA & login popup** and **WhatsApp** tabs under **SMS Manager → Settings**, **SMS Manager → Reports**, and **Export CSV** under the log.

> **Note:** While the licence is inactive or expired, the free plugin keeps working and your Pro settings are kept.

## Updating to 2.1.0

Nothing changes until you turn it on: phone login, consent at checkout and the phone check are off after the update. Phone numbers are now checked against the numbering plan of each country, so a number that cannot exist is marked **Failed** in the log instead of being sent.

## Upgrading from SMS Manager 1.x

Version 2.0.0 moves your settings over automatically on the first page load after the update:

- Your Twilio Account SID, Auth Token and number become the **Twilio** gateway, and Twilio becomes the active gateway.
- Your message becomes the **Completed** customer template, turned on.
- The **Enable SMS Notifications** switch becomes **Send automatic SMS** under **SMS Manager → Settings**.

No other statuses are turned on, so your customers get the same SMS as before. The old **Settings → SMS Manager** page now redirects to **SMS Manager → Gateways**.

## Related

- [Phone Login & OTP](https://beautifulplugins.com/docs/sms-manager/login-otp/)
- [Gateways](https://beautifulplugins.com/docs/sms-manager/gateways/)
- [Notifications](https://beautifulplugins.com/docs/sms-manager/notifications/)
- [FAQ](https://beautifulplugins.com/docs/sms-manager/faq/)
