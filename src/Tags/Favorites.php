<?php

namespace Concept7\StatamicFavorites\Tags;

use Concept7\StatamicFavorites\Contracts\FavoritesStore;
use Concept7\StatamicFavorites\Support\FavoritableEntries;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Tags\Tags;

/**
 * The visitor's favorites, for the hearts, the counter and the page.
 *
 * {{ favorites:count }}
 * {{ favorites:contains :id="id" }}
 * {{ favorites:entries }} or {{ favorites:entries as="cards" }}
 * {{ favorites:url }}
 */
class Favorites extends Tags
{
    /**
     * {{ favorites:count }} — only what the favorites page can show, so an id
     * whose entry was deleted or unpublished since does not inflate the number.
     */
    public function count(): int
    {
        return $this->favoritedEntries()->count();
    }

    /**
     * {{ favorites:contains :id="id" }}
     *
     * Per visitor, so on a statically cached page it belongs inside a nocache
     * region — otherwise the answer is whoever's request was cached.
     */
    public function contains(): bool
    {
        $id = $this->params->get('id');

        return filled($id) && $this->store()->contains((string) $id);
    }

    /**
     * {{ favorites:entries }} — the favorited entries, in the order they were
     * hearted. With `as="cards"` the pair gets them as one `cards` variable
     * instead of looping over them, so it can test for an empty list or hand
     * the whole list to a partial.
     *
     * @return Collection<int, EntryContract>|array<string, Collection<int, EntryContract>>
     */
    public function entries(): Collection|array
    {
        return $this->aliasedResult($this->favoritedEntries());
    }

    /**
     * {{ favorites:url }} — the favorites page, which is also where the hearts
     * post to. Null when the route is switched off, so a template that links to
     * the page renders without the link instead of failing.
     */
    public function url(): ?string
    {
        $name = config('favorites.route.name', 'favorites.index');

        return Route::has($name) ? route($name) : null;
    }

    /**
     * @return Collection<int, EntryContract>
     */
    private function favoritedEntries(): Collection
    {
        return app(FavoritableEntries::class)->findMany($this->store()->all());
    }

    private function store(): FavoritesStore
    {
        return app(FavoritesStore::class);
    }
}
