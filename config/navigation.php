<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Website Navigation
    |--------------------------------------------------------------------------
    |
    | Default menu of the public navbar. Admins can change all of it from
    | Admin → Website → Navigation; the saved menu is stored in the settings
    | table and replaces these defaults.
    |
    | Each item: label, url (a site path like "/blog", an anchor like
    | "/#services" or a full https link), new_tab, is_visible and children
    | (sub-menu items with the same fields, without children).
    |
    */

    'menu' => [
        ['label' => 'Home', 'url' => '/', 'new_tab' => false, 'is_visible' => true, 'children' => []],
        ['label' => 'Packages', 'url' => '/packages', 'new_tab' => false, 'is_visible' => true, 'children' => []],
        ['label' => 'Destinations', 'url' => '/destinations', 'new_tab' => false, 'is_visible' => true, 'children' => []],
        [
            'label' => 'Services',
            'url' => '/services',
            'new_tab' => false,
            'is_visible' => true,
            'children' => [
                ['label' => 'Tour Packages', 'url' => '/services#tour-packages', 'new_tab' => false, 'is_visible' => true],
                ['label' => 'Hotel Booking', 'url' => '/services#hotel-booking', 'new_tab' => false, 'is_visible' => true],
                ['label' => 'Transport / Car Rental', 'url' => '/services#transport-car-rental', 'new_tab' => false, 'is_visible' => true],
                ['label' => 'Visa Assistance', 'url' => '/visa', 'new_tab' => false, 'is_visible' => true],
                ['label' => 'Group Tour', 'url' => '/services#group-tour', 'new_tab' => false, 'is_visible' => true],
                ['label' => 'Corporate Tour', 'url' => '/services#corporate-tour', 'new_tab' => false, 'is_visible' => true],
            ],
        ],
        ['label' => 'Blog', 'url' => '/blog', 'new_tab' => false, 'is_visible' => true, 'children' => []],
        ['label' => 'About', 'url' => '/about', 'new_tab' => false, 'is_visible' => true, 'children' => []],
        ['label' => 'Contact', 'url' => '/contact', 'new_tab' => false, 'is_visible' => true, 'children' => []],
    ],

    /*
    | The highlighted button on the right of the navbar.
    */

    'button' => [
        'label' => 'Request Booking',
        'url' => '/packages',
        'is_visible' => true,
    ],

];
