<?php

namespace App\Http\Controllers;

use App\Models\HeroMedia;
use App\Services\HeroMediaService;
use Symfony\Component\HttpFoundation\Response;

class HeroMediaController extends Controller
{
    public function show(HeroMedia $heroMedia, HeroMediaService $service): Response
    {
        abort_unless($heroMedia->is_active, 404);

        return $service->response($heroMedia);
    }
}
