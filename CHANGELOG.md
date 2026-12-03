# Changelog

All notable changes to `statamic-favorites` will be documented in this file.

## 1.0.1 - 2026-12-03

Fixes from a code review of 1.0.0.

- The favorites page is never statically cached now, on any host. It used to be excluded by its uri only, which matched on the `APP_URL` host alone, so on any other host one visitor's list could be served to the next. Its route now drops Statamic's static caching middleware.
- The addon no longer writes to `statamic.static_caching.exclude`. On a site with the older, flat exclude list that hid the site's own exclusions.
- A `FavoritesStore` the site binds itself is kept. The session store used to be bound at addon boot, after every provider, and replaced it.
- The favorites page title follows the site's language instead of `app.locale`.
- The default favorites page no longer leaves an `entries` variable behind for the layout.
- While the route is switched off, the shipped heart and counter render nothing instead of a form and a link without a target.
- The endpoint's validation messages come back in the site's language.
- `collections` may be given as a single string.

## 1.0.0 - 2026-12-03

First public release: let visitors save Statamic entries for later, without an account.

- Favorites live in the session, a functional cookie, so no consent banner is needed.
- Every heart is a plain form post with a CSRF field that redirects back to `#favorite-<id>`. A request that asks for JSON gets `{favorited, count}` back instead.
- Hearts and the counter render per visitor inside `{{ nocache }}` regions, and the favorites page excludes itself from static caching.
- Tags: `favorites:count`, `favorites:contains`, `favorites:entries` (with `as`), `favorites:url`.
- Plain, overridable views for the page, the heart and the counter.
