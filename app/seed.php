<?php
// Default seed content: mirrors the original static site copy.
// install.php merges this with w/h/color/tags parsed from assets/img/work/manifest.js.
return [
    'settings' => [
        'hero_tagline'     => 'Black & grey realism and bold colour. Custom work, one skin at a time.',
        'artist_name'      => 'Marcel Backer',
        'artist_quote'     => 'Slow down, design properly, and let the work carry weight long after the session ends.',
        'artist_bio'       => 'Marcel Backer runs That Savage Studio — a private Pretoria tattoo studio built around one thing: considered, custom work — black & grey realism and bold colour. Every piece starts as a conversation — reference, placement, story — and ends as work made for one skin only. No flash walls, no repeats.',
        'stats'            => json_encode([
            ['value' => '10+',    'label' => 'Years tattooing'],
            ['value' => 'Custom', 'label' => 'Design only'],
            ['value' => 'B&G',    'label' => 'Realism & colour'],
        ]),
        'services'         => json_encode([
            ['name' => 'Custom Piece',            'service' => 'Custom Piece',          'desc' => 'One-off design drawn for your body and story.', 'price' => 'From R[1 500]',      'duration' => '2–4 hrs'],
            ['name' => 'Sleeves & Large Scale',   'service' => 'Sleeve / Large Scale',  'desc' => 'Full and half sleeves, chest and back pieces — planned in sittings.', 'price' => 'Day rate R[8 000]', 'duration' => 'Multi-session'],
            ['name' => 'Portraits',               'service' => 'Portrait',              'desc' => 'People, pets and icons in black & grey realism.', 'price' => 'From R[3 000]',   'duration' => '3–6 hrs'],
            ['name' => 'Cover-ups',               'service' => 'Cover-up',              'desc' => 'Old work redesigned and buried under something better.', 'price' => 'Quoted on consult', 'duration' => 'Consult first'],
            ['name' => 'Touch-ups',               'service' => 'Touch-up',              'desc' => 'Refresh healed work done at the studio.', 'price' => 'From R[500]',         'duration' => '~1 hr'],
        ]),
        'process'          => json_encode([
            ['title' => 'Consult', 'desc' => 'We talk through the idea, placement, size and reference. Deposits lock the date.'],
            ['title' => 'Design',  'desc' => 'A custom piece is drawn for your body and your story — never recycled flash.'],
            ['title' => 'Session', 'desc' => 'Calm, focused studio time. Large work is planned in sittings that respect the skin.'],
            ['title' => 'Heal',    'desc' => 'Clear aftercare guidance and a follow-up check once the piece has settled.'],
        ]),
        'reviews'          => json_encode([
            ['quote' => 'The portrait healed better than the photo I brought in. Absolute craftsman.', 'name' => 'Shaun', 'piece' => 'portrait', 'stars' => 5],
            ['quote' => 'Booked a full sleeve. Every session felt considered, nothing rushed.', 'name' => 'Mieke', 'piece' => 'sleeve', 'stars' => 5],
            ['quote' => 'Covered an old piece I hated. You’d never know it was there.', 'name' => 'Ruan', 'piece' => 'cover-up', 'stars' => 5],
            ['quote' => 'The realism on my lion is unreal. People stop me to ask where I got it.', 'name' => 'Candi', 'piece' => 'lion forearm', 'stars' => 5],
            ['quote' => 'Clean studio, honest pricing, zero ego. Already planning the next one.', 'name' => 'JP', 'piece' => 'religious piece', 'stars' => 5],
        ]),
        'faq'              => json_encode([
            ['q' => 'Do I need a deposit?',            'a' => 'Yes — a deposit secures your date and goes toward the final price. It’s forfeited on no-shows or cancellations inside 48 hours.'],
            ['q' => 'Do you tattoo under 18?',         'a' => 'No. Strictly 18+ with valid ID — no exceptions, parental consent or otherwise.'],
            ['q' => 'How do I prep for my session?',   'a' => 'Sleep well, eat a proper meal, hydrate, skip alcohol for 24h. Wear clothing that gives easy access to the placement.'],
            ['q' => 'How do I look after it?',         'a' => 'Keep it clean, moisturise thinly, no sun/soaking/picking for 2–3 weeks. Full aftercare card provided after your session.'],
            ['q' => 'How is pricing worked out?',      'a' => 'Size, detail and placement — quoted before you commit. Large work is priced per day session.'],
            ['q' => 'Can you cover an old tattoo?',    'a' => 'Usually, yes. Cover-ups need an in-person consult first — bring the old piece, leave with a plan.'],
        ]),
        'contact_email'    => 'bookings@thatsavagestudio.com',
        'instagram_url'    => 'https://www.instagram.com/thatsavagestudio/',
        'address'          => "Pretoria, Gauteng",
        'hours'            => "Tue–Sat, 10:00–18:00\nBy appointment only",
        'phone'            => '',
        'meta_description' => 'That Savage Studio — Marcel Backer, tattoo artist in Pretoria. Black & grey realism and bold colour. Portraits, sleeves, religious work. Book a consult.',
        'marquee_words'    => 'Black & Grey — Colour — Realism — Portraits — Sleeves — Religious — Custom Design — ',
    ],
    // file_key seed mapping: original NN number -> which slot lists
    'placements' => [
        'hero'   => ['13', '14', '03', '05', '18'],
        'slider' => ['01', '07', '11', '14', '18', '23', '28', '30'],
        'teaser' => ['03', '05', '09', '13', '19', '20', '26', '27'],
        'artist' => ['14'],
    ],
];
