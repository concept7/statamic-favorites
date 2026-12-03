<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Favoritable collections
    |--------------------------------------------------------------------------
    |
    | Which collections a visitor may favorite. An entry from any other
    | collection is rejected, so a guessed id can never reach the store.
    | Use ['*'] to allow every collection.
    |
    */

    'collections' => ['*'],

    /*
    |--------------------------------------------------------------------------
    | Session key
    |--------------------------------------------------------------------------
    |
    | Where the default store keeps the visitor's ids. Favorites live in the
    | session, which is a functional cookie — no consent banner required — so
    | they last as long as config('session.lifetime') says. Give that a
    | generous value; two hours is not "saved for later".
    |
    */

    'session_key' => 'favorites',

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | The favorites page, and the endpoint every heart posts to, both on this
    | uri. Set enabled to false to switch both off, for example behind a
    | feature flag: {{ favorites:url }} then returns null, and the shipped
    | heart and counter render nothing.
    |
    */

    'route' => [
        'enabled' => true,
        'uri' => 'favorites',
        'name' => 'favorites.index',
    ],

];
