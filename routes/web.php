<?php

use Concept7\StatamicFavorites\Http\Controllers\UpdateFavoriteController;
use Illuminate\Support\Facades\Route;

if (config('favorites.route.enabled', true)) {
    $uri = config('favorites.route.uri', 'favorites');

    Route::statamic($uri, 'favorites::index', ['title' => __('favorites::messages.title')])
        ->name(config('favorites.route.name', 'favorites.index'));

    Route::post($uri, UpdateFavoriteController::class)
        ->name('favorites.update');
}
