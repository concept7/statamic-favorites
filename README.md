![Statamic Favorites: let visitors save entries for later](https://raw.githubusercontent.com/concept7/statamic-favorites/1.x/art/banner.png)

# Statamic Favorites

[![Latest Version on Packagist](https://img.shields.io/packagist/v/concept7/statamic-favorites.svg?style=flat-square)](https://packagist.org/packages/concept7/statamic-favorites)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/concept7/statamic-favorites/run-tests.yml?branch=1.x&label=tests&style=flat-square)](https://github.com/concept7/statamic-favorites/actions?query=workflow%3Arun-tests+branch%3A1.x)
[![Total Downloads](https://img.shields.io/packagist/dt/concept7/statamic-favorites.svg?style=flat-square)](https://packagist.org/packages/concept7/statamic-favorites)

Let visitors save entries for later. No accounts, no consent banner: favorites
live in the session, which is a functional cookie.

No JavaScript: every heart is a plain `<form>` that posts, records the favorite
and redirects back to the heart it came from. The hearts and the counter render
server-side, inside `{{ nocache }}` regions, so they stay per visitor on
statically cached pages.

## Requirements

- PHP 8.4+
- Statamic 6+

## Installation

```bash
composer require concept7/statamic-favorites
```

## How it works

![A visitor taps a heart, the addon saves the entry in their session, and the counter, every heart and the favorites page show it](https://raw.githubusercontent.com/concept7/statamic-favorites/1.x/art/how-it-works.png)

A heart posts its form to the favorites endpoint, which saves the entry in the
visitor's session and sends them back to the same heart. The counter and every
heart read that session inside a nocache region of their own, and the favorites
page stays out of the static cache, so each visitor sees only their own.

## Configuration

Publish the config if you want to change anything:

```bash
php artisan vendor:publish --tag=favorites-config
```

```php
// config/favorites.php
'collections' => ['*'],               // or ['products', 'trips']: which collections may be favorited
'session_key' => 'favorites',
'route' => ['enabled' => true, 'uri' => 'favorieten', 'name' => 'favorites.index'],
```

Every published entry can be a favorite by default. Listing collections only
narrows what the endpoint accepts.

`route` registers the favorites page and the endpoint the hearts post to, both
on the same uri. Set `enabled` to `false` to switch both off, for example behind
a feature flag; `{{ favorites:url }}` then returns `null`, and the shipped heart
and counter render nothing.

Favorites last as long as `config('session.lifetime')`, so set that to
something that means "later" (Laravel's default is two hours), and use a
session driver that survives a deploy (`file`, `database` or `redis`, not
`array`).

## Usage

A heart wherever an entry is shown, and the counter wherever you want it:

```antlers
{{ partial:favorites::button :id="id" classes="..." }}
{{ partial:favorites::indicator classes="..." }}
```

### Tags

| Tag | |
| --- | --- |
| `{{ favorites:count }}` | How many of the visitor's saved entries still exist |
| `{{ favorites:contains :id="id" }}` | Whether this entry is saved |
| `{{ favorites:entries }}` | The saved entries, in the order they were hearted |
| `{{ favorites:entries as="cards" }}` | The same, as one `cards` variable, so you can check for an empty list or hand it to a partial |
| `{{ favorites:url }}` | The favorites page, and the endpoint hearts post to; `null` when the route is off |

`{{ favorites:contains }}` and `{{ favorites:count }}` are per visitor; see
[static caching](#static-caching) below.

`Concept7\StatamicFavorites\Support\FavoritableEntries` is public API: resolve
it from the container to list a visitor's favorites in PHP, or swap it in a
test.

To keep favorites somewhere other than the session, on user accounts for
example, bind your own `Concept7\StatamicFavorites\Contracts\FavoritesStore` in
a service provider. The addon only binds its session store when nothing else is
bound.

### Templates

Everything ships deliberately plain. Override any of them by creating the same
filename under `resources/views/vendor/favorites/`:

| | |
| --- | --- |
| `index.antlers.html` | The favorites page |
| `button.antlers.html` | The heart |
| `indicator.antlers.html` | The counter |

An override of the heart keeps the form contract: it posts to
`{{ favorites:url }}` with a CSRF field, the entry id as `entry`, and the state
it wants as `favorited`: `0` when the entry is already saved, `1` when it is
not. Give the form `id="favorite-<id>"`; that is the fragment the redirect
lands on.

Don't assign generic names such as `label`, `title` or `url` in an override.
An Antlers assignment outlives the partial that makes it, so a later,
unrelated template that reads the same name gets the heart's value. Use the
value inline, or give it a name only that partial uses.

### Without a page load

The addon ships no JavaScript, but the endpoint answers a request that asks for
JSON (`Accept: application/json`) with the new state instead of a redirect:

```json
{ "favorited": true, "count": 3 }
```

So a site can post the heart's form in the background and flip it from the
response. Send one request at a time: two in flight each read the session
before the other writes it, and the later write drops the earlier favorite.

### Static caching

The favorites page is never statically cached, because it renders one
visitor's entries. Its route drops Statamic's static caching middleware, so no
strategy, hostname or exclude list can cache it, and the addon leaves your
`static_caching` config alone. It does that itself rather than leaving it to
your config, so a site cannot forget it and a view override cannot drop it.

Everywhere else, anything that reads the visitor's favorites belongs inside
`{{ nocache }}`: a statically cached page is served to the next visitor, so a
heart or a counter rendered outside a nocache region shows whoever's request
was cached. The shipped button and indicator already do this: each hands its
params to a `button-region` or `indicator-region` partial, under names of their
own, and that partial wraps its markup in a nocache region whose `select` names
exactly those params.

Keep that split when you override them. A region stores every variable it reads
in the static cache and loads it back on each cached hit, so never read `view`
inside one. `view` collects the params of every partial rendered so far on the
page, query builders included, and a single query builder serializes the whole
Stache store it queries: about 17 MB per region on a site with a few thousand
entries. Don't set the params with an assignment before the region either: when
hearts render in a loop, every heart then gets the first heart's value.

Every heart on a cached page is a region Statamic renders on each request, so a
grid of cards costs one small render per heart. It adds up on long listings, but
each one is cheap next to rendering the whole page.

## Testing

```bash
composer test
```

Test a tag through its class rather than by parsing a string with
`Antlers::parse()`: Antlers snapshots the known tag names during boot, before
addon providers register theirs, so in a test process an addon tag parses as a
variable and silently renders nothing. `tests/Feature/FavoritesTest.php` loads
the tag the way Antlers would; `tests/Feature/FavoritesPageTest.php` renders the
shipped views through real requests.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Credits

- [Jan Henk Hazelaar](https://github.com/jhhazelaar)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
