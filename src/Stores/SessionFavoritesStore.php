<?php

namespace Concept7\StatamicFavorites\Stores;

use Concept7\StatamicFavorites\Contracts\FavoritesStore;

/**
 * The visitor's favorites, kept in the session.
 *
 * The session cookie is a functional cookie — no consent needed — which is
 * what makes this legal to set on a first visit. How long favorites survive is
 * entirely config('session.lifetime') and the session driver: a file or
 * database driver keeps them across deploys, an array driver keeps nothing.
 */
class SessionFavoritesStore implements FavoritesStore
{
    /**
     * @return list<string>
     */
    public function all(): array
    {
        /** @var list<string> $favorites */
        $favorites = session()->get($this->key(), []);

        return $favorites;
    }

    public function contains(string $id): bool
    {
        return in_array($id, $this->all(), true);
    }

    /**
     * Idempotent by design: the caller sends the state it wants, so a repeated
     * or replayed request cannot flip a heart past the visitor's intent.
     */
    public function set(string $id, bool $favorited): void
    {
        $favorites = array_values(array_diff($this->all(), [$id]));

        if ($favorited) {
            $favorites[] = $id;
        }

        session()->put($this->key(), $favorites);
    }

    public function count(): int
    {
        return count($this->all());
    }

    private function key(): string
    {
        return config('favorites.session_key', 'favorites');
    }
}
