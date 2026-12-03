<?php

use Concept7\StatamicFavorites\Http\Controllers\UpdateFavoriteController;
use Illuminate\Support\Facades\Route;
use Statamic\Http\Middleware\Localize;
use Statamic\StaticCaching\Middleware\Cache;

/**
 * The favorites page renders one visitor's entries, so it drops Statamic's
 * static caching middleware, which Route::statamic() would otherwise apply.
 * Without that middleware nothing can cache the page, whatever the strategy,
 * the host it is requested on or the site's exclude config, and its nocache
 * regions render inline.
 *
 * The endpoint gets Statamic's Localize middleware, so its validation messages
 * come back in the site's language rather than app.locale.
 */
if (config('favorites.route.enabled', true)) {
    $uri = config('favorites.route.uri', 'favorites');

    Route::statamic(
        $uri,
        'favorites::index',
    )
        ->withoutMiddleware(Cache::class)
        ->name(config('favorites.route.name', 'favorites.index'));

    Route::post(
        $uri,
        UpdateFavoriteController::class,
    )
        ->middleware(Localize::class)
        ->name('favorites.update');
}
