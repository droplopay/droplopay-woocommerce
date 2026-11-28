# DroploPay for WooCommerce

Accept **bKash, Nagad, Rocket, Upay, bank transfer** and more on your WooCommerce store, verified automatically by SMS through your [DroploPay](https://droplopay.com) panel.

Money goes straight to your own account. No merchant account needed.

## Features
- One-click checkout redirect to your DroploPay payment page
- Automatic order confirmation (webhook + return verification)
- Every payment is re-verified with the API, so fake callbacks are ignored
- Partial or pending payments are put **On hold** for review
- Supports non-BDT stores with an exchange rate
- WooCommerce HPOS compatible

## Requirements
- WordPress 5.8+, WooCommerce 6.0+, PHP 7.4+
- A DroploPay panel ([start free](https://droplopay.com))

## Installation
1. Download this repository: **Code → Download ZIP**
2. WordPress → **Plugins → Add New → Upload Plugin** → choose the zip → **Install** → **Activate**
3. Go to **WooCommerce → Settings → Payments → Droplo Pay**

## Setup
| Setting | Value |
|---|---|
| Panel URL | Your panel address, e.g. `https://yourname.droplo.online` |
| API Key | Panel → **Developers → API Keys** (needs `payment:checkout` and `payment:verify`) |
| Exchange rate | Only if your store currency is not BDT (e.g. `120` for USD) |
| Order status | `Processing` or `Completed` after payment |

Enable the gateway and save. Done!

## Troubleshooting
Turn on **Debug log**, then check **WooCommerce → Status → Logs → droplopay**.

## Support
- 💬 Discord: https://discord.gg/kB5eECvszk
- 🎫 Ticket: https://droplopay.com/submitticket.php
- 🌐 Website: https://droplopay.com

## License
GPL-2.0-or-later
