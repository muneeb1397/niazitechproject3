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

Plugin pricing and tiers change often. The figures below are approximate and were written from the vendors' public information at the time of planning. Check the vendor sites before relying on them.

| Need | Amelia Lite (free) | Bookly (free) | olympia-booking |
|---|---|---|---|
| Hours x hourly rate live pricing | Not available. Services have a fixed duration and price. Duration-based pricing needs a paid tier. | Not available. Services have fixed price per duration. Custom pricing per duration and extras are paid add-ons. | Built in |
| Recurring bookings (weekly, fortnightly, monthly) | Paid (Pro and above) | Paid add-on (Recurring Appointments) | Built in (frequency recorded per booking) |
| Postcode or suburb restriction | Not available | Paid add-on (Service Area / Locations style add-ons) | Built in, with editable data file |
| Extras with TBC price | Extras exist in paid tiers; "TBC" display is not supported | Service Extras is a paid add-on | Built in |
| Online payments (Stripe) | Paid (Pro and above) | Paid add-on (Stripe) | Built in, OFF by default |
| Custom form fields (pets, access, parking) | Paid | Paid add-on (Custom Fields) | Built in |
| Blocked dates and days off | Basic | Basic | Built in |
| Email notifications | Basic | Basic, SMS paid | HTML emails, editable text |

Indicative paid cost: roughly US$59 to US$299 or more per site per year (Amelia Pro, Basic, Standard and Developer tiers) or about US$89 plus US$30 to US$100 per add-on (Bookly Pro and add-ons). Getting the features above would need the paid tier of either plugin.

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
