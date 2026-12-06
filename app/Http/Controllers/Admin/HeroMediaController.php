<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HeroMediaUploadRequest;
use App\Models\HeroMedia;
use App\Services\HeroMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HeroMediaController extends Controller
{
    public function store(HeroMediaUploadRequest $request, HeroMediaService $service): RedirectResponse
    {
        $service->store(
            $request->file('media'),
            $request->string('type')->toString(),
            $request->input('alt'),
            (int) $request->user()->id
        );

        return redirect()->route('admin.settings.index')
            ->with('status', 'Média téléversé. Prévisualisez-le avant activation.');
    }

    public function preview(Request $request, HeroMedia $heroMedia, HeroMediaService $service): Response
    {
        abort_unless($request->user()?->role === 'admin', 403);

        return $service->response($heroMedia, true);
    }

    public function activate(HeroMedia $heroMedia, HeroMediaService $service): RedirectResponse
    {
        $service->activate($heroMedia);

        return redirect()->route('admin.settings.index')
            ->with('status', 'Média Hero activé.');
    }

    public function rollback(HeroMediaService $service): RedirectResponse
    {
        $service->rollback();

        return redirect()->route('admin.settings.index')
            ->with('status', 'Retour au média Hero précédent effectué.');
    }
}
