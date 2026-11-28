=== DroploPay for WooCommerce ===
Contributors: droplopay
Tags: bkash, nagad, rocket, payment gateway, bangladesh
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept bKash, Nagad, Rocket, Upay and bank payments in WooCommerce, verified automatically by SMS through your DroploPay panel.

== Description ==

DroploPay for WooCommerce lets your customers pay with **bKash, Nagad, Rocket, Upay, bank transfer** and other Bangladeshi payment methods. Payments are verified automatically by the DroploPay SMS app, and your orders are marked as paid within seconds.

The money goes straight from your customer to your own bKash, Nagad, Rocket or bank account. DroploPay never holds your money, and you don't need a merchant account.

= Features =

* Works with the classic checkout and the new Cart & Checkout blocks
* Automatic order confirmation by webhook and on customer return
* Every payment is re-verified with the DroploPay API, so fake callbacks are ignored
* Partial or pending payments are put On hold for your review
* Supports stores in other currencies with an exchange rate to BDT
* Compatible with WooCommerce High-Performance Order Storage (HPOS)
* Debug log for easy troubleshooting

= How it works =

1. The customer chooses DroploPay at checkout and is sent to your DroploPay payment page.
2. They pay to your bKash, Nagad, Rocket or bank account and enter the transaction ID.
3. The DroploPay SMS app on your phone reads the payment SMS and confirms the payment.
4. The plugin verifies the payment with the API and marks the order as paid.

A DroploPay account is required. A free plan is available at [droplopay.com](https://droplopay.com).

== External services ==

This plugin connects to the **DroploPay API** to create payments and to verify them. It is required for the plugin to work.

* **What is sent and when:** when a customer places an order with DroploPay, the plugin sends the customer's name, email address, order amount, order ID and order key, and your store's return, cancel and webhook URLs to your DroploPay panel. When the customer returns or a webhook arrives, the plugin sends the payment's invoice ID to check its status.
* **Where it is sent:** to the DroploPay panel address you enter in the settings (for example `https://yourname.droplo.online` or your own self-hosted DroploPay server).
* The service is provided by DroploPay: [Terms of Service](https://droplopay.com/terms.php), [Privacy Policy](https://droplopay.com/privacy.php).

== Installation ==

1. Install the plugin from **Plugins > Add New** (search "DroploPay") or upload the plugin zip, then activate it.
2. Go to **WooCommerce > Settings > Payments > DroploPay**.
3. Enter your **Panel URL** (for example `https://yourname.droplo.online`).
4. In your DroploPay panel, open **API Keys**, create a key with the `payment:checkout` and `payment:verify` permissions, and paste it in **API Key**.
5. Enable the gateway and save.

== Frequently Asked Questions ==

= Do I need a DroploPay account? =

Yes. The plugin connects your store to your DroploPay panel. You can start with the free plan at [droplopay.com](https://droplopay.com).

= Do I need a bKash or Nagad merchant account? =

No. You can receive payments on a personal, agent or merchant number, or a bank account.

= Does it work with the block-based checkout? =

Yes. It supports both the classic checkout and the WooCommerce Cart & Checkout blocks.

= My store currency is USD. Can I still use it? =

Yes. Set the **Exchange rate to BDT** (for example 120) and the amount will be converted before payment.

= Where can I get help? =

Join our [Discord community](https://discord.gg/kB5eECvszk) or open a ticket at [droplopay.com](https://droplopay.com/submitticket.php).

== Changelog ==

= 1.1.0 =
* New: support for the WooCommerce Cart & Checkout blocks.
* New: translation ready.
* Improved: code updated to WordPress coding standards.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
Adds support for the block-based checkout.
