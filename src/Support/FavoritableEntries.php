<?php

namespace Concept7\StatamicFavorites\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Entry;
use Statamic\Stache\Query\EntryQueryBuilder;

/**
 * Resolves ids to entries a visitor is actually allowed to favorite.
 *
 * Both the endpoint and the tag go through here, so the rules about which
 * collections count and whether drafts are eligible are stated once.
 *
 * Part of the public API: resolve it from the container to list a visitor's
 * favorites in your own code, or swap it in a test. Its two methods keep their
 * signatures within a major version.
 */
class FavoritableEntries
{
    public function find(string $id): ?EntryContract
    {
        return $this->query()
            ->where('id', $id)
            ->first();
    }

    /**
     * The given ids as entries, in the order they were given. Ids that no
     * longer resolve — deleted, unpublished, or moved to a collection that is
     * no longer favoritable — are dropped rather than rendered as a gap.
     *
     * @param  list<string>  $ids
     * @return Collection<int, EntryContract>
     */
    public function findMany(array $ids): Collection
    {
        if (blank($ids)) {
            return collect();
        }

        $entries = $this->query()
            ->whereIn('id', $ids)
            ->get()
            ->keyBy(fn (EntryContract $entry): string => (string) $entry->id()); // @phpstan-ignore method.notFound (id() lives on the concrete Entry, not the contract)

        return collect($ids)
            ->map(fn (string $id): ?EntryContract => $entries->get($id))
            ->filter()
            ->values();
    }

    private function query(): EntryQueryBuilder
    {
        /** @var EntryQueryBuilder $query */
        $query = Entry::query();

        $collections = Arr::wrap(config('favorites.collections') ?? ['*']);

        if (! in_array('*', $collections, true)) {
            $query->whereIn('collection', $collections);
        }

        return $query->whereStatus('published');
    }
}
