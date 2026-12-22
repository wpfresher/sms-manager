<!--
Title: Phone Login & OTP
Slug: login-otp
Permalink: https://beautifulplugins.com/docs/sms-manager/login-otp/
SEO Title: OTP Login by SMS for WordPress & WooCommerce | SMS Manager
Meta Description: Let customers log in, register and reset their password with an SMS code. Set up the forms, the limits against SMS pumping, two-factor login and the popup.
-->

# Phone Login & OTP

Customers can log in with a one-time code (OTP) sent to their phone instead of a password. This page covers the login forms, registration, password reset, the protection against abuse, and the **Pro** two-factor login and login popup.

## Turning phone login on

1. Set up a [gateway](https://beautifulplugins.com/docs/sms-manager/gateways/), or turn on test mode to try it first.
2. Go to **SMS Manager → Settings → Login & OTP**.
3. Under **Login by SMS**, tick **Let users log in with a code sent to their phone**.
4. Under **Countries**, choose the countries your customers live in.
5. Click **Save Changes**, then open your login page in a private window and log in with your number.

Phone login works even when **Send automatic SMS** is off. It does not need WooCommerce.

## Where the form appears

| Place | How |
|---|---|
| WordPress login screen | Tick **The WordPress login screen** under **Show it on**. |
| My Account and the checkout login | Tick **My Account and the checkout login**. Needs WooCommerce. |
| Any page | Add the **SMS Login** block, or the `[smsm_login]` shortcode. |

The shortcode takes two optional attributes: `[smsm_login title="Log in" redirect="/members/"]`. The redirect has to be a page of your site.

Without JavaScript the forms cannot send a code, so the normal password login stays available next to them.

## Who can log in with a code

A user needs a **login number**: a mobile number they verified with a code. Each number belongs to one account.

- Users add or change it under **My Account → Account details**, or in their WordPress profile.
- An administrator can enter a number for a user on the user's profile screen. Only enter a number you know belongs to that person, because it can be used to log in.
- Users created with an SMS code have one from the start.

| Setting | Default | What it does |
|---|---|---|
| **Phone number and password, in the normal login form** | On | Users can type their login number in place of the username. |
| **Resetting the password with a code** | On | Adds **Reset it with an SMS code** to the lost password forms. |
| **Logging in with the billing phone** | Off | Also accepts the billing phone of customers who have not verified a number. Billing phones were never checked, so a typo or a recycled number can open the account to someone else. |
| **SMS login for administrators, shop managers and editors** | Off | These accounts need their password. SMS can be intercepted, and these accounts control the site. |
| **Page after login** | Empty | Empty opens My Account, or the dashboard for staff. |

## Registration

| Setting | Default | What it does |
|---|---|---|
| **Create an account when a new number logs in** | Off | A visitor with an unknown number confirms the code, enters an email address and gets an account. Works even when registration is off elsewhere. |
| **Require a verified number on the registration forms** | Off | The WordPress and WooCommerce registration forms ask for a number and a code. |

When the email address already has an account, the visitor is asked to log in with the password and add the number there. This stops someone from taking over an account by typing its email address.

## The code and the message

| Setting | Default | Range |
|---|---|---|
| **Digits in a code** | 6 | 4 to 8 |
| **Code expires after (minutes)** | 5 | 1 to 30 |
| **Wrong codes allowed** | 5 | 3 to 10 |
| **Add the line that lets phones fill the code in** | Off | |

Change the text under **Message** with `{code}`, `{minutes}` and `{site_name}`. Keep it short, so it fits one SMS. If your country needs registered templates, register this text with your provider.

Codes are stored hashed and work once. The [SMS log](https://beautifulplugins.com/docs/sms-manager/logs/) shows the SMS without the code. iPhones and many Android keyboards suggest the code when the SMS arrives. The optional line adds your domain and the code at the end of the SMS, so that Chrome on Android can fill it in too. It can make the message longer, so check first that your gateway accepts it.

## Protection against abuse

Bots request codes for expensive numbers to earn a share of the SMS price. This is called SMS pumping. These limits are on from the start:

| Setting | Default | What it does |
|---|---|---|
| **Countries** | Your store's country | Codes go only to numbers in these countries. **Allow every country** is not recommended. |
| **Wait before a new code (seconds)** | 60 | The time between two codes for the same number. |
| **Codes per number and hour** | 5 | A number can get twice as many in a day. |
| **Codes per IP address and hour** | 20 | Raise it when many customers share one address, such as an office. |
| **Codes per hour for the whole site** | 100 | Codes stop and you get an email when the site reaches it. 0 turns the cap off. |
| **Cloudflare Turnstile** | Off | Enter a site key and a secret key to add Cloudflare's free bot check. The form then loads a script from Cloudflare. |

The forms give the same answer for known and unknown numbers when registration is off, so nobody can use them to find out who has an account.

> **Important:** Behind a proxy or CDN that hides the visitor's address, every visitor can look like one IP address. Set the real address with the [`smsm_client_ip` filter](https://beautifulplugins.com/docs/sms-manager/developers/#filters).

## Trying it in test mode

In test mode no SMS is sent. Ask for a code on your login form, then open **SMS Manager → Settings → Login & OTP**: the code is listed under **Codes from test mode** until it expires.

## Two-factor login

**Pro.** Ask for a code from the phone after the password.

1. Go to **SMS Manager → Settings → 2FA & login popup**.
2. Tick **Ask for a code from the phone after the password**.
3. Choose the **Roles**. Administrator and shop manager are ticked by default.
4. Set **Trusted devices**: the days without a code on a device the user trusts. The default is 30, and 0 always asks.
5. Save, then open your own profile, verify your **Login number** and click the button to create backup codes.

| Good to know | |
|---|---|
| Users without a verified number | They can still log in and are asked to add one. |
| Backup codes | Eight codes that each work once. They are shown only when they are created. |
| SMS-only login | The chosen roles cannot log in or reset their password with an SMS code alone. |
| Apps and XML-RPC | A password is refused for these roles. Use a WordPress application password. |

Two-factor login pauses while test mode is on or no gateway is set up, so nobody is locked out. If SMS stop arriving and you have no backup code, add this to `wp-config.php`, log in, and remove it again:

```php
define( 'SMSM_PRO_DISABLE_2FA', true );
```

## Login popup

**Pro.** Show the SMS login in a popup on any page. It needs phone login to be on.

1. Go to **SMS Manager → Settings → 2FA & login popup**.
2. Under **Login popup**, tick **Let visitors log in with an SMS code in a popup**.
3. Set the **Heading**, **Text** and **Position** (**Center** or **Side panel**).
4. Add a link or menu item to `#smsm-login`, or give any element the CSS class `smsm-login-open`.

**Also open it from links to the My Account page** is on by default. Tick **Use my own colours for the popup and all SMS code forms** to set the button colour, its text colour and the corner radius.

## Redirects by role and login before checkout

**Pro.** On the same tab:

- **Page after logging in** sends each role to its own page. The first matching role wins. It applies to SMS, WordPress and WooCommerce logins, unless the visitor was on the way to another page.
- **Checkout** can send visitors to My Account to log in before they check out.

## Related

- [Settings](https://beautifulplugins.com/docs/sms-manager/settings/)
- [Checkout consent and phone check](https://beautifulplugins.com/docs/sms-manager/notifications/#asking-for-consent-at-checkout)
- [Login hooks for developers](https://beautifulplugins.com/docs/sms-manager/developers/#phone-login-hooks)
