<?php

use Concept7\StatamicFavorites\Tags\Favorites;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Tags\Loader;

/**
 * Self-contained on purpose: these tests travel with the addon, so they set up
 * their own collections and their own config rather than leaning on whatever
 * the host project happens to configure.
 */
if (! function_exists('makeFavoritable')) {
    function makeFavoritable(string $collection, string $slug, bool $published = true): string
    {
        $entry = Entry::make()->collection($collection)->slug($slug)->published($published);
        $entry->merge(['title' => ucfirst(str_replace('-', ' ', $slug))]);
        $entry->save();

        return $entry->id();
    }
}

/**
 * The tag with its parameters set, the way Antlers would hand it over.
 *
 * Not `Antlers::parse()`: Antlers snapshots the known tag names during boot,
 * before addon providers register theirs, so an addon tag parses as a variable
 * path in a test process and silently renders nothing. (The same is true of
 * seo_pro — it is Statamic's behaviour, not this addon's.) Rendering works
 * fine in a real request; FavoritesPageTest covers that end of it.
 *
 * @param  array<string, mixed>  $params
 */
if (! function_exists('favoritesTag')) {
    function favoritesTag(string $method, array $params = []): Favorites
    {
        /** @var Favorites $tag */
        $tag = app(Loader::class)->load('favorites', [
            'parser' => null,
            'params' => $params,
            'content' => '',
            'context' => [],
            'tag' => 'favorites:'.$method,
            'tag_method' => $method,
        ]);

        return $tag;
    }
}

beforeEach(function (): void {
    Collection::make('trips')->save();
    Collection::make('articles')->save();

    collect(['trips', 'articles'])->each(
        fn (string $handle) => Entry::query()->where('collection', $handle)->get()->each->delete()
    );

    config()->set('favorites.collections', ['trips']);
    config()->set('favorites.session_key', 'favorites');
});

test('favoriting adds an entry to the favorites, and comes back to the heart', function (): void {
    $trip = makeFavoritable('trips', 'costa-brava');

    $this->from('/reizen')
        ->post(route('favorites.update'), ['entry' => $trip, 'favorited' => '1'])
        ->assertRedirect('/reizen#favorite-'.$trip);

    expect(session()->get('favorites'))->toBe([$trip]);
});

test('unfavoriting removes it again', function (): void {
    $trip = makeFavoritable('trips', 'costa-brava');

    session()->put('favorites', [$trip]);

    $this->from('/reizen')
        ->post(route('favorites.update'), ['entry' => $trip, 'favorited' => '0'])
        ->assertRedirect('/reizen#favorite-'.$trip);

    expect(session()->get('favorites'))->toBe([]);
});

test('an entry that was deleted or unpublished since can still be removed', function (): void {
    $draft = makeFavoritable('trips', 'concept-reis', published: false);

    session()->put('favorites', ['deleted-trip', $draft]);

    $this->post(route('favorites.update'), ['entry' => 'deleted-trip', 'favorited' => '0'])
        ->assertSessionHasNoErrors();
    $this->post(route('favorites.update'), ['entry' => $draft, 'favorited' => '0'])
        ->assertSessionHasNoErrors();

    expect(session()->get('favorites'))->toBe([]);
});

test('the update is idempotent: repeating a request does not flip or duplicate', function (): void {
    $trip = makeFavoritable('trips', 'costa-brava');

    $this->post(route('favorites.update'), ['entry' => $trip, 'favorited' => '1']);
    $this->post(route('favorites.update'), ['entry' => $trip, 'favorited' => '1']);

    expect(session()->get('favorites'))->toBe([$trip]);
});

test('favorites accumulate, in the order they were hearted', function (): void {
    $brava = makeFavoritable('trips', 'costa-brava');
    $sardinie = makeFavoritable('trips', 'sardinie');

    $this->post(route('favorites.update'), ['entry' => $brava, 'favorited' => '1']);
    $this->post(route('favorites.update'), ['entry' => $sardinie, 'favorited' => '1']);

    expect(session()->get('favorites'))->toBe([$brava, $sardinie]);
});

test('without a referer the post lands on the favorites page', function (): void {
    $trip = makeFavoritable('trips', 'costa-brava');

    $this->post(route('favorites.update'), ['entry' => $trip, 'favorited' => '1'])
        ->assertRedirect(route('favorites.index').'#favorite-'.$trip);
});

test('a request that asks for json gets the new state instead of a redirect', function (): void {
    $brava = makeFavoritable('trips', 'costa-brava');

    // A stale id in the session does not count, same as the counter tag.
    session()->put('favorites', ['deleted-trip']);

    $this->postJson(route('favorites.update'), ['entry' => $brava, 'favorited' => true])
        ->assertOk()
        ->assertExactJson(['favorited' => true, 'count' => 1]);

    $this->postJson(route('favorites.update'), ['entry' => $brava, 'favorited' => false])
        ->assertOk()
        ->assertExactJson(['favorited' => false, 'count' => 0]);
});

test('a json request for an unknown entry is rejected with a 422', function (): void {
    $this->postJson(route('favorites.update'), ['entry' => 'does-not-exist', 'favorited' => true])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('entry');
});

test('an unknown entry is rejected', function (): void {
    $this->post(route('favorites.update'), ['entry' => 'does-not-exist', 'favorited' => '1'])
        ->assertSessionHasErrors('entry');

    expect(session()->get('favorites'))->toBeNull();
});

test('a draft entry is rejected', function (): void {
    $draft = makeFavoritable('trips', 'concept-reis', published: false);

    $this->post(route('favorites.update'), ['entry' => $draft, 'favorited' => '1'])
        ->assertSessionHasErrors('entry');
});

test('an entry outside the favoritable collections is rejected', function (): void {
    $article = makeFavoritable('articles', 'een-blog');

    $this->post(route('favorites.update'), ['entry' => $article, 'favorited' => '1'])
        ->assertSessionHasErrors('entry');
});

test('every collection is favoritable when configured with a wildcard', function (): void {
    config()->set('favorites.collections', ['*']);

    $article = makeFavoritable('articles', 'een-blog');

    $this->post(route('favorites.update'), ['entry' => $article, 'favorited' => '1'])
        ->assertSessionHasNoErrors();

    expect(session()->get('favorites'))->toBe([$article]);
});

test('a missing entry parameter is rejected', function (): void {
    $this->post(route('favorites.update'), ['favorited' => '1'])
        ->assertSessionHasErrors('entry');
});

test('a missing favorited state is rejected', function (): void {
    $trip = makeFavoritable('trips', 'costa-brava');

    $this->post(route('favorites.update'), ['entry' => $trip])
        ->assertSessionHasErrors('favorited');
});

test('the count and contains tags report the stored state', function (): void {
    $brava = makeFavoritable('trips', 'costa-brava');
    $sardinie = makeFavoritable('trips', 'sardinie');

    session()->put('favorites', [$brava]);

    expect(favoritesTag('count')->count())->toBe(1)
        ->and(favoritesTag('contains', ['id' => $brava])->contains())->toBeTrue()
        ->and(favoritesTag('contains', ['id' => $sardinie])->contains())->toBeFalse()
        ->and(favoritesTag('contains')->contains())->toBeFalse();
});

test('the count tag only counts entries that still resolve', function (): void {
    $brava = makeFavoritable('trips', 'costa-brava');
    $draft = makeFavoritable('trips', 'concept-reis', published: false);

    session()->put('favorites', [$brava, 'deleted-trip', $draft]);

    expect(favoritesTag('count')->count())->toBe(1);
});

test('the entries tag returns the favorited entries in hearted order', function (): void {
    $brava = makeFavoritable('trips', 'costa-brava');
    $sardinie = makeFavoritable('trips', 'sardinie');
    $draft = makeFavoritable('trips', 'concept-reis', published: false);

    // A deleted id, a draft and a live one: only the live ones come back, and
    // in the order they were hearted rather than the order they were stored.
    session()->put('favorites', [$sardinie, 'gone', $draft, $brava]);

    expect(favoritesTag('entries')->entries()->map->slug()->all())
        ->toBe(['sardinie', 'costa-brava']);
});

test('the favorites page is excluded from static caching', function (): void {
    // Route::statamic() goes through Statamic's FrontendController, which puts
    // the request in the statamic.web group — static caching included. The page
    // renders one visitor's entries, so a cached copy would leak to everyone.
    expect(config('statamic.static_caching.exclude.urls'))
        ->toContain('/'.ltrim(config('favorites.route.uri'), '/'));
});

test('the entries tag hands the entries over under an alias', function (): void {
    $brava = makeFavoritable('trips', 'costa-brava');

    session()->put('favorites', [$brava]);

    $result = favoritesTag('entries', ['as' => 'favorite_cards'])->entries();

    expect($result)->toHaveKey('favorite_cards')
        ->and($result['favorite_cards']->map->slug()->all())->toBe(['costa-brava']);
});

test('the url tag is null when the favorites route is not registered', function (): void {
    // A host that switches the route off (behind a feature flag, say) must not
    // have every template that links to the page throw a missing-route error.
    config()->set('favorites.route.name', 'not.registered');

    expect(favoritesTag('url')->url())->toBeNull();
});
