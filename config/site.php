<?php

return [

    'hero' => [
        // Slides du bandeau héros — uniquement des fichiers réellement déposés.
        // Types acceptés : 'video' (src + poster optionnel), 'image' (src + alt).
        // 6 slides maximum. Aucun slide configuré = fallback typographique.
        'video_playback_base_url' => env('UPAC_HERO_VIDEO_BASE_URL'),
        'slides' => [
            ['type' => 'video', 'src' => 'media/hero/hero 1.mp4', 'poster' => null, 'title' => null, 'text' => null],
            // ['type' => 'video', 'src' => 'media/hero/hero-video.mp4', 'poster' => 'media/hero/hero-image.jpg', 'title' => null, 'text' => null],
            // ['type' => 'image', 'src' => 'media/hero/hero-image.jpg', 'alt' => null, 'title' => null, 'text' => null],
        ],
    ],

    'showrooms' => [
        // Emplacements confirmés par UPAC (Google Maps).
        // pin_color : bleu siège/showroom, rouge Centre SAV. legend : libellé court
        // affiché dans la légende de la carte. Aucun horaire/téléphone non confirmé.
        [
            'name' => 'UPAC Electronics — Siège social & showroom',
            'description' => 'Showroom situé au premier étage.',
            'legend' => 'Siège social & showroom',
            'pin_color' => '#07539B',
            'card_subtitle' => 'Siège social & showroom',
            'card_description' => 'Découvrez nos appareils électroménagers dans notre showroom situé au premier étage et bénéficiez des conseils de notre équipe.',
            'card_meta' => '2 sites · Siège social & showroom · Centre SAV',
            'lat' => 36.0581409,
            'lng' => 4.745864,
        ],
        [
            'name' => 'UPAC Electronics — Centre SAV',
            'description' => 'Service après-vente UPAC.',
            'legend' => 'Centre SAV',
            'pin_color' => '#C81018',
            'card_description' => 'Service après-vente UPAC.',
            'lat' => 36.0640761,
            'lng' => 4.7879604,
        ],
    ],

];
