<?php

namespace App\Http\Controllers;

use App\Services\SiteContent;

class PublicLegalController extends Controller
{
    public function show(SiteContent $content)
    {
        $key = request()->route()->getName();
        $revision = $content->revision($key);
        abort_unless($revision, 404);

        return response()->view('frontend.pages.legal', ['page' => $content->pages()[$key], 'revision' => $revision, 'preview' => false])->header('Cache-Control', 'no-store, max-age=0')->header('Surrogate-Control', 'no-store');
    }
}
