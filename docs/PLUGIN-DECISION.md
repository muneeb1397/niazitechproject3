# Why a custom booking plugin

The Olympia site uses a small custom plugin, `olympia-booking`, instead of Amelia or Bookly.

## What the brief needs

- Live price shown as hours x hourly rate ($57/hr AUD, 2 hour minimum), recalculated on the server.
- Booking frequency (one-off, weekly, fortnightly, monthly).
- Greater Melbourne only, checked by suburb or postcode, with a clear out-of-area message.
- Service extras that can show "TBC" until the client sets prices.
- Payment OFF by default (pay after the clean), Stripe Checkout switchable from settings.
- Blocked dates, time slots, owner and customer emails, all editable in admin.
- Runs on Hostinger shared hosting with no Composer, SDKs or build step.

## Free tier comparison

Plugin pricing and tiers change often. The figures below were checked against the vendors' public pricing pages ([Amelia](https://wpamelia.com/pricing/), [Bookly](https://www.booking-wp-plugin.com/pricing/)) while writing these docs. Both pages were showing promotional discounts, and the feature split per tier is approximate, so check the vendor sites before relying on them.

| Need | Amelia (free Lite edition) | Bookly (free edition) | olympia-booking |
|---|---|---|---|
| Hours x hourly rate live pricing | Not available. Services have set durations and prices. Several durations per service is a paid feature. | Not available. Services have a fixed price per duration. | Built in |
| Recurring bookings (weekly, fortnightly, monthly) | Paid tiers | Paid tiers | Built in (frequency recorded per booking) |
| Postcode or suburb restriction | Not available | Not in the core features. Needs a paid tier or add-on. | Built in, with editable data file |
| Extras with TBC price | Service Extras is a paid feature. A "TBC" display is not supported. | Paid tiers. "TBC" display is not supported. | Built in |
| Online payments (Stripe) | Paid tiers | Paid tiers | Built in, OFF by default |
| Custom form fields (pets, access, parking) | Paid tiers (Service Custom Fields) | Paid tiers | Built in |
| Blocked dates and days off | Basic | Basic | Built in |
| Email notifications | Basic | Basic, SMS is pay as you go through Bookly Cloud | HTML emails, editable text |

Indicative paid cost (per site per year, as listed at time of writing, with discounts shown): Amelia Starter, Standard, Pro and Elite plans sit roughly between US$100 and US$430 depending on tier and discount, with 1 domain on the lower tiers. Bookly lists Pro about US$39 to US$99, Business about US$69 to US$129 and Ultimate about US$159 to US$199 for one site. Getting the features above would need a paid tier of either plugin.

## Why custom

1. The free tiers cannot do the core feature, hours x rate pricing with frequency and postcode restriction.
2. The paid options cost money every year and still force the brief into the plugin's data model (fixed service durations and per service prices).
3. A purpose-built form is lighter and gives full control over the mobile flow, wording and validation.
4. The plugin is about 1,500 lines of dependency-free PHP and vanilla JS, so it is easy to host and review.

## Trade-offs

- The client owns the code and must maintain it. There is no vendor support.
- No calendar sync (Google Calendar), SMS or staff management. Slot capacity is a simple number per slot.
- Payments use Stripe Checkout only.

## Swapping to a licensed plugin later

The client can move to Amelia or Bookly if they outgrow this plugin. Bookings are stored as a private custom post type (`olympia_booking`) with plain post meta, so they can be exported with a short script or a WP All Export style tool. The booking page only contains the `[olympia_booking_form]` shortcode, so switching means replacing that shortcode with the new plugin's shortcode and deactivating `olympia-booking`.
