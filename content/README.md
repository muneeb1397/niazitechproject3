# Content

Page text lives in `wp-content/themes/olympia-cleaning/content/pages/*.html` so it ships inside the theme zip. The setup routine reads those files.

- `olympia-import.xml` is a WordPress export (WXR) of the same pages. Import it with Tools > Import > WordPress if you prefer that route.
- Regenerate it with `node scripts/make-wxr.js` after editing page files.

Preferred route: activate the theme, then run Tools > Olympia Setup. It also creates the menus and sets the front page.
