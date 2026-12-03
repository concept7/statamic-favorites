<?php

namespace Concept7\StatamicFavorites;

use Concept7\StatamicFavorites\Contracts\FavoritesStore;
use Concept7\StatamicFavorites\Stores\SessionFavoritesStore;
use Concept7\StatamicFavorites\Tags\Favorites;
use Statamic\Facades\Cascade;
use Statamic\Providers\AddonServiceProvider;
use Statamic\Tags\Tags;
use Statamic\View\Cascade as ViewCascade;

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

    /**
     * The session store, unless the site binds a store of its own. This binds in
     * register(), not bootAddon(): Statamic boots addons after every provider
     * has booted, the site's included, so a binding made there replaced the
     * site's. bindIf() also keeps a store the site bound before this ran.
     */
    public function register(): void
    {
        parent::register();

        $this->app->bindIf(
            FavoritesStore::class,
            SessionFavoritesStore::class,
        );
    }

    /**
     * Gives the favorites page its title in the site's language. Route data is
     * fixed when the routes load, or when route:cache runs, before Statamic's
     * Localize middleware picks the site's language; the cascade is hydrated
     * while the page renders, after it. The title goes into the cascade rather
     * than the template, so the layout's <title> and SEO tags see it too.
     */
    public function bootAddon(): void
    {
        Cascade::hydrated(function (ViewCascade $cascade): void {
            if (request()->routeIs(config('favorites.route.name', 'favorites.index'))) {
                $cascade->set('title', __('favorites::messages.title'));
            }
        });
    }
}
