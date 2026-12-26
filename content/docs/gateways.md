<!--
Title: Gateways
Slug: gateways
Permalink: https://beautifulplugins.com/docs/sms-manager/gateways/
SEO Title: SMS Gateways — Twilio, Vonage, Plivo & More | SMS Manager
Meta Description: Connect Twilio, Vonage, Plivo, Clickatell, Telnyx, Textlocal or any HTTP SMS API to SMS Manager, use test mode, and set up Pro failover, routing and WhatsApp.
-->

# Gateways

A gateway is the SMS provider that delivers your messages. This page lists every gateway, the credentials each needs, test mode, the custom HTTP gateway, and the Pro gateways, failover, routing and WhatsApp.

SMS go through your own account with the provider, so you pay its rates and nothing else. Gateway passwords, tokens and keys are encrypted when you save them and are never shown again. Leave a saved secret blank to keep it.

## Choosing a gateway

1. Go to **SMS Manager → Gateways**.
2. Select a gateway. Its fields appear below the list.
3. Enter the credentials from the provider's console and click **Save gateways**.
4. Send a test SMS from **Send a test SMS** on the same screen.

The selected gateway is the active one: every SMS goes through it. Fields marked * are required. A gateway marked **Set up** has all its required fields filled in.

## Test mode

Tick **Test mode** to write every SMS to the [SMS log](https://beautifulplugins.com/docs/sms-manager/logs/) instead of sending it. Nothing is sent and nothing is charged. While test mode is on, a notice on every SMS Manager screen reminds you.

> **Tip:** Leave test mode on while you write your messages, then untick it when you are ready to go live.

## Free gateways

| Gateway | Region | Fields |
|---|---|---|
| **Twilio** | Global | Account SID, Auth Token, From number or Messaging Service SID |
| **Vonage** | Global | API key, API secret, Sender |
| **Plivo** | Global | Auth ID, Auth Token, Sender |
| **Clickatell** | Global | API key, Sender (optional) |
| **Telnyx** | Global | API key, From number or sender ID, Messaging profile ID (optional) |
| **Textlocal** | India and UK | Account region, API key, Sender name |
| **Custom HTTP gateway** | Any | See below |

### Twilio

The **From** field takes a Twilio number in international format (`+15005550006`), an alphanumeric sender ID where your countries allow it, or a Messaging Service SID that starts with `MG`. A Messaging Service picks the sender for you.

### Clickatell

Clickatell takes one address for [delivery reports](https://beautifulplugins.com/docs/sms-manager/logs/#delivery-reports) per integration. Copy it from **SMS Manager → Gateways → Clickatell → Delivery reports** and paste it as the status callback URL of your integration in the Clickatell portal.

### Textlocal

Choose the **Account region** your account was opened in: India (`api.textlocal.in`) or UK (`api.txtlocal.com`). The sender name must be approved in your account.

## Custom HTTP gateway

Use it for any provider with an HTTPS API that is not in the list.

| Field | What it does |
|---|---|
| **API URL** | The provider's send endpoint. Must start with `https://`. |
| **Method** | GET or POST. |
| **Body format** | Form fields or JSON, for POST requests. |
| **Parameters** | One `name=value` per line. Use `{to}` (number with +), `{to_digits}` (digits only), `{message}` and `{sender}`. |
| **Headers (optional)** | One `Name: value` per line, for example `Authorization: Bearer your-key`. Stored encrypted. |
| **Sender** | The value of `{sender}`. |
| **Success text (optional)** | Text the response must contain for the SMS to count as sent. Leave blank to accept any 2xx response. |

Example for an API that takes JSON with a bearer token:

```
API URL:     https://api.example-sms.com/v1/send
Method:      POST
Body format: JSON
Parameters:  to={to_digits}
             text={message}
             from={sender}
Headers:     Authorization: Bearer YOUR_API_KEY
Success text: "status":"ok"
```

## Pro gateways

**Pro.** SMS Manager Pro adds 20 gateways to the same list. They work exactly like the free ones: select, enter credentials, save, test.

| Gateway | Region | Fields |
|---|---|---|
| **MessageBird** | Global | Access key, Originator |
| **Sinch** | Global | Service plan ID, API token, Region (US, EU, AU, BR, CA), From |
| **Infobip** | Global | Base URL (`xxxxx.api.infobip.com`), API key, Sender (optional) |
| **BulkSMS** | Global | Token ID, Token secret, From (optional) |
| **ClickSend** | Australia and global | Username, API key, From (optional) |
| **Textmagic** | Global | Username, API key, Sender ID (optional) |
| **SMS.to** | Global | API key, Sender ID (optional) |
| **GatewayAPI** | Europe | API token, Sender, Platform (gatewayapi.com or gatewayapi.eu) |
| **SMSAPI** | Poland and Europe | OAuth token, Sender name (optional), Account (smsapi.com or smsapi.pl) |
| **Africa's Talking** | Africa | Username (or `sandbox`), API key, Sender ID or short code (optional) |
| **Termii** | Nigeria and Africa | API key, Sender ID, Channel (Generic or DND) |
| **Arkesel** | Ghana and Africa | API key, Sender ID |
| **Unifonic** | Middle East | AppSid, Sender ID |
| **Msegat** | Saudi Arabia | Username, API key, Sender name |
| **Netgsm** | Turkey | Subscriber number, Password, Message header |
| **Fast2SMS** | India | API authorization key |
| **Exotel** | India and South East Asia | Account SID, API key, API token, Cluster (Singapore or Mumbai), Sender ID |
| **Alpha SMS** | Bangladesh | API key, Sender ID (optional) |
| **SSL Wireless** | Bangladesh | API token, SID |
| **Semaphore** | Philippines | API key, Sender name (optional) |

> **Note:** Fast2SMS sends only to Indian numbers (+91). Use [routing by country](#routing-by-country) to send other numbers through another gateway.

> **Tip:** With Africa's Talking, enter `sandbox` as the username and a sandbox API key to test without sending real SMS.

## More custom gateways

**Pro.** The free plugin has one custom HTTP gateway. With Pro you can add several, for example one for each local provider.

1. Go to **SMS Manager → Settings → Failover & routing**.
2. Under **More custom HTTP gateways**, enter a **Gateway name** and click **Add gateway** for more.
3. Click **Save custom gateways**.
4. Open **SMS Manager → Gateways**. Each one is in the list with the same fields as the [custom HTTP gateway](#custom-http-gateway).

They can be your active gateway, a backup or a route.

## Failover

**Pro.** When the active gateway returns an error, for example an outage or an empty balance, SMS Manager Pro tries the same message right away with your backup gateways, in order.

1. Set up the backup gateways first: on **SMS Manager → Gateways**, select a backup, enter its credentials, select your main gateway again and click **Save gateways**.
2. Go to **SMS Manager → Settings → Failover & routing**.
3. Choose up to three gateways under **Backup 1**, **Backup 2** and **Backup 3**.
4. Click **Save failover and routing**.

Only gateways that have their credentials filled in are offered. A backup is tried only when the gateway before it fails, so the customer gets the message once. The [SMS log](https://beautifulplugins.com/docs/sms-manager/logs/) shows the gateway that delivered it, and the errors of the gateways tried before.

If every gateway fails, the normal [retries](https://beautifulplugins.com/docs/sms-manager/logs/#background-sending-and-retries) apply, and each retry goes through the whole list again.

## Routing by country

**Pro.** Send numbers that start with a calling code through a different gateway, for example a local provider that is cheaper or more reliable there.

1. Go to **SMS Manager → Settings → Failover & routing**.
2. Under **Routing by country**, enter a **Calling code** without the + (for example `880` for Bangladesh) and choose a **Gateway**.
3. Click **Add route** for more, then **Save failover and routing**.

| Rule | Example |
|---|---|
| The longest matching code wins. | With routes for `880` and `8801`, `+8801712345678` uses the `8801` gateway. |
| Other numbers use the active gateway. | `+447700900123` goes through your main gateway. |
| Backups still apply. | If the routed gateway fails, the main gateway and then the backups are tried. |
| Test mode and test SMS are not routed. | Test mode always writes to the log. |

Codes can have up to 6 digits, so you can route by mobile network prefix where numbers allow it.

## WhatsApp

**Pro.** Send messages through the WhatsApp Cloud API from Meta, and by SMS when WhatsApp cannot deliver them. You need a Meta business account, a phone number for WhatsApp and approved message templates. Meta charges you for the messages at its own rates.

1. Go to **SMS Manager → Settings → WhatsApp** and tick **Send messages through WhatsApp**.
2. Enter the **Phone number ID** and the **Access token** from your app on developers.facebook.com. Use a permanent token of a system user, because the token shown under API Setup expires.
3. Enter the **App secret** and click **Save Changes**.
4. In your Meta app, open **WhatsApp → Configuration**, enter the **Callback URL** and the **Verify token** shown on the tab, and subscribe to the field `messages`.
5. Under **Templates**, choose a **Message**, enter the **Template name** and **Language code** as they appear in WhatsApp Manager, and write the value of each variable on its own line, in order.
6. Save, then use **Send a test**. It sends a real WhatsApp message, also in test mode.

Variables can use the [merge tags](https://beautifulplugins.com/docs/sms-manager/notifications/#merge-tags) of order SMS, `{message}` for the whole SMS text and `{code}` for codes. Messages with a code need a template of the category **Authentication** with `{code}` as its only variable.

| What happens | Result |
|---|---|
| The message has no template | It goes out by SMS as usual. |
| WhatsApp refuses the message | The SMS is sent right away. |
| WhatsApp accepts it but cannot deliver it | The SMS is sent when Meta reports the failure. This needs the webhook from step 4. |
| The customer gets or reads it | The [SMS log](https://beautifulplugins.com/docs/sms-manager/logs/) shows **Delivered**, or **WhatsApp (read)** as the gateway. |

> **Important:** Customers must have agreed to get WhatsApp messages from you.

## Related

- [Getting Started](https://beautifulplugins.com/docs/sms-manager/getting-started/)
- [SMS Log](https://beautifulplugins.com/docs/sms-manager/logs/)
- [Adding your own gateway](https://beautifulplugins.com/docs/sms-manager/developers/#adding-a-gateway)
