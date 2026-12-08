<?php

return [
    'event_code'      => env('CERT_EVENT_CODE', 'EVENT'),
    'resend_cooldown' => 300, // detik
    'page_width_px'   => 1122.52, // A4 landscape @96dpi
    'page_height_px'  => 793.7,
    'max_template_kb' => 5120,
    'fonts'           => [
        'poppins' => [
            'label'      => 'Poppins (Modern Sans)',
            'css_family' => 'Poppins',
            'css_stack'  => "'Poppins', sans-serif",
            'regular'    => 'fonts/Poppins-Regular.ttf',
            'bold'       => 'fonts/Poppins-Bold.ttf',
            'builtin'    => false,
        ],
        'times_new_roman' => [
            'label'      => 'Times New Roman (Serif Standar)',
            'css_family' => 'Times New Roman',
            'css_stack'  => "'Times New Roman', Times, serif",
            'regular'    => null,
            'bold'       => null,
            'builtin'    => true,
        ],
        'lato' => [
            'label'      => 'Lato (Clean Sans)',
            'css_family' => 'Lato',
            'css_stack'  => "'Lato', sans-serif",
            'regular'    => 'fonts/Lato-Regular.ttf',
            'bold'       => 'fonts/Lato-Bold.ttf',
            'builtin'    => false,
        ],
        'pt_serif' => [
            'label'      => 'PT Serif (Formal Klasik)',
            'css_family' => 'PT Serif',
            'css_stack'  => "'PT Serif', Georgia, serif",
            'regular'    => 'fonts/PTSerif-Regular.ttf',
            'bold'       => 'fonts/PTSerif-Bold.ttf',
            'builtin'    => false,
        ],
        'great_vibes' => [
            'label'      => 'Great Vibes (Kaligrafi / Script)',
            'css_family' => 'Great Vibes',
            'css_stack'  => "'Great Vibes', cursive",
            'regular'    => 'fonts/GreatVibes-Regular.ttf',
            'bold'       => 'fonts/GreatVibes-Regular.ttf',
            'builtin'    => false,
        ],
    ],
];
