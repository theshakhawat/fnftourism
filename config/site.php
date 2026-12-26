<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public Site Information
    |--------------------------------------------------------------------------
    |
    | Branding and contact details shown in the navbar and footer. These are
    | shared with every Inertia page through HandleInertiaRequests.
    |
    */

    'name' => env('SITE_NAME', 'FNF Tourism'),

    'tagline' => env('SITE_TAGLINE', 'Tour & Travel Agency'),

    'logo' => 'images/logo-mark.png',

    'description' => 'Your trusted travel partner for hassle-free and memorable journeys across Bangladesh and around the world.',

    'phone' => env('SITE_PHONE', '01931208464'),

    // More numbers listed after the main one in the footer and on the contact page: landlines or other mobiles.
    'other_phones' => ['02 58315590', '01985506770', '01985506771', '01985506772', '01985506773', '01985506774', '01985506775', '01985506776'],

    'email' => env('SITE_EMAIL', 'fntourismservices@gmail.com'),

    'address' => [
        'Ta-131 (8th floor), Wakil Tower',
        'Gulshan Badda Link Road, Dhaka 1212',
    ],

    'whatsapp' => env('SITE_WHATSAPP'),

    'office_hours' => [
        ['days' => 'Saturday - Thursday', 'hours' => '9:30 AM - 6:00 PM'],
        ['days' => 'Friday', 'hours' => 'Closed'],
    ],

    // Any Google Maps "Embed a map" URL works here.
    'map_embed_url' => env(
        'SITE_MAP_EMBED_URL',
        'https://maps.google.com/maps?q=Wakil%20Tower%2C%20Gulshan%20Badda%20Link%20Road%2C%20Dhaka%201212&z=16&output=embed',
    ),

    /*
    | Default social links, used until an admin manages them under Contact Info.
    | Each: name, icon (a key from UpdateContactSettingsRequest::SOCIAL_ICONS), url, is_active.
    */
    'socials' => array_values(array_filter([
        ['name' => 'Facebook', 'icon' => 'facebook', 'url' => env('SITE_FACEBOOK_URL', 'https://www.facebook.com/fnftourismservices/'), 'is_active' => true],
        ['name' => 'Instagram', 'icon' => 'instagram', 'url' => env('SITE_INSTAGRAM_URL', 'https://www.instagram.com/fnftourismservices/'), 'is_active' => true],
        ['name' => 'YouTube', 'icon' => 'youtube', 'url' => env('SITE_YOUTUBE_URL', 'https://www.youtube.com/channel/UC-KSlo6hWYLtskSt-ZKKJGA'), 'is_active' => true],
        ['name' => 'LinkedIn', 'icon' => 'linkedin', 'url' => env('SITE_LINKEDIN_URL', 'https://www.linkedin.com/company/fnf-tourism-services'), 'is_active' => true],
        ['name' => 'X (Twitter)', 'icon' => 'x', 'url' => env('SITE_X_URL', 'https://x.com/fnf_tourism'), 'is_active' => true],
    ], fn (array $social): bool => filled($social['url']) && $social['url'] !== '#')),

];
