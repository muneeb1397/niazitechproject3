# Olympia Booking plugin guide

## Install

Copy `wp-content/plugins/olympia-booking` to the site and activate it. Add the shortcode `[olympia_booking_form]` to the Book page. Requires PHP 7.4+.

## Admin

The **Olympia** menu has three screens (administrators only):

- **Bookings**: list with status, date range and search filters. Open a booking to change status, date, time, hours, total, payment status and internal notes, or cancel it (optionally emailing the customer).
- **Blocked Dates**: single days or ranges that customers cannot book.
- **Settings**: hourly rate (default 57), minimum hours (default 2), maximum hours, currency, services, extras, opening days, time slots, bookings per slot, Stripe, email text and business details (phone, email, ABN, WhatsApp, social links).

Services and extras take a price, a blank value, or `TBC`. A blank service price uses the hourly rate. `TBC` charges the hourly rate as an estimate and tells the customer the final price is to be confirmed. A `TBC` extra adds nothing to the total and is listed on the booking so you can price it later by editing the total.

## Payments

Stripe is OFF by default and customers pay after the clean. To turn it on, enter the secret key and webhook signing secret, add `https://YOUR-SITE/wp-json/olympia/v1/stripe-webhook` as a Stripe webhook for `checkout.session.completed` and `checkout.session.expired`, then tick **Take payment online**. A paid webhook marks the booking paid and confirmed. An expired session cancels the booking and emails the customer. If Stripe is unreachable, the booking is still saved as pay after the clean.

## Email delivery

The plugin sends mail with `wp_mail`. On shared hosting use an SMTP plugin (for example WP Mail SMTP or FluentSMTP) with the mailbox created in hPanel, or set the From email in plugin settings to an address on your domain. Check that a test booking email reaches the inbox, not spam.

## Service area

`data/melbourne-postcodes.php` holds the postcode ranges (an approximation of ABS Greater Melbourne) and a suburb name list. Edit it to widen or narrow the area.

## REST API (`olympia/v1`)

| Route | Method | Purpose |
|---|---|---|
| `/nonce` | GET | Fresh nonce for the form (cache safe) |
| `/check-area?q=` | GET | Suburb or postcode check |
| `/availability[?date=]` | GET | Unavailable dates, or slots for a date |
| `/create-booking` | POST | Create a booking. Server recalculates the price and rejects a mismatch |
| `/stripe-webhook` | POST | Stripe events (signature verified) |

Spam protection: nonce, honeypot field, and a rate limit (10 requests per 10 minutes per IP, filter `olympia_rate_limit`).

## Tests

- `scripts/e2e/run.sh` (browser test of the booking flow, contact form and admin; installs Playwright into `.pw/`).
- `npx @wp-playground/cli php --mount=$PWD:/repo -- /repo/wp-content/plugins/olympia-booking/tests/test-pricing.php` (price, area and date logic).
- `scripts/smoke-test.sh` boots WordPress and posts valid and invalid bookings to the REST API, checking emails via a capture mu-plugin (needs `jq`).
