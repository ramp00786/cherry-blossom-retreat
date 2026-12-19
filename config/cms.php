<?php

/*
|--------------------------------------------------------------------------
| Website content schema
|--------------------------------------------------------------------------
| One entry per section of the public page. The admin panel builds its
| forms from this file, the server validates every save against it, and
| the public page reads the saved values. Field types:
|
|   text      single line            (max, optional, inline)
|   textarea  several lines          (max, rows, inline)
|   link      "#section", https://…, tel:, mailto:
|   image     path of an image from the Media Library
|   icon      key from config/cms_icons.php
|   symbol    one decorative character (✿ 🌸 …)
|   number    (min, max, step)
|   select    (options)
|   toggle    on / off
|   tags      list of short words
|   repeater  list of items, each with its own `fields` (min, max)
|
| `inline` => true means the text may use *italic* and **bold**.
| `optional` => true means the admin can remove the field (it is then
| hidden on the website) and add it back later.
*/

$anchors = [
    '#top' => 'Top of page', '#about' => 'About', '#rooms' => 'Rooms', '#amenities' => 'Amenities',
    '#gallery' => 'Gallery', '#day' => 'A Day Here', '#explore' => 'Explore Kollam', '#reviews' => 'Reviews',
    '#book' => 'Book a Stay', '#contact' => 'Contact',
];

$navLink = [
    'label' => ['type' => 'text', 'label' => 'Text', 'max' => 30],
    'link'  => ['type' => 'link', 'label' => 'Goes to', 'max' => 300],
];

return [

    'anchors' => $anchors,

    'image_rules' => [
        'max_kb'    => 8192,                       // 8 MB per upload
        'max_side'  => 2000,                       // longest side after resize
        'mimes'     => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
        'quality'   => 80,
    ],

    'groups' => [
        'site'    => 'General',
        'top'     => 'Top of page',
        'stay'    => 'The stay',
        'around'  => 'Around & reviews',
        'bottom'  => 'Booking & contact',
    ],

    'sections' => [

        /* ------------------------------------------------------------ */
        'settings' => [
            'title' => 'Site Settings', 'icon' => 'settings', 'group' => 'site', 'anchor' => 'top',
            'description' => 'Browser tab title, Google search text, share image, Google Analytics and the loading screen.',
            'fields' => [
                'site_name'        => ['type' => 'text', 'label' => 'Homestay name', 'max' => 60, 'group' => 'Basics',
                                       'help' => 'Shown on the loading screen and in the copyright line.'],
                'meta_title'       => ['type' => 'text', 'label' => 'Browser tab title', 'max' => 70, 'group' => 'Google search',
                                       'help' => 'Best under 60 characters. Shown in Google results and on the browser tab.'],
                'meta_description' => ['type' => 'textarea', 'label' => 'Search description', 'max' => 300, 'rows' => 3, 'group' => 'Google search',
                                       'help' => 'Best between 120 and 160 characters.'],
                'share_text'       => ['type' => 'text', 'label' => 'Short text when the link is shared (WhatsApp, Facebook)', 'max' => 120, 'group' => 'Sharing'],
                'share_image'      => ['type' => 'image', 'label' => 'Picture when the link is shared', 'group' => 'Sharing'],
                'ga_id'            => ['type' => 'text', 'label' => 'Google Analytics Measurement ID', 'max' => 20, 'optional' => true,
                                       'pattern' => '/^G-[A-Z0-9]{4,15}$/', 'pattern_hint' => 'Looks like G-52WY3GKEJ6', 'group' => 'Analytics',
                                       'help' => 'Remove it to switch Google Analytics off.'],
            ],
        ],

        /* ------------------------------------------------------------ */
        'nav' => [
            'title' => 'Menu Bar', 'icon' => 'menu', 'group' => 'top', 'anchor' => 'top',
            'description' => 'The bar at the top of the page: logo, menu links and the "Book a Stay" button.',
            'fields' => [
                'logo'        => ['type' => 'symbol', 'label' => 'Logo symbol', 'group' => 'Logo'],
                'brand_main'  => ['type' => 'text', 'label' => 'Name (normal part)', 'max' => 40, 'group' => 'Logo'],
                'brand_em'    => ['type' => 'text', 'label' => 'Name (italic part)', 'max' => 30, 'optional' => true, 'group' => 'Logo'],
                'links'       => ['type' => 'repeater', 'label' => 'Menu links', 'min' => 1, 'max' => 9, 'item_label' => 'label',
                                  'group' => 'Menu', 'fields' => $navLink],
                'cta_label'   => ['type' => 'text', 'label' => 'Button text', 'max' => 30, 'optional' => true, 'group' => 'Button'],
                'cta_link'    => ['type' => 'link', 'label' => 'Button goes to', 'max' => 300, 'group' => 'Button'],
            ],
        ],

        /* ------------------------------------------------------------ */
        'hero' => [
            'title' => 'Hero', 'icon' => 'sunrise', 'group' => 'top', 'anchor' => 'hero',
            'description' => 'The first screen with the animated sunset: small line, big title, text and buttons.',
            'fields' => [
                'eyebrow'  => ['type' => 'text', 'label' => 'Small line above the title', 'max' => 60, 'optional' => true, 'group' => 'Title',
                               'help' => 'Example: Homestay · Kollam, Keralam'],
                'title_1'  => ['type' => 'text', 'label' => 'Title – line 1', 'max' => 20, 'group' => 'Title'],
                'title_2'  => ['type' => 'text', 'label' => 'Title – line 2 (italic)', 'max' => 20, 'group' => 'Title'],
                'title_3'  => ['type' => 'text', 'label' => 'Title – line 3', 'max' => 20, 'group' => 'Title',
                               'help' => 'Keep each line short (one word looks best): the letters are very large.'],
                'subtitle' => ['type' => 'textarea', 'label' => 'Text under the title', 'max' => 200, 'rows' => 3, 'optional' => true, 'group' => 'Text'],
                'buttons'  => ['type' => 'repeater', 'label' => 'Buttons', 'min' => 0, 'max' => 3, 'item_label' => 'label', 'group' => 'Buttons',
                               'fields' => [
                                   'label' => ['type' => 'text', 'label' => 'Button text', 'max' => 30],
                                   'link'  => ['type' => 'link', 'label' => 'Goes to', 'max' => 300],
                                   'style' => ['type' => 'select', 'label' => 'Style', 'options' => ['solid' => 'Filled (pink)', 'ghost' => 'Outline']],
                               ]],
                'location' => ['type' => 'text', 'label' => 'Location text (bottom right)', 'max' => 60, 'optional' => true, 'group' => 'Corners'],
                'scroll_label' => ['type' => 'text', 'label' => '"Scroll" hint (bottom left)', 'max' => 20, 'optional' => true, 'group' => 'Corners'],
            ],
        ],

        /* ------------------------------------------------------------ */
        'marquee' => [
            'title' => 'Scrolling Strip', 'icon' => 'ticker', 'group' => 'top', 'anchor' => 'about', 'can_hide' => true,
            'description' => 'The moving band of words just below the hero.',
            'fields' => [
                'symbol' => ['type' => 'symbol', 'label' => 'Symbol between the words', 'group' => 'Look'],
                'items'  => ['type' => 'repeater', 'label' => 'Words', 'min' => 1, 'max' => 20, 'item_label' => 'text', 'group' => 'Words',
                             'fields' => ['text' => ['type' => 'text', 'label' => 'Text', 'max' => 40]]],
            ],
        ],

        /* ------------------------------------------------------------ */
        'about' => [
            'title' => 'About / Welcome', 'icon' => 'home', 'group' => 'stay', 'anchor' => 'about', 'can_hide' => true,
            'description' => 'The welcome text, the two photos and the signature.',
            'fields' => [
                'eyebrow'    => ['type' => 'text', 'label' => 'Small heading', 'max' => 40, 'optional' => true, 'group' => 'Text'],
                'heading'    => ['type' => 'textarea', 'label' => 'Main heading', 'max' => 200, 'rows' => 3, 'inline' => true, 'group' => 'Text'],
                'paragraphs' => ['type' => 'repeater', 'label' => 'Paragraphs', 'min' => 1, 'max' => 5, 'item_label' => 'text', 'group' => 'Text',
                                 'fields' => ['text' => ['type' => 'textarea', 'label' => 'Paragraph', 'max' => 700, 'rows' => 5, 'inline' => true]]],
                'sign_small' => ['type' => 'text', 'label' => 'Signature (handwriting)', 'max' => 30, 'optional' => true, 'group' => 'Signature'],
                'sign_text'  => ['type' => 'text', 'label' => 'Signature line', 'max' => 80, 'optional' => true, 'group' => 'Signature'],
                'image_1'    => ['type' => 'image', 'label' => 'Big photo', 'group' => 'Photos'],
                'image_1_alt'=> ['type' => 'text', 'label' => 'Big photo – description for blind visitors & Google', 'max' => 200, 'group' => 'Photos'],
                'image_1_caption' => ['type' => 'text', 'label' => 'Big photo – label', 'max' => 40, 'optional' => true, 'group' => 'Photos'],
                'image_2'    => ['type' => 'image', 'label' => 'Small photo', 'group' => 'Photos'],
                'image_2_alt'=> ['type' => 'text', 'label' => 'Small photo – description', 'max' => 200, 'group' => 'Photos'],
                'image_2_caption' => ['type' => 'text', 'label' => 'Small photo – label', 'max' => 40, 'optional' => true, 'group' => 'Photos'],
                'badge_text' => ['type' => 'text', 'label' => 'Rotating badge text', 'max' => 60, 'optional' => true, 'group' => 'Badge',
                                 'help' => 'Shown around the circle. About 45 characters fit nicely.'],
                'badge_symbol' => ['type' => 'symbol', 'label' => 'Badge centre symbol', 'group' => 'Badge'],
            ],
        ],

        /* ------------------------------------------------------------ */
        'features' => [
            'title' => 'Highlights', 'icon' => 'star', 'group' => 'stay', 'anchor' => 'about', 'can_hide' => true,
            'description' => 'The numbered strip of 4 highlights below the welcome text.',
            'fields' => [
                'items' => ['type' => 'repeater', 'label' => 'Highlights', 'min' => 1, 'max' => 8, 'item_label' => 'title', 'group' => 'Highlights',
                            'help' => 'Numbers (01, 02 …) are added automatically.',
                            'fields' => [
                                'title' => ['type' => 'text', 'label' => 'Title', 'max' => 40],
                                'text'  => ['type' => 'textarea', 'label' => 'Text', 'max' => 160, 'rows' => 2],
                            ]],
            ],
        ],

        /* ------------------------------------------------------------ */
        'rooms' => [
            'title' => 'Rooms', 'icon' => 'bed', 'group' => 'stay', 'anchor' => 'rooms', 'can_hide' => true,
            'description' => 'Room cards with photo, tags, name and description.',
            'fields' => [
                'eyebrow'  => ['type' => 'text', 'label' => 'Small heading', 'max' => 40, 'optional' => true, 'group' => 'Heading'],
                'heading'  => ['type' => 'text', 'label' => 'Heading', 'max' => 80, 'inline' => true, 'group' => 'Heading'],
                'subtitle' => ['type' => 'textarea', 'label' => 'Text under the heading', 'max' => 250, 'rows' => 2, 'optional' => true, 'group' => 'Heading'],
                'rooms'    => ['type' => 'repeater', 'label' => 'Rooms', 'min' => 1, 'max' => 9, 'item_label' => 'name', 'group' => 'Rooms',
                               'fields' => [
                                   'name'        => ['type' => 'text', 'label' => 'Room name', 'max' => 50],
                                   'image'       => ['type' => 'image', 'label' => 'Photo'],
                                   'alt'         => ['type' => 'text', 'label' => 'Photo description', 'max' => 200],
                                   'tags'        => ['type' => 'tags', 'label' => 'Tags', 'max_items' => 5, 'max' => 20, 'help' => 'Press Enter after each tag, e.g. King Bed'],
                                   'description' => ['type' => 'textarea', 'label' => 'Description', 'max' => 300, 'rows' => 3],
                                   'button'      => ['type' => 'text', 'label' => 'Button text', 'max' => 25],
                                   'link'        => ['type' => 'link', 'label' => 'Button goes to', 'max' => 300],
                               ]],
            ],
        ],

        /* ------------------------------------------------------------ */
        'amenities' => [
            'title' => 'Amenities', 'icon' => 'wifi', 'group' => 'stay', 'anchor' => 'amenities', 'can_hide' => true,
            'description' => 'The dark section with facility icons.',
            'fields' => [
                'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 40, 'optional' => true, 'group' => 'Heading'],
                'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 80, 'inline' => true, 'group' => 'Heading'],
                'items'   => ['type' => 'repeater', 'label' => 'Facilities', 'min' => 1, 'max' => 24, 'item_label' => 'label', 'group' => 'Facilities',
                              'fields' => [
                                  'icon'  => ['type' => 'icon', 'label' => 'Icon'],
                                  'label' => ['type' => 'text', 'label' => 'Name', 'max' => 40],
                              ]],
                'note'    => ['type' => 'textarea', 'label' => 'Small note below', 'max' => 200, 'rows' => 2, 'optional' => true, 'group' => 'Facilities'],
            ],
        ],

        /* ------------------------------------------------------------ */
        'gallery' => [
            'title' => 'Gallery', 'icon' => 'image', 'group' => 'stay', 'anchor' => 'gallery', 'can_hide' => true,
            'description' => 'The sideways-scrolling photo gallery.',
            'fields' => [
                'eyebrow'   => ['type' => 'text', 'label' => 'Small heading', 'max' => 40, 'optional' => true, 'group' => 'Heading'],
                'heading_1' => ['type' => 'text', 'label' => 'Heading – line 1', 'max' => 40, 'group' => 'Heading'],
                'heading_2' => ['type' => 'text', 'label' => 'Heading – line 2 (italic)', 'max' => 40, 'optional' => true, 'group' => 'Heading'],
                'text'      => ['type' => 'textarea', 'label' => 'Text', 'max' => 200, 'rows' => 2, 'optional' => true, 'group' => 'Heading'],
                'hint'      => ['type' => 'text', 'label' => 'Swipe hint (phones only)', 'max' => 60, 'optional' => true, 'group' => 'Heading'],
                'items'     => ['type' => 'repeater', 'label' => 'Photos', 'min' => 1, 'max' => 30, 'item_label' => 'caption', 'group' => 'Photos',
                                'fields' => [
                                    'image'   => ['type' => 'image', 'label' => 'Photo'],
                                    'alt'     => ['type' => 'text', 'label' => 'Photo description', 'max' => 200],
                                    'caption' => ['type' => 'text', 'label' => 'Label', 'max' => 40],
                                    'tall'    => ['type' => 'toggle', 'label' => 'Tall card'],
                                ]],
            ],
        ],

        /* ------------------------------------------------------------ */
        'day' => [
            'title' => 'A Day Here', 'icon' => 'clock', 'group' => 'around', 'anchor' => 'day', 'can_hide' => true,
            'description' => 'The timeline from morning to night.',
            'fields' => [
                'eyebrow'    => ['type' => 'text', 'label' => 'Small heading', 'max' => 40, 'optional' => true, 'group' => 'Heading'],
                'heading'    => ['type' => 'text', 'label' => 'Heading', 'max' => 80, 'inline' => true, 'group' => 'Heading'],
                'background' => ['type' => 'image', 'label' => 'Background photo', 'group' => 'Background'],
                'items'      => ['type' => 'repeater', 'label' => 'Timeline', 'min' => 1, 'max' => 10, 'item_label' => 'title', 'group' => 'Timeline',
                                 'fields' => [
                                     'time'  => ['type' => 'text', 'label' => 'Time', 'max' => 12],
                                     'title' => ['type' => 'text', 'label' => 'Title', 'max' => 40],
                                     'text'  => ['type' => 'textarea', 'label' => 'Text', 'max' => 200, 'rows' => 2],
                                 ]],
            ],
        ],

        /* ------------------------------------------------------------ */
        'explore' => [
            'title' => 'Explore Kollam', 'icon' => 'map', 'group' => 'around', 'anchor' => 'explore', 'can_hide' => true,
            'description' => 'Stacked cards of places to visit nearby.',
            'fields' => [
                'eyebrow' => ['type' => 'text', 'label' => 'Small heading', 'max' => 40, 'optional' => true, 'group' => 'Heading'],
                'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 80, 'inline' => true, 'group' => 'Heading'],
                'places'  => ['type' => 'repeater', 'label' => 'Places', 'min' => 1, 'max' => 10, 'item_label' => 'title', 'group' => 'Places',
                              'fields' => [
                                  'title'   => ['type' => 'text', 'label' => 'Place name', 'max' => 50],
                                  'time'    => ['type' => 'text', 'label' => 'Distance / drive time', 'max' => 40, 'optional' => true],
                                  'text'    => ['type' => 'textarea', 'label' => 'Description', 'max' => 250, 'rows' => 3],
                                  'image'   => ['type' => 'image', 'label' => 'Photo'],
                                  'alt'     => ['type' => 'text', 'label' => 'Photo description', 'max' => 200],
                                  'caption' => ['type' => 'text', 'label' => 'Label', 'max' => 40],
                                  'theme'   => ['type' => 'select', 'label' => 'Card colour', 'swatches' => true, 'options' => [
                                      'teal' => 'Lagoon', 'plum' => 'Plum', 'amber' => 'Amber', 'navy' => 'Night',
                                      'forest' => 'Forest', 'rose' => 'Rose', 'slate' => 'Slate',
                                  ]],
                              ]],
            ],
        ],

        /* ------------------------------------------------------------ */
        'reviews' => [
            'title' => 'Ratings & Reviews', 'icon' => 'quote', 'group' => 'around', 'anchor' => 'reviews', 'can_hide' => true,
            'description' => 'Big score, rating chips, score bars and the reviews wall. The reviews themselves are under Content → Guest Reviews.',
            'fields' => [
                'eyebrow'     => ['type' => 'text', 'label' => 'Small heading', 'max' => 40, 'optional' => true, 'group' => 'Big score'],
                'score'       => ['type' => 'number', 'label' => 'Big score', 'min' => 0, 'max' => 10, 'step' => 0.1, 'group' => 'Big score'],
                'score_of'    => ['type' => 'text', 'label' => 'Out of', 'max' => 6, 'group' => 'Big score', 'help' => 'Example: /10'],
                'score_label' => ['type' => 'text', 'label' => 'Text under the score', 'max' => 80, 'optional' => true, 'group' => 'Big score'],
                'chips'       => ['type' => 'repeater', 'label' => 'Rating chips', 'min' => 0, 'max' => 4, 'item_label' => 'label', 'group' => 'Rating chips',
                                  'fields' => [
                                      'platform' => ['type' => 'select', 'label' => 'Platform logo', 'options' => [
                                          'google' => 'Google', 'mmt' => 'MakeMyTrip', 'agoda' => 'Agoda', 'booking' => 'Booking.com']],
                                      'rating'   => ['type' => 'text', 'label' => 'Rating', 'max' => 6, 'help' => 'Example: 5.0'],
                                      'label'    => ['type' => 'text', 'label' => 'Text', 'max' => 40, 'help' => 'Example: 67 Google reviews'],
                                  ]],
                'bars'        => ['type' => 'repeater', 'label' => 'Score bars', 'min' => 0, 'max' => 8, 'item_label' => 'label', 'group' => 'Score bars',
                                  'fields' => [
                                      'label' => ['type' => 'text', 'label' => 'Name', 'max' => 30],
                                      'value' => ['type' => 'number', 'label' => 'Score (out of 10)', 'min' => 0, 'max' => 10, 'step' => 0.1],
                                  ]],
                'wall_text'   => ['type' => 'text', 'label' => 'Line under the reviews wall', 'max' => 120, 'optional' => true, 'group' => 'Reviews wall',
                                  'help' => 'Use {count} for the number of reviews shown, e.g. "{count} real guest reviews".'],
                'google_url'  => ['type' => 'link', 'label' => 'Google reviews link', 'max' => 400, 'optional' => true, 'group' => 'Reviews wall'],
                'mmt_url'     => ['type' => 'link', 'label' => 'MakeMyTrip reviews link', 'max' => 400, 'optional' => true, 'group' => 'Reviews wall'],
                'agoda_url'   => ['type' => 'link', 'label' => 'Agoda reviews link', 'max' => 400, 'optional' => true, 'group' => 'Reviews wall'],
                'background'  => ['type' => 'image', 'label' => 'Background photo', 'group' => 'Background'],
            ],
        ],

        /* ------------------------------------------------------------ */
        'book' => [
            'title' => 'Book a Stay', 'icon' => 'calendar', 'group' => 'bottom', 'anchor' => 'book', 'can_hide' => true,
            'description' => 'The slogan, booking platform buttons and the WhatsApp enquiry form.',
            'fields' => [
                'eyebrow'   => ['type' => 'text', 'label' => 'Small heading', 'max' => 40, 'optional' => true, 'group' => 'Slogan'],
                'title_1'   => ['type' => 'text', 'label' => 'Slogan – line 1', 'max' => 50, 'inline' => true, 'group' => 'Slogan'],
                'title_2'   => ['type' => 'text', 'label' => 'Slogan – line 2', 'max' => 50, 'inline' => true, 'optional' => true, 'group' => 'Slogan'],
                'subtitle'  => ['type' => 'textarea', 'label' => 'Text', 'max' => 250, 'rows' => 2, 'optional' => true, 'group' => 'Slogan'],
                'platforms' => ['type' => 'repeater', 'label' => 'Booking buttons', 'min' => 0, 'max' => 6, 'item_label' => 'name', 'group' => 'Booking buttons',
                                'fields' => [
                                    'name' => ['type' => 'text', 'label' => 'Platform name', 'max' => 30],
                                    'sub'  => ['type' => 'text', 'label' => 'Small text', 'max' => 30, 'help' => 'Example: Book now ↗'],
                                    'url'  => ['type' => 'link', 'label' => 'Link', 'max' => 400],
                                ]],
                'form_enabled' => ['type' => 'toggle', 'label' => 'Show the WhatsApp enquiry form', 'group' => 'Enquiry form'],
                'form_button'  => ['type' => 'text', 'label' => 'Form button text', 'max' => 30, 'group' => 'Enquiry form'],
                'background'   => ['type' => 'image', 'label' => 'Background photo', 'group' => 'Background'],
            ],
        ],

        /* ------------------------------------------------------------ */
        'contact' => [
            'title' => 'Contact & Map', 'icon' => 'phone', 'group' => 'bottom', 'anchor' => 'contact', 'can_hide' => true,
            'description' => 'Address, phone numbers, WhatsApp, timings, nearby places and the Google map.',
            'fields' => [
                'eyebrow'   => ['type' => 'text', 'label' => 'Small heading', 'max' => 40, 'optional' => true, 'group' => 'Heading'],
                'heading'   => ['type' => 'text', 'label' => 'Heading', 'max' => 60, 'inline' => true, 'group' => 'Heading'],
                'address'   => ['type' => 'textarea', 'label' => 'Address', 'max' => 250, 'rows' => 3, 'group' => 'Address'],
                'plus_code' => ['type' => 'text', 'label' => 'Extra line under address (e.g. plus code)', 'max' => 80, 'optional' => true, 'group' => 'Address'],
                'phones'    => ['type' => 'repeater', 'label' => 'Phone numbers', 'min' => 1, 'max' => 4, 'item_label' => 'display', 'group' => 'Phone & WhatsApp',
                                'fields' => [
                                    'display' => ['type' => 'text', 'label' => 'Number as shown', 'max' => 20, 'pattern' => '/^[0-9+() -]{6,20}$/',
                                                  'pattern_hint' => 'Digits, spaces, + and brackets only. Example: +91 90373 73688'],
                                ]],
                'whatsapp'  => ['type' => 'text', 'label' => 'WhatsApp number', 'max' => 16, 'pattern' => '/^[0-9]{10,15}$/', 'group' => 'Phone & WhatsApp',
                                'pattern_hint' => 'Digits only with country code, e.g. 919037373688',
                                'help' => 'Used by the green WhatsApp button and the enquiry form.'],
                'whatsapp_message' => ['type' => 'text', 'label' => 'First message for the WhatsApp button', 'max' => 160, 'group' => 'Phone & WhatsApp'],
                'whatsapp_button'  => ['type' => 'toggle', 'label' => 'Show the floating WhatsApp button', 'group' => 'Phone & WhatsApp'],
                'email'     => ['type' => 'text', 'label' => 'E-mail', 'max' => 100, 'optional' => true, 'pattern' => '/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/',
                                'pattern_hint' => 'A valid e-mail address', 'group' => 'E-mail',
                                'help' => 'The address is hidden from spam robots in the page code and shown to visitors.'],
                'timings'   => ['type' => 'text', 'label' => 'Check-in / out', 'max' => 100, 'optional' => true, 'group' => 'Details'],
                'nearby'    => ['type' => 'textarea', 'label' => 'Nearby places', 'max' => 500, 'rows' => 4, 'optional' => true, 'group' => 'Details'],
                'directions_label' => ['type' => 'text', 'label' => 'Directions button text', 'max' => 30, 'optional' => true, 'group' => 'Map'],
                'directions_url'   => ['type' => 'link', 'label' => 'Directions link', 'max' => 400, 'group' => 'Map'],
                'map_query' => ['type' => 'text', 'label' => 'Map search text', 'max' => 200, 'group' => 'Map',
                                'help' => 'What Google Maps should search for, e.g. Cherry Blossom Retreat, Apsara Junction, Kollam'],
            ],
        ],

        /* ------------------------------------------------------------ */
        'footer' => [
            'title' => 'Footer', 'icon' => 'layout', 'group' => 'bottom', 'anchor' => 'contact',
            'description' => 'Big name at the bottom, footer links, copyright and photo credits.',
            'fields' => [
                'big_main' => ['type' => 'text', 'label' => 'Big name (normal part)', 'max' => 40, 'group' => 'Big name'],
                'big_em'   => ['type' => 'text', 'label' => 'Big name (italic part)', 'max' => 30, 'optional' => true, 'group' => 'Big name'],
                'tagline'  => ['type' => 'text', 'label' => 'Left text', 'max' => 80, 'optional' => true, 'group' => 'Footer row'],
                'links'    => ['type' => 'repeater', 'label' => 'Footer links', 'min' => 0, 'max' => 8, 'item_label' => 'label', 'group' => 'Footer row',
                               'fields' => $navLink],
                'copyright' => ['type' => 'text', 'label' => 'Copyright name', 'max' => 60, 'group' => 'Footer row',
                                'help' => 'The current year is added automatically.'],
                'credits_intro' => ['type' => 'text', 'label' => 'Photo credits – first words', 'max' => 80, 'optional' => true, 'group' => 'Photo credits'],
                'credits'  => ['type' => 'repeater', 'label' => 'Photo credits', 'min' => 0, 'max' => 20, 'item_label' => 'label', 'group' => 'Photo credits',
                               'help' => 'Required for Creative Commons photos (CC BY / CC BY-SA).',
                               'fields' => [
                                   'label' => ['type' => 'text', 'label' => 'Linked text', 'max' => 40],
                                   'url'   => ['type' => 'link', 'label' => 'Link to the original photo', 'max' => 400],
                                   'after' => ['type' => 'text', 'label' => 'Text after the link', 'max' => 80, 'optional' => true,
                                               'help' => 'Example: by The Raviz (CC BY-SA 4.0)'],
                               ]],
            ],
        ],
    ],

    // Decorative characters offered by the symbol picker.
    'symbols' => ['✿', '❀', '❁', '✾', '🌸', '🌺', '🌼', '🌿', '🌴', '🥥', '🌊', '☀', '✦', '✧', '★', '☆', '✺', '❖', '◆', '●', '•', '·', '❤', '♥', '✽', '❋'],
];
