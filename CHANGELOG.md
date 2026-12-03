# Changelog

All notable changes to `statamic-favorites` will be documented in this file.

## 1.0.0 - 2026-12-03

First public release: let visitors save Statamic entries for later, without an account.

- Favorites live in the session, a functional cookie, so no consent banner is needed.
- Every heart is a plain form post with a CSRF field that redirects back to `#favorite-<id>`. A request that asks for JSON gets `{favorited, count}` back instead.
- Hearts and the counter render per visitor inside `{{ nocache }}` regions, and the favorites page excludes itself from static caching.
- Tags: `favorites:count`, `favorites:contains`, `favorites:entries` (with `as`), `favorites:url`.
- Plain, overridable views for the page, the heart and the counter.
