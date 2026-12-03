<?php

namespace Concept7\StatamicFavorites;

use Concept7\StatamicFavorites\Contracts\FavoritesStore;
use Concept7\StatamicFavorites\Stores\SessionFavoritesStore;
use Concept7\StatamicFavorites\Tags\Favorites;
use Statamic\Providers\AddonServiceProvider;
use Statamic\Tags\Tags;

class ServiceProvider extends AddonServiceProvider
{
    /** @var list<class-string<Tags>> */
    protected $tags = [
        Favorites::class,
    ];

    /**
     * Keeps views at {{ partial:favorites::button }} and lets a project
     * override any of them from resources/views/vendor/favorites.
     */
    protected $viewNamespace = 'favorites';

    public function bootAddon(): void
    {
        $this->app->bind(FavoritesStore::class, SessionFavoritesStore::class);

        $this->excludeFavoritesPageFromStaticCaching();
    }

    /**
     * Route::statamic() hands the request to Statamic's FrontendController,
     * whose constructor applies the statamic.web group — static caching
     * middleware included. The favorites page renders one visitor's entries,
     * so a cached copy would be served to everyone else. Excluding it here
     * rather than in the host's config means a project cannot forget, and a
     * published view override cannot drop the protection.
     */
    private function excludeFavoritesPageFromStaticCaching(): void
    {
        if (! config('favorites.route.enabled', true)) {
            return;
        }

        $uri = '/'.ltrim((string) config('favorites.route.uri', 'favorites'), '/');
        $excluded = config('statamic.static_caching.exclude.urls') ?? [];

        config(['statamic.static_caching.exclude.urls' => array_values(
            array_unique([...$excluded, $uri])
        )]);
    }
}
