<?php

namespace Concept7\StatamicFavorites\Contracts;

/**
 * Where a visitor's favorited entry ids live.
 *
 * Bound to SessionFavoritesStore by default. Bind your own implementation to
 * hang favorites off a user account instead — nothing else in the addon knows
 * where the ids come from.
 */
interface FavoritesStore
{
    /**
     * The favorited entry ids, oldest first.
     *
     * @return list<string>
     */
    public function all(): array;

    public function contains(string $id): bool;

    /**
     * Put the entry in or out of the favorites.
     *
     * Takes the state to end up in rather than a toggle, so a replayed or
     * duplicated request cannot flip a heart past the visitor's intent.
     */
    public function set(string $id, bool $favorited): void;

    public function count(): int;
}
