<?php

/*
| The website content as it was before the admin panel (18 Nov 2026).
| Used to fill the database the first time (php artisan db:seed).
*/

$anchorLinks = [
    ['label' => 'About', 'link' => '#about'], ['label' => 'Rooms', 'link' => '#rooms'],
    ['label' => 'Amenities', 'link' => '#amenities'], ['label' => 'Gallery', 'link' => '#gallery'],
    ['label' => 'Explore Kollam', 'link' => '#explore'], ['label' => 'Reviews', 'link' => '#reviews'],
    ['label' => 'Contact', 'link' => '#contact'],
];

return [
    'settings' => [
        'site_name' => 'Cherry Blossom Retreat',
        'meta_title' => 'Cherry Blossom Retreat — Homestay in Kollam, Kerala',
        'meta_description' => 'Cherry Blossom Retreat is a peaceful homestay in Kollam, Kerala — warm hospitality, home-cooked Kerala food and easy access to Ashtamudi Lake, Kollam Beach and Munroe Island.',
        'share_text' => 'A calm, blossom-soft home by the backwaters of Kollam.',
        'share_image' => 'images/hero.jpg',
        'ga_id' => 'G-52WY3GKEJ6',
    ],

    'nav' => [
        'logo' => '🌸', 'brand_main' => 'Cherry Blossom', 'brand_em' => 'Retreat',
        'links' => $anchorLinks,
        'cta_label' => 'Book a Stay', 'cta_link' => '#book',
    ],

    'hero' => [
        'eyebrow' => 'Homestay · Kollam, Keralam',
        'title_1' => 'Cherry', 'title_2' => 'Blossom', 'title_3' => 'Retreat',
        'subtitle' => "Wake up to coconut palms, backwater breezes and the slow, golden rhythm of God's Own Country.",
        'buttons' => [
            ['label' => 'Check Availability', 'link' => '#book', 'style' => 'solid'],
            ['label' => 'Discover More', 'link' => '#about', 'style' => 'ghost'],
        ],
        'location' => 'Apsara Junction · Kollam · 691004',
        'scroll_label' => 'Scroll',
    ],

    'marquee' => [
        '_visible' => true,
        'symbol' => '✿',
        'items' => array_map(fn ($t) => ['text' => $t], [
            'Backwaters', 'Home-cooked Kerala Meals', 'Ashtamudi Lake', 'Coconut Groves', 'Warm Hospitality', 'Kollam Beach',
        ]),
    ],

    'about' => [
        '_visible' => true,
        'eyebrow' => 'Welcome Home',
        'heading' => 'A bright, brand-new home in Kollam, with spotless rooms, a green courtyard and the sea breeze just a short drive away.',
        'paragraphs' => [
            ['text' => "Cherry Blossom Retreat is a homestay at Elavanthi, near Apsara Junction in Kollam — just 3.2 km from Kollam Railway Station — the gateway to Kerala's backwaters. Polished marble floors, airy air-conditioned rooms, private bathrooms and a quiet paved courtyard shaded by a mango tree make it an easy place to unwind."],
            ['text' => 'Guests rate the stay **5.0 ★ on Google** (67 reviews), **4.7 / 5 on MakeMyTrip** (3 reviews) and **9.8 / 10 on Agoda** (15 reviews), with a perfect 10 for cleanliness, facilities and service. Whether you are a couple, a family or a traveller exploring Kerala, the hosts are always happy to help.'],
        ],
        'sign_small' => 'with love,',
        'sign_text' => 'Your hosts at Cherry Blossom Retreat',
        'image_1' => 'images/about-1.jpg',
        'image_1_alt' => 'Cherry Blossom Retreat lit up at dusk, with dancers in traditional Kerala costume in the courtyard',
        'image_1_caption' => 'The Retreat',
        'image_2' => 'images/about-2.jpg',
        'image_2_alt' => 'Dining area beside the staircase',
        'image_2_caption' => 'Dining Area',
        'badge_text' => '• Homestay • Kollam • Kerala • Since day one',
        'badge_symbol' => '🌸',
    ],

    'features' => [
        '_visible' => true,
        'items' => [
            ['title' => 'Friendly Hosts', 'text' => '"The owners were friendly and helpful throughout my stay."'],
            ['title' => 'Sparkling Clean', 'text' => 'Rated a perfect 10/10 for cleanliness by guests.'],
            ['title' => 'Calm & Green', 'text' => 'A paved garden courtyard with a shady mango tree.'],
            ['title' => 'Easy to Explore', 'text' => 'Kollam Railway Station 3.2 km, Rameshwara Temple 590 m.'],
        ],
    ],

    'rooms' => [
        '_visible' => true,
        'eyebrow' => 'Stay With Us',
        'heading' => 'Rooms made for *slow* mornings',
        'subtitle' => 'Clean, air-conditioned and thoughtfully furnished — each room is a soft landing after a day of exploring.',
        'rooms' => [
            ['name' => 'Marble Room', 'image' => 'images/room-1.jpg', 'alt' => 'Marble-walled bedroom with king bed',
             'tags' => ['King Bed', 'A/C', 'Private Bath'],
             'description' => 'Floor-to-ceiling marble-look walls, a carved wooden king bed, cane armchair and a private bathroom.',
             'button' => 'Reserve', 'link' => '#book'],
            ['name' => 'Peach Room', 'image' => 'images/room-2.jpg', 'alt' => 'Peach-walled bedroom with wooden bed',
             'tags' => ['Double Bed', 'A/C', 'Wi-Fi'],
             'description' => 'A warm, sunny room with soft peach walls, wood-look floor tiles and patterned curtains.',
             'button' => 'Reserve', 'link' => '#book'],
            ['name' => 'Classic Room', 'image' => 'images/room-3.jpg', 'alt' => 'Spacious bedroom with wardrobe and cane chair',
             'tags' => ['Double Bed', 'A/C', 'Wardrobe'],
             'description' => 'Spacious and calm, with a wooden wardrobe, cane chair and big windows for plenty of light.',
             'button' => 'Reserve', 'link' => '#book'],
        ],
    ],

    'amenities' => [
        '_visible' => true,
        'eyebrow' => 'Amenities',
        'heading' => "Everything you need, *nothing* you don't",
        'items' => [
            ['icon' => 'wifi', 'label' => 'Free Wi-Fi'], ['icon' => 'parking', 'label' => 'Free Parking'],
            ['icon' => 'ac', 'label' => 'Air Conditioning'], ['icon' => 'family', 'label' => 'Family Rooms'],
            ['icon' => 'balcony', 'label' => 'Balcony / Terrace'], ['icon' => 'garden', 'label' => 'Garden Courtyard'],
            ['icon' => 'breakfast', 'label' => 'Breakfast Takeaway'], ['icon' => 'checkin', 'label' => 'Contactless Check-in'],
            ['icon' => 'laundry', 'label' => 'Laundry'], ['icon' => 'bath', 'label' => 'Private Bathrooms'],
            ['icon' => 'towels', 'label' => 'Towels & Toiletries'], ['icon' => 'shower', 'label' => 'Shower'],
        ],
        'note' => 'Facilities as listed on Agoda. Please confirm specific requests with the host while booking.',
    ],

    'gallery' => [
        '_visible' => true,
        'eyebrow' => 'Gallery',
        'heading_1' => 'Moments at',
        'heading_2' => 'the Retreat',
        'text' => 'Scroll to wander through the home, the rooms and the coast around us.',
        'hint' => 'Swipe to see more photos →',
        'items' => [
            ['image' => 'images/gallery-evening.jpg', 'alt' => 'The retreat lit up at night with dancers in black-and-gold costume', 'caption' => 'Evening Glow', 'tall' => true],
            ['image' => 'images/about-1.jpg', 'alt' => 'The retreat at dusk with dancers in traditional Kerala costume', 'caption' => 'Festive Evening', 'tall' => true],
            ['image' => 'images/gallery-1.jpg', 'alt' => 'The house and paved front courtyard', 'caption' => 'Front Courtyard', 'tall' => false],
            ['image' => 'images/gallery-2.jpg', 'alt' => 'Front entrance with potted plants', 'caption' => 'Entrance', 'tall' => true],
            ['image' => 'images/gallery-3.jpg', 'alt' => 'Marble-walled bedroom', 'caption' => 'Marble Room', 'tall' => false],
            ['image' => 'images/gallery-4.jpg', 'alt' => 'Bathroom with tropical-leaf feature wall', 'caption' => 'Bathroom', 'tall' => true],
            ['image' => 'images/gallery-5.jpg', 'alt' => 'Dining table beside the staircase', 'caption' => 'Dining & Stairs', 'tall' => false],
            ['image' => 'images/gallery-6.jpg', 'alt' => 'Bright guest room with blue linen', 'caption' => 'Guest Room', 'tall' => true],
            ['image' => 'images/gallery-7.jpg', 'alt' => 'Garden courtyard with mango tree', 'caption' => 'Mango Tree', 'tall' => false],
            ['image' => 'images/gallery-8.jpg', 'alt' => 'Bathroom with floral wall art', 'caption' => 'Bath', 'tall' => true],
            ['image' => 'images/gallery-9.jpg', 'alt' => 'Bedroom with blue bed linen and cane chair', 'caption' => 'Blue Room', 'tall' => false],
            ['image' => 'images/gallery-10.jpg', 'alt' => 'Cherry Blossom Retreat Home Stay signboard lit up at night', 'caption' => 'Find Our Sign', 'tall' => false],
        ],
    ],

    'day' => [
        '_visible' => true,
        'eyebrow' => 'A Day Here',
        'heading' => 'From *sunrise* to starlight',
        'background' => 'images/bg-blossom.jpg',
        'items' => [
            ['time' => '06:30', 'title' => 'Golden Mornings', 'text' => 'Wake to birdsong and step out into the courtyard under the mango tree.'],
            ['time' => '08:30', 'title' => 'Breakfast', 'text' => 'Ask about the breakfast takeaway service, or try appam and stew at a local eatery.'],
            ['time' => '11:00', 'title' => 'Backwater Wander', 'text' => 'Glide through the canals of Munroe Island or across Ashtamudi Lake.'],
            ['time' => '17:30', 'title' => 'Sunset by the Sea', 'text' => 'Watch the sky turn pink at Kollam Beach and the Thangassery lighthouse.'],
            ['time' => '20:00', 'title' => 'Rest & Recharge', 'text' => "Back to a spotless, air-conditioned room for a peaceful night's sleep."],
        ],
    ],

    'explore' => [
        '_visible' => true,
        'eyebrow' => 'Explore Kollam',
        'heading' => "The *Gateway* to Kerala's backwaters",
        'places' => [
            ['title' => 'Ashtamudi Lake', 'time' => '4.2 km · ~10 min drive', 'theme' => 'teal',
             'text' => "Kerala's second-largest lake, with eight arms of shimmering backwater, Chinese fishing nets and houseboat cruises.",
             'image' => 'images/explore-ashtamudi.jpg', 'alt' => 'Ashtamudi Lake', 'caption' => 'Ashtamudi Lake'],
            ['title' => 'Munroe Island', 'time' => '~55 min drive', 'theme' => 'plum',
             'text' => 'A cluster of tiny islands laced with narrow canals — best explored by country canoe at sunrise.',
             'image' => 'images/explore-munroe.jpg', 'alt' => 'Munroe Island', 'caption' => 'Munroe Island'],
            ['title' => 'Kollam Beach & Thangassery', 'time' => '12–18 min drive', 'theme' => 'amber',
             'text' => 'Golden sands, evening snacks and the red-and-white Thangassery lighthouse beside old Portuguese ruins.',
             'image' => 'images/explore-beach.jpg', 'alt' => 'Kollam coastline seen from Thangassery Lighthouse', 'caption' => 'Thangassery'],
            ['title' => "Jatayu Earth's Center", 'time' => null, 'theme' => 'navy',
             'text' => "A spectacular rock-top park at Chadayamangalam, home to one of the world's largest bird sculptures.",
             'image' => 'images/explore-jatayu.jpg', 'alt' => "Jatayu Earth's Center", 'caption' => "Jatayu Earth's Center"],
            ['title' => 'Palaruvi & Thenmala', 'time' => null, 'theme' => 'forest',
             'text' => "A milky waterfall in the forest and Kerala's first planned eco-tourism destination, a scenic day trip away.",
             'image' => 'images/explore-palaruvi.jpg', 'alt' => 'Palaruvi Waterfalls', 'caption' => 'Palaruvi Falls'],
        ],
    ],

    'reviews' => [
        '_visible' => true,
        'eyebrow' => 'Guest Reviews',
        'score' => 9.8,
        'score_of' => '/10',
        'score_label' => 'Exceptional · 15 verified guest reviews on Agoda',
        'chips' => [
            ['platform' => 'google', 'rating' => '5.0', 'label' => '67 Google reviews'],
            ['platform' => 'mmt', 'rating' => '4.7', 'label' => '3 MakeMyTrip reviews'],
        ],
        'bars' => [
            ['label' => 'Cleanliness', 'value' => 10.0], ['label' => 'Facilities', 'value' => 10.0],
            ['label' => 'Service', 'value' => 10.0], ['label' => 'Value for money', 'value' => 9.3],
            ['label' => 'Location', 'value' => 9.3],
        ],
        'wall_text' => '{count} real guest reviews from Google, MakeMyTrip and Agoda. Hover to pause.',
        'google_url' => 'https://www.google.com/maps/place/Cherry+Blossom+Retreat/@8.895054,76.618214,17z/data=!4m8!3m7!1s0x3b05fd00294903c5:0xd72efe379b506f1b!8m2!3d8.895054!4d76.618214!9m1!1b1',
        'mmt_url' => 'https://www.makemytrip.com/hotels/review-of-cherry_blossom_retreat-details-kollam.html',
        'agoda_url' => 'https://www.agoda.com/cherry-blossom-retreat/hotel/kollam-in.html',
        'background' => 'images/bg-blossom-light.jpg',
    ],

    'book' => [
        '_visible' => true,
        'eyebrow' => 'Reserve Your Stay',
        'title_1' => 'A Quiet Sanctuary',
        'title_2' => 'in the *Heart* of Kerala',
        'subtitle' => 'Book instantly on your favourite platform, or reach out directly for the best rates and personal assistance.',
        'platforms' => [
            ['name' => 'Booking.com', 'sub' => 'Book now ↗', 'url' => 'https://www.booking.com/hotel/in/cherry-blossom-retreat.en-gb.html'],
            ['name' => 'Agoda', 'sub' => 'Book now ↗', 'url' => 'https://www.agoda.com/cherry-blossom-retreat/hotel/kollam-in.html'],
            ['name' => 'MakeMyTrip', 'sub' => 'Book now ↗', 'url' => 'https://www.makemytrip.com/hotels/cherry_blossom_retreat-details-kollam.html'],
            ['name' => 'Google', 'sub' => 'Reviews ↗', 'url' => 'https://www.google.com/search?q=Cherry+Blossom+Retreat+Kollam'],
        ],
        'form_enabled' => true,
        'form_button' => 'Enquire on WhatsApp',
        'background' => 'images/bg-blossom.jpg',
    ],

    'contact' => [
        '_visible' => true,
        'eyebrow' => 'Find Us',
        'heading' => 'Come say *hello*',
        'address' => 'Souparnika, Kairali Nagar-135 A, Elavanthi, Killikollur PO, Apsara Junction, Kollam-691004',
        'plus_code' => 'Plus code: VJW9+6C6 Ammannada',
        'phones' => [['display' => '+91 90373 73688'], ['display' => '+91 96000 19704']],
        'whatsapp' => '919037373688',
        'whatsapp_message' => "Hello! I'd like to enquire about a stay at Cherry Blossom Retreat.",
        'whatsapp_button' => true,
        'email' => null,
        'timings' => 'Check-in from 12:00 PM · Check-out until 11:00 AM',
        'nearby' => 'Kollam Railway Station 3.2 km · Rameshwara Temple 590 m · Thangasseri 2.6 km · Infant Jesus Cathedral 4.2 km · RP Mall 5.2 km · Kollam Beach ~12 min · Thangassery Lighthouse ~18 min · Ashtamudi Lake 4.2 km (~10 min)',
        'directions_label' => 'Get Directions',
        'directions_url' => 'https://www.google.com/maps/search/?api=1&query=Cherry+Blossom+Retreat+Apsara+Junction+Kollam',
        'map_query' => 'Cherry Blossom Retreat, Apsara Junction, Kollam, Kerala 691004',
    ],

    'footer' => [
        'big_main' => 'Cherry Blossom', 'big_em' => 'Retreat',
        'tagline' => 'Homestay in Kollam, Keralam · India',
        'links' => [
            ['label' => 'About', 'link' => '#about'], ['label' => 'Rooms', 'link' => '#rooms'],
            ['label' => 'Gallery', 'link' => '#gallery'], ['label' => 'Book', 'link' => '#book'],
        ],
        'copyright' => 'Cherry Blossom Retreat',
        'credits_intro' => 'Explore Kollam photos via Wikimedia Commons:',
        'credits' => [
            ['label' => 'Ashtamudi', 'url' => 'https://commons.wikimedia.org/wiki/File:Ashtamudi_Kerala.jpg', 'after' => 'by The Raviz (CC BY-SA 4.0)'],
            ['label' => 'Munroe Island', 'url' => 'https://commons.wikimedia.org/wiki/File:Beautiful_Munroe_Island_,_kollam_district_,_kerala.jpg', 'after' => 'by Kkkriku (CC BY-SA 4.0)'],
            ['label' => 'Thangassery', 'url' => 'https://commons.wikimedia.org/wiki/File:Thangassery_Light_House_10.jpg', 'after' => 'by Athulvis (CC BY-SA 4.0)'],
            ['label' => 'Jatayu', 'url' => 'https://commons.wikimedia.org/wiki/File:Jatayu_sculpture.jpg', 'after' => '(CC0)'],
            ['label' => 'Palaruvi', 'url' => 'https://commons.wikimedia.org/wiki/File:Palaruvi_Waterfalls,_thenmala_-_panoramio_(1).jpg', 'after' => 'by Jaseem Hamza (CC BY 3.0)'],
        ],
    ],
];
