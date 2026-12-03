<?php

use Statamic\Facades\Collection;
use Statamic\Facades\Entry;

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

    $this->withSession(['favorites' => [$brava]])
        ->get(route('favorites.index'))
        ->assertOk()
        ->assertSee('Costa brava')
        ->assertSee('id="favorite-'.$brava.'"', escape: false)
        ->assertSee('aria-pressed="true"', escape: false)
        ->assertSee('name="favorited"'."\n".'            value="0"', escape: false);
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
