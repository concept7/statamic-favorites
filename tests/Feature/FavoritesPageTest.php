<?php

use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;

/**
 * The shipped views, rendered through a real request: Antlers only knows the
 * addon's tags once the providers have booted, which a request guarantees and
 * a bare Antlers::parse() in a test process does not.
 */
beforeEach(function (): void {
    Collection::make('trips')->routes('/trips/{slug}')->save();

    config()->set('favorites.collections', ['trips']);
});

function makeTrip(string $slug): string
{
    $entry = Entry::make()->collection('trips')->slug($slug);
    $entry->merge(['title' => ucfirst(str_replace('-', ' ', $slug))]);
    $entry->save();

    return $entry->id();
}

test('the favorites page lists the saved entries, each with a pressed heart', function (): void {
    $brava = makeTrip('costa-brava');

    $response = $this->withSession(['favorites' => [$brava]])
        ->get(route('favorites.index'))
        ->assertOk()
        ->assertSee('Costa brava')
        ->assertSee('id="favorite-'.$brava.'"', escape: false)
        ->assertSee('aria-pressed="true"', escape: false);

    expect($response->getContent())->toMatch('/name="favorited"\s+value="0"/');
});

test('the favorites page shows the empty state without favorites', function (): void {
    $this->get(route('favorites.index'))
        ->assertOk()
        ->assertSee(__('favorites::messages.empty'));
});

test('a heart does not leave a label variable behind for later templates', function (): void {
    // Antlers keeps an assignment beyond the partial that makes it, so a heart
    // that set `label` made a later, unrelated `{{ label }}` print its
    // aria-label — on a site, a schedule day read "Add to favorites".
    view('favorites::button', ['id' => makeTrip('costa-brava')])->render();

    expect(trim(view('label-probe')->render()))->toBe('[]');
});

test('the favorites page is never statically cached, on any host', function (string $url): void {
    // Excluding the uri from the static cache only matched on the host in
    // APP_URL, so the page got cached on any other, and the next visitor was
    // served the first visitor's list.
    config()->set('statamic.static_caching.strategy', 'half');

    $brava = makeTrip('costa-brava');

    $this->withSession(['favorites' => [$brava]])
        ->get($url)
        ->assertSee('Costa brava');

    $this->flushSession();

    $this->get($url)
        ->assertDontSee('Costa brava')
        ->assertSee(__('favorites::messages.empty'));
})->with([
    'on the app url' => 'http://localhost/favorites',
    'on another host' => 'http://www.localhost/favorites',
]);

test('the favorites page title follows the language of the site', function (): void {
    config()->set('app.locale', 'en');
    Site::setSites(['default' => ['name' => 'Site', 'url' => '/', 'locale' => 'nl_NL']]);

    $this->get(route('favorites.index'))
        ->assertOk()
        ->assertSee('<title>Favorieten</title>', escape: false)
        ->assertSee('<h1>Favorieten</h1>', escape: false);
});

test('the favorites page leaves no entries variable behind for the layout', function (): void {
    $this->withSession(['favorites' => [makeTrip('costa-brava'), makeTrip('sardinie')]])
        ->get(route('favorites.index'))
        ->assertOk()
        ->assertSee('[entries:none]', escape: false);
});

test('with the route switched off the heart and the counter render nothing', function (): void {
    $brava = makeTrip('costa-brava');

    $this->withSession(['favorites' => [$brava]])
        ->get(route('favorites.index'))
        ->assertSee('<form', escape: false)
        ->assertSee('<a href="'.route('favorites.index').'"', escape: false);

    config()->set('favorites.route.name', 'not.registered');

    $this->withSession(['favorites' => [$brava]])
        ->get('/favorites')
        ->assertOk()
        ->assertSee('Costa brava')
        ->assertDontSee('<form', escape: false)
        ->assertDontSee('<a href=""', escape: false);
});
