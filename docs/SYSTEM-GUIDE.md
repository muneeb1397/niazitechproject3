# Olympia Cleaning House: system guide

One document that explains how the whole site works and how to configure it. It is written from the code on `main`. Where a setting is named, it exists in the code. For step by step hosting, see `docs/HOSTINGER-DEPLOYMENT.md`. For the owner's non-technical guide, see `docs/CLIENT-HANDOVER.md`.

## 1. What this is

A WordPress site for a Melbourne house cleaning business.

- **Theme** `olympia-cleaning` (`wp-content/themes/olympia-cleaning/`): pages, header, footer, home page, contact form, SEO tags, Customizer options.
- **Plugin** `olympia-booking` (`wp-content/plugins/olympia-booking/`): online booking form, pricing, availability, admin screens, emails, optional Stripe payment.
- **No build step, no Composer, no page builder.** PHP 7.4 or newer.

The theme reads business details (phone, email, ABN, rate, services) from the plugin settings, so most things are set in one place: **Olympia > Settings**. The theme still works without the plugin, using placeholder values.

## 2. Ways to run it

| Purpose | How |
|---|---|
| Preview | The WordPress Playground link that loads `main` from GitHub. Data is temporary and resets, so do not use it for real bookings. |
| Installable zips | Branch `downloads`: [theme zip](https://github.com/muneeb1397/niazitechproject3/raw/downloads/olympia-cleaning-theme.zip) and [plugin zip](https://github.com/muneeb1397/niazitechproject3/raw/downloads/olympia-booking-plugin.zip). Upload under Appearance > Themes and Plugins > Add New > Upload. |
| Build zips yourself | `scripts/build-zips.sh` writes `dist/olympia-cleaning-theme.zip` and `dist/olympia-booking-plugin.zip` (the `tests/` folder is excluded). |
| Local dev | `scripts/dev.sh [port]` starts WordPress Playground CLI (Node 22+, SQLite) at `http://127.0.0.1:9400` with the theme and plugin mounted. The server lives only while the command runs. |
| Checks | `scripts/lint-php.sh` (syntax only), `scripts/smoke-test.sh` (boots the site, requests key URLs and the booking API, needs `jq`). |
| Production | Any WordPress host. Hostinger is recommended. The client has not chosen hosting yet. See `docs/HOSTINGER-DEPLOYMENT.md` and `docs/SETUP.md`. |

## 3. First-time setup on a fresh WordPress

1. Install WordPress on the host.
2. Upload and activate the theme (Appearance > Themes). On first activation it runs setup automatically if it has not run before.
3. Upload and activate the plugin (Plugins). Activation stores empty settings, so the defaults in section 5 apply.
4. Open **Tools > Olympia Setup** and click **Run setup** if the pages are missing. Setup:
   - creates the pages Home, Services, Book Online, About Us, Contact, Privacy Policy and Terms from `content/pages/*.html` in the theme (existing pages are kept),
   - creates the menus "Olympia Primary" and "Olympia Footer" and assigns them to the `primary` and `footer` locations,
   - sets the static front page to Home and the Privacy Policy page,
   - sets permalinks to `/%postname%/`,
   - sets the tagline to "House cleaning in Melbourne" if it was blank or the WordPress default, and the site title to "Olympia Cleaning House" if it was blank or a WordPress default.
   - The checkbox "Replace the content of existing pages with the theme defaults" overwrites any page edits. Leave it unticked unless you want a reset.
5. Fill in **Olympia > Settings** (section 5) and add SMTP (section 9).
6. Make a test booking from the Book Online page and confirm both emails arrive.

An alternative to Olympia Setup is importing `content/olympia-import.xml` through Tools > Import > WordPress. Regenerate it with `node scripts/make-wxr.js` after editing page files.

## 4. How a booking works

1. A customer opens the Book Online page. It contains the shortcode `[olympia_booking_form]`. The form is built in the browser by `assets/booking.js`.
2. The form fetches a fresh nonce from `/wp-json/olympia/v1/nonce` (so page caching cannot serve a stale one), then:
   - checks the suburb or postcode against Greater Melbourne (`/check-area`),
   - loads unavailable dates and time slots (`/availability`),
   - shows a live price.
3. The customer picks a service (the service cards on Home and Services link to `/book/?service=<key>` to preselect it), hours, extras, frequency (One-off, Weekly, Fortnightly, Monthly), date, time slot and contact details (name, phone, email, address, notes, pets, access, parking).
4. On submit, `POST /create-booking` runs these checks in order. Any failure returns an error message to the customer:
   - nonce valid (else "Your session expired"),
   - honeypot field empty (bots get a fake success and nothing is saved),
   - rate limit (default 10 requests per 10 minutes per IP),
   - suburb or postcode is in the service area,
   - service exists, hours are within the minimum and maximum and in half hour steps,
   - the price sent by the browser matches the price the server recalculates,
   - frequency is valid, date is bookable, slot is one of the configured slots, slot is not full,
   - name, phone (at least 8 digits), valid email and address are present.
5. The booking is saved. If two customers raced for the same slot, bookings are re-checked after saving and the later one is deleted with a "that time was just taken" message.
6. Payment starts (section 7). With Stripe off, the booking is "pay after the clean".
7. Two emails go out immediately: "Booking received" to the customer and "New booking" to the owner (section 8).
8. The booking starts with status **Pending**. Staff confirm it in the admin.

### Pricing rules

`total = hours x hourly rate + priced extras`, in half hour steps.

- Service price blank: uses the default hourly rate (**Hourly rate**, default 57).
- Service price a number: that number is the hourly rate for that service.
- Service price `TBC` (or any non-number): the default rate is used as an estimate, the customer sees "Price TBC", and the booking lists the service as still to be confirmed.
- Extra price a number: a fixed amount added to the total.
- Extra price `TBC` or blank: adds nothing, shown as TBC, and listed on the booking. Edit the booking **Total** later once priced.
- The server never trusts the browser price. A mismatch is rejected.

### Availability rules

A date is bookable when it is at least **Earliest booking** days from today, no more than **Furthest booking** days ahead, falls on a ticked opening day, and is not in Blocked Dates. A time slot is offered while the number of bookings holding it is below **Bookings per slot**. Pending, confirmed and completed bookings hold a slot. Cancelled bookings do not. An unpaid Stripe booking stops holding its slot after 30 minutes plus 2 minutes (`OLYMPIA_STRIPE_HOLD` = 1800 seconds).

## 5. Plugin settings: Olympia > Settings

All values are stored in one option, `olympia_settings`. Blocked dates are in option `olympia_blocked_dates`. Admin screens need the Administrator role (`manage_options`).

### Pricing and hours

| Field | Key | Default |
|---|---|---|
| Hourly rate | `rate` | 57 |
| Minimum hours | `min_hours` | 2 (half hour steps, at least 0.5) |
| Maximum hours | `max_hours` | 8 (online limit, never below the minimum) |
| Currency | `currency` | AUD (3 letters) |

### Services

A table of Name and Price. Defaults: Regular Home Clean (blank, uses the hourly rate), One-off Clean (TBC), Deep Clean (TBC), End of Lease Clean (TBC). Two empty rows are shown for adding services. A row with an empty name is removed on save. The internal key comes from the name when new and is kept afterwards, and it is used in the `?service=` link. The theme's service card text (descriptions and bullet points) is built in for the keys `standard`, `one-off`, `deep-clean` and `end-of-lease`. A service with another key gets a short generic description. If you remove all services, the defaults come back.

### Extras

Same table. Defaults: Laundry, Inside oven, Interior windows, Inside fridge, all TBC.

### Availability

| Field | Key | Default |
|---|---|---|
| Opening days | `open_days` | Mon to Sat (Sunday closed) |
| Time slots | `slots` | 08:00, 10:00, 12:00, 14:00 (one per line, 24 hour) |
| Bookings per slot | `slot_capacity` | 1 |
| Earliest booking | `lead_days` | 1 day from today |
| Furthest booking | `max_days_ahead` | 60 (maximum 365) |

Time uses the WordPress timezone. Set **Settings > General > Timezone** to Melbourne.

### Payments (Stripe)

| Field | Key | Default |
|---|---|---|
| Take payment online | `stripe_enabled` | Off |
| Publishable key | `stripe_publishable` | empty |
| Secret key | `stripe_secret` | empty |
| Webhook signing secret | `stripe_webhook_secret` | empty |

### Emails

| Field | Key | Default |
|---|---|---|
| Owner notification email | `owner_email` | WordPress admin email when blank |
| From name | `from_name` | Olympia Cleaning |
| From email | `from_email` | blank (WordPress default sender) |
| Customer subject | `customer_subject` | `Your Olympia Cleaning booking {reference}` |
| Customer intro text | `customer_intro` | "Thanks for booking with Olympia Cleaning. We have received your request and will confirm it shortly." |
| Owner subject | `owner_subject` | `New booking {reference} from {name}` |
| Cancellation subject | `cancel_subject` | `Your Olympia Cleaning booking {reference} was cancelled` |
| Cancellation intro text | `cancel_intro` | "Your booking has been cancelled. If this was unexpected, please get in touch." |
| Email customer on cancel | `send_cancel_email` | On |

Placeholders `{reference}` and `{name}` work in subjects.

### Business details

Phone (`business_phone`, default 0400 000 000), Email (`business_email`, default hello@example.com.au), ABN (`business_abn`, default "ABN 00 000 000 000"), WhatsApp number (`whatsapp`, default 0400000000; a leading 0 becomes +61 in the wa.me link), Facebook URL and Instagram URL (both blank). These feed the header, footer, contact page, email footers, the out-of-area message, and SEO structured data. Placeholder phone and email are left out of structured data until replaced.

## 6. Bookings in the admin

Menu **Olympia** (calendar icon) has three screens.

- **Bookings**: list with columns Reference, Customer, Service, Date and time, Hours, Total, Payment, Status. Status views (All, Pending, Confirmed, Cancelled, Completed), a From/To date filter, search, and sortable Reference and Date and time. Row actions: Edit and Cancel.
- **Booking edit** (click the reference): shows customer details and extras. You can change Status, Date, Time slot, Hours, Total, Payment status (Pay after clean, Unpaid, Paid) and Internal notes. Changing hours does not recalculate the total, so edit the Total yourself. If you move a booking onto a closed day, a blocked date or a full slot, it saves and shows a warning.
- **Blocked Dates**: add a single day or a range (leave "To" empty for one day) with a note, and remove entries.
- **Settings**: section 5.

References look like `OLY-00042`. Bookings are stored as a private post type `olympia_booking` (not public, no front end, not in the standard Posts list), with data in `_olympia_*` post meta.

Daily routine: open Bookings > Pending, call or check the details, set Status to **Confirmed** and save. Confirming always emails the customer. Tick **Email the customer if I reschedule or cancel this booking** when you move a booking to a new date or time.

## 7. Payments

**Default: pay after the clean.** Stripe is off. Bookings are saved with payment `pay_after`.

To take online payment:

1. Create a Stripe account and get the secret key.
2. In Stripe, add a webhook endpoint `https://YOUR-SITE/wp-json/olympia/v1/stripe-webhook`. Subscribe to **`checkout.session.completed`** and also **`checkout.session.expired`**. The Settings screen lists both events.
3. In Olympia > Settings > Payments, paste the Secret key, Publishable key and the webhook signing secret, and tick **Take payment online**. Stripe is used only when the box is ticked and the secret key is not empty.
4. Page text follows the setting. The Home page hero, How it works step, FAQ answer "When do I pay?" and the review step of the booking form switch to online payment wording when Stripe is active. The Book Online page copy and its default SEO description no longer promise pay after the clean. If you edited those texts yourself, check them.

Flow with Stripe on:

- The booking is saved with status Pending and payment `unpaid`, and a Stripe Checkout Session is created through the Stripe REST API (no SDK). The customer is redirected to Stripe and returns to the booking page with `?olympia_paid=<reference>` on success or `?olympia_cancelled=<reference>` if they cancel.
- Webhook `checkout.session.completed` (signature verified, 5 minute tolerance): payment set to Paid, status set to Confirmed, and the "Booking confirmed" email is sent. If the booking was already cancelled, it stays cancelled and the owner gets a "Payment received on cancelled booking" email to check and refund.
- Webhook `checkout.session.expired`: an unpaid Pending Stripe booking becomes Cancelled, which frees the slot. The customer is emailed "Booking not completed" (nothing was charged, the time was released).
- If Stripe cannot be reached when creating the session, the booking is kept as pay after the clean and the form shows the error note.
- The amount is the booking total in the configured currency. Items still marked TBC are not charged.

Use Stripe test keys and the test webhook secret first.

## 8. Emails

Sent with `wp_mail`, HTML, with a blue header showing the From name.

| Email | To | When |
|---|---|---|
| Booking received | Customer | Automatically on every new booking. Uses Customer subject and intro. |
| New booking | Owner notification email | Automatically on every new booking. Includes customer contact details, pets, access, parking, notes and an "Open in admin" link. Reply-To is the customer. |
| Booking confirmed | Customer | Sent whenever a booking changes to Confirmed in admin (no tick needed), and when Stripe payment completes. Rescheduling a booking sends "Booking updated" only if the notify box is ticked. |
| Booking updated | Customer | Staff changed the date or time and ticked the same box. |
| Booking cancelled | Customer | On cancel in admin. The Cancel row action and changing Status to Cancelled in the edit form both use the `send_cancel_email` setting (on by default), or the notify box on the edit form. The Cancel button on the edit screen has its own tick box, pre-ticked from that setting. |

Also sent: "Booking not completed" to the customer when a Stripe Checkout session expires unpaid.

Deliverability: shared hosting mail often lands in spam. Install an SMTP plugin (WP Mail SMTP or FluentSMTP) with a mailbox on your domain, and set From email to that address. See `docs/SETUP.md`.

## 9. Theme configuration

### Appearance > Customize

- **Olympia branding**
  - **Header logo**: Option A (house and laurel, default) or Option B (sparkle monogram). Files live in `branding/` and are copied to `wp-content/themes/olympia-cleaning/assets/img/`.
  - **Image slots**: Hero (1200x900), About (1200x900), Services (1200x800), How it works (1200x800). Each shows an SVG placeholder until you choose an image. See `docs/STOCK-PHOTOS.md`.
- **Olympia service area**
  - **Map address or area**: the Google Maps embed on the home page. Default "Melbourne VIC, Australia".
  - **Service area text**: shown on the home page, footer and contact details. Default "Melbourne CBD, inner suburbs, and the eastern, western, northern and south-eastern suburbs".

### Menus and pages

Menus are in Appearance > Menus (locations Primary menu and Footer menu). Page text is edited in Pages. The Services and Home service cards come from the plugin Services table through `[olympia_services_list]`.

### Shortcodes

| Shortcode | Output |
|---|---|
| `[olympia_booking_form]` | Booking form (plugin) |
| `[olympia_contact_form]` | Contact form |
| `[olympia_contact_details]` | Phone, email, ABN, service area, WhatsApp button |
| `[olympia_services_list]` | Service cards with prices and Book buttons |
| `[olympia_image slot="about" alt="..."]` | Placeholder or Customizer image for a slot |

### Contact form

Sends an email through `wp_mail` to the owner notification email. If that is blank it falls back to the business email, then the WordPress admin email. Protected by nonce, honeypot and a 3 second minimum fill time.

### SEO

Built in, no plugin needed: page titles, meta descriptions, Open Graph tags, and JSON-LD (LocalBusiness on every page, plus a Service entry per service on the Services page). The sitemap is the WordPress core `/wp-sitemap.xml`. Per-page override: custom fields `olympia_seo_title` and `olympia_seo_description`. Developers can use filters `olympia_seo_titles`, `olympia_seo_descriptions`, `olympia_seo_description` and `olympia_jsonld`. Default descriptions mention the hourly rate.

### Brand colours

Defined as CSS variables at the top of `wp-content/themes/olympia-cleaning/style.css`: blue `#1E88E5`, dark blue `#1565C0`, soft blue `#E8F3FD`, green `#2E9E6B`, dark green `#237F54`, ink `#17324d`. Change them there once the client gives brand colours. Email styling uses the same blue, hard coded in `includes/emails.php`.

## 10. Service area

The area check uses `wp-content/plugins/olympia-booking/data/melbourne-postcodes.php`: postcode ranges (approximating ABS Greater Melbourne) and a suburb name to postcode map. Customers can type a postcode or a suburb. Edit the file to widen or narrow the area, and update the Customizer service area text to match. The out-of-area message tells the customer to phone the business number.

## 11. REST API (`/wp-json/olympia/v1/`)

| Route | Method | Purpose |
|---|---|---|
| `/nonce` | GET | Fresh nonce for the form |
| `/check-area?q=` | GET | Suburb or postcode check |
| `/availability` | GET | Without `date`: unavailable dates over the booking window. With `date=YYYY-MM-DD`: slots and whether each is free |
| `/create-booking` | POST | Create a booking |
| `/stripe-webhook` | POST | Stripe events, signature verified |

All responses are `no-store`. Creating a booking needs the nonce, so it is not an open write API.

### Client IP and rate limiting

The rate limit counts requests per IP using `REMOTE_ADDR` only. The earlier issue where the first `X-Forwarded-For` value was trusted is fixed: no forwarded header is read unless you opt in with a filter. Behind a proxy or CDN where `REMOTE_ADDR` is the proxy, add this in a small plugin or `functions.php`, and only if the proxy is trusted and overwrites that header:

```php
add_filter( 'olympia_trusted_ip_header', function () { return 'HTTP_X_FORWARDED_FOR'; } );
```

Change the limit with the `olympia_rate_limit` filter (default `array( 10, 600 )`). Other filters: `olympia_settings`, `olympia_booking_page_url`.

## 12. Client decisions still open

Each has a default so the site works today. Full table in `docs/OPEN-QUESTIONS.md`.

| Decision | Default now | Where to set it |
|---|---|---|
| Online payment or pay after the clean | Pay after | Olympia > Settings > Payments, plus section 7 step 4 |
| Minimum hours | 2 | Olympia > Settings > Pricing and hours |
| Prices for one-off, deep and end of lease | TBC (estimated at the hourly rate) | Olympia > Settings > Services |
| Prices for extras and laundry | TBC | Olympia > Settings > Extras |
| Phone, email, ABN, WhatsApp, Facebook, Instagram | Placeholders, socials blank | Olympia > Settings > Business details |
| Where booking emails go | WordPress admin email | Olympia > Settings > Emails > Owner notification email |
| Domain and hosting | Not chosen (Hostinger recommended) | `docs/HOSTINGER-DEPLOYMENT.md`, then Settings > General |
| Brand colours | Blue and green listed in section 9 | `style.css` variables |
| Logo | Option A | Appearance > Customize > Olympia branding > Header logo |
| Photos | SVG placeholders | Appearance > Customize > Olympia branding |

## 13. Go-live checklist

1. Host and domain ready, HTTPS on, WordPress timezone set to Melbourne.
2. Theme and plugin installed and activated, Olympia Setup run.
3. Business details, rate, services, extras, slots and opening days filled in.
4. Owner notification email set. SMTP configured. A test booking sends both emails and they reach the inbox.
5. Logo chosen and real photos uploaded. Real phone, email and ABN replace the placeholders. Privacy Policy and Terms pages reviewed for the real business.
6. Stripe decision made. If on: live keys, webhook with both events, a real test payment, page copy updated.
7. Public holidays added under Blocked Dates.
8. Menus checked on mobile. Search engines allowed (Settings > Reading).
9. Back up the site. Bookings are database content, so use a plugin or host backup that includes the database.

## 14. Troubleshooting

| Symptom | Likely cause |
|---|---|
| Form says "Your session expired" | Page open for a long time, or a cache serving old JavaScript. Reload. |
| "Too many requests" | Rate limit hit (10 per 10 minutes per IP). Behind a proxy, check the trusted header filter. |
| No emails | Host blocks PHP mail. Install SMTP. Check spam. Check Owner notification email. |
| Date or time not offered | Closed day, Blocked Dates, outside earliest and furthest window, or slot full. |
| Customer in range is refused | Suburb or postcode missing from `data/melbourne-postcodes.php`. |
| Booking page 404 or shortcode shows as text | Run Tools > Olympia Setup, or save Settings > Permalinks. Check the page contains `[olympia_booking_form]`. |
| Stripe booking stays Pending and unpaid | Webhook not reaching the site, wrong signing secret, or the endpoint is blocked by a security plugin. |
| Pages look unchanged after edits | Clear the cache plugin or host cache. |

## 15. Known limitations

These were found in review and are not blockers.

- **Slot capacity race.** The post-save re-check removes most double bookings, but two requests landing at the same moment can still both pass with capacity above 1. Low risk for a small business with the default capacity of 1.
- **Test coverage is thin.** `tests/test-pricing.php` covers price, area and date logic, and `scripts/smoke-test.sh` covers the REST API and page loads. `scripts/smoke-test.sh` also covers Stripe Checkout creation (faked API) and signed completed and expired webhooks, and `scripts/e2e/run.sh` drives the booking form, contact form and admin screens in Chromium (Playwright). Slot locking under real concurrency is not automated.
- **Prices in emails show `$`.** The currency code is appended, but the symbol is fixed.
- **Staff access.** Admin screens need an Administrator account. There is no separate staff role.

## 16. File map

```
wp-content/themes/olympia-cleaning/
  functions.php          bootstrap, menus, assets
  front-page.php         home page template
  header.php, footer.php, page.php, index.php
  style.css              styles and colour variables
  assets/theme.js        menu and small UI scripts
  assets/img/            SVG placeholders and logos
  content/pages/*.html   default page text used by setup
  inc/helpers.php        business details, URLs, images, price text
  inc/customizer.php     Customizer options
  inc/setup.php          Tools > Olympia Setup
  inc/contact.php        contact form and shortcodes
  inc/seo.php            titles, meta, JSON-LD
wp-content/plugins/olympia-booking/
  olympia-booking.php    plugin bootstrap
  includes/logic.php     defaults, pricing, area and date rules (no WordPress calls)
  includes/settings.php  settings storage and screen
  includes/bookings.php  booking post type, slot counting
  includes/rest.php      REST routes, rate limit, create booking
  includes/payment.php   Stripe Checkout and webhook
  includes/emails.php    email templates
  includes/admin.php     bookings, blocked dates screens
  includes/class-bookings-table.php  list table
  includes/shortcode.php [olympia_booking_form]
  assets/booking.js, booking.css
  data/melbourne-postcodes.php
  tests/test-pricing.php
branding/                logo options
content/olympia-import.xml
scripts/                 dev, build-zips, lint-php, smoke-test, make-wxr, zip
docs/                    documentation
```
