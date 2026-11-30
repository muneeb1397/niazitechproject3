# Olympia Cleaning WordPress Site

Custom WordPress theme (`wp-content/themes/olympia-cleaning`) and booking plugin (`wp-content/plugins/olympia-booking`), deployable to Hostinger. No build step, no Composer.

## Layout

- `wp-content/themes/olympia-cleaning/` theme
- `wp-content/plugins/olympia-booking/` booking plugin
- `content/` page content to import
- `branding/` SVG logo options
- `docs/` documentation (see below)
- `scripts/` dev, lint, smoke-test and zip build helpers
- `dist/` build output from `scripts/build-zips.sh` (git ignored)

## Docs

- `docs/SYSTEM-GUIDE.md` start here: how the whole system works and how to configure it
- `docs/SETUP.md` generic setup, SMTP, Maps, WhatsApp, Stripe, SEO and performance
- `docs/HOSTINGER-DEPLOYMENT.md` full Hostinger deployment guide
- `docs/CLIENT-HANDOVER.md` non-technical guide for the owner
- `docs/OPEN-QUESTIONS.md` unanswered client questions, defaults and where to change them
- `docs/BOOKING-PLUGIN.md` booking plugin guide, `docs/PLUGIN-DECISION.md` why it is custom
- `docs/STOCK-PHOTOS.md` photo sources and sizes

## Packaging

```bash
scripts/build-zips.sh   # dist/olympia-cleaning-theme.zip and dist/olympia-booking-plugin.zip
```

Upload the zips through WordPress admin (Appearance > Themes and Plugins > Upload). The zips contain the top-level folders `olympia-cleaning/` and `olympia-booking/`.

## Staging

No public staging link was produced. The sandbox could not host a public site, so the site was verified locally with WordPress Playground (`scripts/dev.sh`, `scripts/smoke-test.sh`). Deploy to the client's host using `docs/HOSTINGER-DEPLOYMENT.md` to get a reviewable URL.

## Local development

Requires Node 22+. Native PHP and Docker are not needed.

```bash
scripts/dev.sh [port]      # boots WordPress at http://127.0.0.1:9400 (default)
scripts/lint-php.sh        # syntax-checks all PHP under wp-content/
scripts/smoke-test.sh      # boots the site and curls key URLs for HTTP 200
```

`dev.sh` uses [WordPress Playground CLI](https://www.npmjs.com/package/@wp-playground/cli) (WASM PHP 8.3, SQLite) with the theme and plugin mounted. Verified: homepage returns HTTP 200.

Notes:

- Playground needs a writable `$HOME`; the scripts set `HOME` to `${TMPDIR:-/tmp}/olympia-home`.
- `lint-php.sh` runs `token_get_all(..., TOKEN_PARSE)` inside Playground's PHP via `playground php -- script`, because the sandbox's native PHP is broken (missing libgd). It uses `php -l` when a working native PHP exists. It catches parse errors only, not runtime errors.
- `smoke-test.sh` checks the home, book and services pages and the booking REST endpoints.
