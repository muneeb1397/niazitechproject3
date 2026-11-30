# Test report: Olympia Cleaning House (branch fix/full-test)

Environment: WordPress Playground (SQLite, WASM PHP) via `scripts/dev.sh`. Native PHP and Docker are unavailable. Browser tests use Playwright Chromium. Emails are captured with a `pre_wp_mail` filter. Stripe's Checkout API is faked with `pre_http_request`, and webhooks are signed with HMAC-SHA256 using a test secret.

## Results

| Area | Method | Result |
|---|---|---|
| PHP syntax | `scripts/lint-php.sh` (23 files) | PASS |
| Price, area, date logic | `tests/test-pricing.php` via Playground CLI | PASS |
| Page loads, SEO, unique titles | `scripts/smoke-test.sh` | PASS |
| Booking REST (valid, full slot, bad postcode, tampered price, min hours, blocked date, Sunday, bad nonce) | `scripts/smoke-test.sh` | PASS |
| Customer + owner emails on booking | smoke test and e2e | PASS |
| Stripe Checkout creation (returns checkout_url) | smoke test with faked API | PASS |
| Webhook: bad signature rejected, signed completed accepted, "Booking confirmed" emailed | smoke test | PASS |
| Webhook: signed expired accepted, customer emailed "Booking not completed", slot freed, paid slot kept | smoke test | PASS |
| 375px width, no horizontal scroll on /, /book/, /services/, /about/, /contact/, /terms/ | `scripts/e2e/run.sh` | PASS |
| ?service= preselect (standard, one-off, deep-clean, end-of-lease) | e2e | PASS |
| Full booking flow in browser (all 8 steps to confirmation) | e2e | PASS after fix 1 |
| Out-of-area postcode message and disabled Next | e2e | PASS |
| Contact form and email | e2e | PASS |
| Admin: list, edit, confirm (emails customer without ticking), Status dropdown to Cancelled (emails customer) | e2e | PASS |
| Admin: add blocked date, date unavailable in API | e2e | PASS |
| Home page: no placeholder how-it-works image, hero wording follows Stripe setting | e2e | PASS |
| No JavaScript page errors | e2e | PASS |

## Fixed

1. **Booking form froze on the Hours step (serious).** `wp_localize_script` turns top level numbers into strings, so `C.maxHours + 0.001` became string concatenation and the hours loop never ended. The browser tab hung when a customer pressed Next on the first step. Fixed in `assets/booking.js` by coercing `minHours` and `maxHours` to numbers. Found by the browser test; the REST-only smoke test could not see it.
2. Customer "Booking confirmed" email now always sends when a booking is confirmed in admin.
3. Customer is emailed ("Booking not completed") when a Stripe session expires.
4. Changing Status to Cancelled in the edit form sends the cancel email (setting `send_cancel_email` or the notify box), like the Cancel action.
5. Stripe settings text lists `checkout.session.expired`; docs updated.
6. "Pay after the clean" wording: Book page copy and default SEO description no longer say it; hero, How it works step and FAQ switch with the Stripe setting.
7. Slot capacity race: a short lock (`olympia_slot_lock`, atomic `add_option`) around the capacity check and insert, plus the existing recheck after insert.
8. Placeholder image removed from How it works on the home page.
9. Flaky smoke check "home section why-us": cause was `curl | grep -q` closing the pipe early. The home page is now fetched once and searched.
10. Smoke test raises the rate limit through the `olympia_rate_limit` filter so Stripe cases are not throttled.
11. Browser test added at `scripts/e2e/` (Playwright installs into gitignored `.pw/`).

## Unresolved / limits

- Slot lock cannot be proven under true concurrency here (Playground serves one PHP request at a time). The logic was reviewed and the post-insert recheck remains as backup.
- Real Stripe, real email delivery and Hostinger hosting were not tested.
- Existing sites keep their edited Book page text; the importer text changed only for fresh imports.
- Deep clean, one-off and end-of-lease prices are estimates (TBC) by design.

## Zips

Rebuilt into `dist/` (gitignored). sha256 values are in the hand-off message and change only if code changes.
