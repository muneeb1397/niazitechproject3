# Olympia Cleaning WordPress Site

Custom WordPress theme (`wp-content/themes/olympia-cleaning`) and booking plugin (`wp-content/plugins/olympia-booking`), deployable to Hostinger. No build step, no Composer.

## Layout

- `wp-content/themes/olympia-cleaning/` theme
- `wp-content/plugins/olympia-booking/` booking plugin
- `content/` page content to import
- `branding/` SVG logo options
- `docs/` setup, deployment and client handover docs
- `scripts/` dev, lint and smoke-test helpers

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
- `smoke-test.sh` expects 404 on `/book/` and `/services/` until the pages are imported.
