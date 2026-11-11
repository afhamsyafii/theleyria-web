<?php

namespace App\Http\Controllers;

use App\Services\HomepageContentService;

class PublicHomepageController extends Controller
{
    public function __invoke(HomepageContentService $content)
    {
        return response()->view('frontend.home', ['homepage' => $content->content()])
            ->header('Cache-Control', 'no-store, max-age=0')
            ->header('Surrogate-Control', 'no-store')
            ->header('Pragma', 'no-cache');
    }
}
