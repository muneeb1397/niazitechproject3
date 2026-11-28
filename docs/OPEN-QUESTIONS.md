# Open client questions

Each question below is still unanswered. The site ships with the default shown, and the last column says where to change it.

| Question | Default used | Where to change it |
|---|---|---|
| Hourly rate and minimum hours | $57 per hour AUD, 2 hour minimum | **Olympia > Settings > Pricing and hours** (`rate`, `min_hours` in option `olympia_settings`) |
| Maximum online hours | 8 | **Olympia > Settings > Pricing and hours** (`max_hours`) |
| Prices for other services (one-off, deep, end of lease) | `TBC`, estimated at the hourly rate | **Olympia > Settings > Services** |
| Prices for extras (laundry, oven, windows, fridge) | `TBC` | **Olympia > Settings > Extras** |
| Take payment online? | No, pay after the clean | **Olympia > Settings > Payments (Stripe) > Take payment online** (`stripe_enabled`) |
| Service area | Greater Melbourne by postcode or suburb | `wp-content/plugins/olympia-booking/data/melbourne-postcodes.php` and **Appearance > Customize > Olympia service area** for display text |
| Working days and time slots | Mon to Sat, 08:00, 10:00, 12:00, 14:00 | **Olympia > Settings > Availability** (`open_days`, `slots`) |
| How many jobs at once | 1 per slot | **Olympia > Settings > Availability** (`slot_capacity`) |
| Earliest and furthest booking | 1 day ahead, 60 days ahead | **Olympia > Settings > Availability** (`lead_days`, `max_days_ahead`) |
| Public holidays or leave | None blocked | **Olympia > Blocked Dates** |
| Phone, email, ABN | Placeholders: 0400 000 000, hello@example.com.au, ABN 00 000 000 000 | **Olympia > Settings > Business details** |
| WhatsApp number | 0400000000 (placeholder) | **Olympia > Settings > Business details > WhatsApp number** |
| Facebook and Instagram | Not shown until set | **Olympia > Settings > Business details** |
| Where booking emails go | The WordPress admin email | **Olympia > Settings > Emails > Owner notification email** (`owner_email`) |
| Email wording | Friendly default text | **Olympia > Settings > Emails** (subjects and intro text) |
| Logo | Option A (house and laurel) | **Appearance > Customize > Olympia branding > Header logo** |
| Photos | SVG placeholders | **Appearance > Customize > Olympia branding** (see `docs/STOCK-PHOTOS.md`) |
| Map shown on the home page | Melbourne VIC, Australia | **Appearance > Customize > Olympia service area > Map address or area** |
| Domain name | Not decided | Connect it in the host panel, then update **Settings > General** (see `docs/HOSTINGER-DEPLOYMENT.md`) |
| Hosting | Hostinger assumed | `docs/SETUP.md` is host neutral |
| Booking plugin | Custom `olympia-booking` | `docs/PLUGIN-DECISION.md` |
