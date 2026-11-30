# Setup guide

For the Hostinger specific walk through see `docs/HOSTINGER-DEPLOYMENT.md`. This guide is host neutral. The client's domain and hosting are not confirmed, so nothing here assumes a particular provider beyond standard PHP and MySQL.

## Requirements

- WordPress 6.0 or newer, PHP 7.4 or newer (8.1+ recommended), MySQL or MariaDB.
- HTTPS (needed for Stripe).
- No Composer, build step or extra plugins are required.

## 1. Install WordPress

Use the host's installer or download from wordpress.org and follow the 5 minute install. Choose a non-guessable admin username and a strong password.

## 2. Upload the theme and plugin

Build the zips (`scripts/build-zips.sh`, output in `dist/`) and upload `olympia-cleaning-theme.zip` under **Appearance > Themes > Add New > Upload Theme**, and `olympia-booking-plugin.zip` under **Plugins > Add New > Upload Plugin**. Alternatively copy `wp-content/themes/olympia-cleaning` and `wp-content/plugins/olympia-booking` into the site's `wp-content` folders.

## 3. Activate and run setup

1. Activate the **Olympia Cleaning** theme and the **Olympia Booking** plugin.
2. Open **Tools > Olympia Setup** and click **Run setup** (it also runs automatically the first time the theme is activated). It creates the pages (Home, Services, Book Online, About Us, Contact, Privacy Policy, Terms), the Primary and Footer menus, sets the front page and Post name permalinks.
3. Optional: import `content/olympia-import.xml` through **Tools > Import** instead of using the setup page.

## 4. Business settings

**Olympia > Settings** holds everything the client can change (stored in the `olympia_settings` option):

- Pricing and hours: `rate` (57), `min_hours` (2), `max_hours`, `currency` (AUD).
- Services and extras with price or `TBC`.
- Availability: opening days, time slots, bookings per slot, earliest and furthest booking.
- Business details: phone, email, ABN, WhatsApp, Facebook, Instagram. Placeholder values are used until these are filled in.

Blocked days are added under **Olympia > Blocked Dates**.

## 5. SMTP (email delivery)

The site sends booking and contact emails through `wp_mail`. Install WP Mail SMTP or FluentSMTP and connect a mailbox on the client's domain (host, port, username and password come from the email provider). Then set **Olympia > Settings > Emails > Owner notification email** and **From name**. Send a test email and place a test booking.

## 6. Google Maps

The Home page shows a Google Maps embed that needs no API key. Change what it shows under **Appearance > Customize > Olympia service area**: **Map address or area** (theme mod `olympia_map_query`, default "Melbourne VIC, Australia") and **Service area text** (`olympia_service_area`). Use the business address if the client wants customers to find a premises. For a cleaning business that visits customers, a suburb or area is usually better.

## 7. WhatsApp number

Enter the number in **Olympia > Settings > Business details > WhatsApp number** (digits only, for example `0400000000`, the Australian leading 0 is converted to `61`). The WhatsApp button and links across the site use it.

## 8. Stripe

Payment is OFF by default (pay after the clean). To enable:

1. Create the webhook in Stripe for `https://YOUR-DOMAIN/wp-json/olympia/v1/stripe-webhook`, event `checkout.session.completed` and `checkout.session.expired`.
2. In **Olympia > Settings > Payments (Stripe)** paste the **Publishable key**, **Secret key** and **Webhook signing secret**, tick **Take payment online**, save.
3. Test with Stripe test keys and card `4242 4242 4242 4242` before using live keys.

## 9. Hosting and domain notes

- The client has not yet said where the site will be hosted or what domain will be used. Hostinger is the assumed target. Everything runs on standard PHP and MySQL hosting.
- The temporary domain from the host works for review. When the real domain is connected, update **Settings > General** (WordPress Address and Site Address), re-issue SSL, and update the Stripe webhook URL.
- `.com.au` domains require an Australian presence and are normally bought from an Australian registrar, then pointed at the host with name servers or an A record.

## 10. SEO checklist

The theme prints titles, meta descriptions, Open Graph tags and LocalBusiness JSON-LD (`inc/seo.php`). Before launch:

- [ ] **Settings > Reading**: "Discourage search engines" is NOT ticked.
- [ ] **Settings > General**: site title and tagline are correct. **Settings > Permalinks** is Post name.
- [ ] Replace placeholder phone, email and ABN in **Olympia > Settings**.
- [ ] Replace placeholder images (**Appearance > Customize > Olympia branding**) and give them descriptive alt text. See `docs/STOCK-PHOTOS.md`.
- [ ] Per page title and description can be overridden with custom fields `olympia_seo_title` and `olympia_seo_description`.
- [ ] Sitemap is at `/wp-sitemap.xml` (core). Submit it in Google Search Console.
- [ ] Create a Google Business Profile with the same name, phone and service area.
- [ ] Check every page loads over HTTPS and the Privacy Policy and Terms pages are linked in the footer.

## 11. Performance tips

- Use one caching plugin. LiteSpeed Cache is recommended on LiteSpeed hosts such as Hostinger. On other hosts use WP Super Cache or W3 Total Cache. Exclude `/book/` and `/wp-json/olympia/` from page caching.
- Upload photos at the sizes listed in `docs/STOCK-PHOTOS.md` and compress them (WebP or well compressed JPEG).
- Keep plugins to a minimum. The theme and booking plugin load no external libraries or fonts.
- Use PHP 8.1 or newer and keep WordPress, the theme and plugins updated.
