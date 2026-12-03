<?php

namespace Concept7\StatamicFavorites\Tests;

use Concept7\StatamicFavorites\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Statamic\Events\EntrySaved;
use Statamic\Facades\Blink;
use Statamic\Testing\AddonTestCase;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;

abstract class TestCase extends AddonTestCase
{
    use PreventsSavingStacheItemsToDisk;

    protected string $addonServiceProvider = ServiceProvider::class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->forgetEntryCollectionMapOnSave();

        // The layout a host would have, so Route::statamic() pages render.
        View::addLocation(__DIR__.'/__fixtures__/views');
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('cache.default', 'array');
        $app['config']->set('session.driver', 'array');
    }

    /**
     * Since Statamic 6.35 a status query that selects entries by id looks their
     * collections up in a map it builds once per request (Blink's
     * `entry-to-collection-map`). A test creates its entries and queries them in
     * the same request, so an entry saved after the first such query is missing
     * from the map and drops out of every later status query, although its own
     * status() is published. On a real request the content exists before the
     * map is built, so each save here starts it over.
     */
    private function forgetEntryCollectionMapOnSave(): void
    {
        Event::listen(EntrySaved::class, fn () => Blink::forget('entry-to-collection-map'));
    }
}
