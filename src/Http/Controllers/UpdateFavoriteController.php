<?php

namespace Concept7\StatamicFavorites\Http\Controllers;

use Concept7\StatamicFavorites\Contracts\FavoritesStore;
use Concept7\StatamicFavorites\Http\Requests\UpdateFavoriteRequest;
use Concept7\StatamicFavorites\Support\FavoritableEntries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * Sets the heart state for one entry.
 *
 * The heart sends the state it wants rather than a toggle, so a double
 * submit or a replayed request still lands exactly on the visitor's intent.
 *
 * Only adding checks that the entry exists: removing cannot smuggle a
 * guessed id into the store, and an entry deleted or unpublished since it
 * was hearted must still be removable.
 *
 * Answers a plain form post with a redirect back to the heart, and a request
 * that asks for JSON — a host's progressive enhancement — with the new state.
 */
class UpdateFavoriteController
{
    public function __invoke(
        UpdateFavoriteRequest $request,
        FavoritesStore $favorites,
        FavoritableEntries $entries,
    ): JsonResponse|RedirectResponse {
        $id = (string) $request->validated('entry');
        $favorited = $request->boolean('favorited');

        throw_if($favorited && blank($entries->find($id)), ValidationException::withMessages([
            'entry' => __('favorites::messages.unknown_entry'),
        ]));

        $favorites->set($id, $favorited);

        if ($request->expectsJson()) {
            return response()->json([
                'favorited' => $favorites->contains($id),
                'count' => $entries->findMany($favorites->all())->count(),
            ]);
        }

        // The browser navigates, so send it back to the heart it came from
        // rather than the top of a long listing page.
        return redirect()
            ->back(fallback: route(config('favorites.route.name', 'favorites.index')))
            ->withFragment('favorite-'.$id);
    }
}
