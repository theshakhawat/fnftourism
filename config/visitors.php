<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Visitor Statistics
    |--------------------------------------------------------------------------
    |
    | Every page a visitor opens on the public website is counted (admins, the
    | panels, bots and background requests are not). Admin → Visitors shows them.
    |
    */

    'enabled' => env('VISITOR_TRACKING', true),

    // Name of the first-party cookie that recognises a returning browser.
    'cookie' => 'fnf_visitor',

    // A visitor who comes back after this many minutes counts as a new visit.
    'session_minutes' => 30,

    // Visitors not seen for this many months are deleted by `php artisan model:prune`.
    'keep_months' => (int) env('VISITOR_KEEP_MONTHS', 13),

    /*
    | Country, city and internet provider come from the visitor's IP address.
    | The lookup runs after the page is sent, once per visitor, and is cached
    | per IP. ipwho.is is free for low traffic; set VISITOR_GEO_URL to another
    | service with the same JSON shape, or VISITOR_GEO_LOOKUP=false to turn it off.
    */

    'geo' => [
        'enabled' => env('VISITOR_GEO_LOOKUP', true),
        'url' => env('VISITOR_GEO_URL', 'https://ipwho.is/{ip}'),
        'timeout' => 4,
        'cache_days' => 7,
    ],

];
