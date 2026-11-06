<?php

namespace App\Http\Controllers;

use App\Models\Offering;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        $selected = [];
        foreach (['service', 'package'] as $kind) {
            $value = $request->session()->hasOldInput() ? null : $request->query($kind.'_id');
            if ($value === null || $value === '') {
                continue;
            }
            abort_unless(is_string($value) && ctype_digit($value) && (int) $value > 0, 404);
            $selected[$kind] = Offering::where('kind', $kind)->visible()->findOrFail($value);
        }
        if (isset($selected['service'],$selected['package'])) {
            abort_unless($selected['package']->services()->whereKey($selected['service']->id)->exists(), 404);
        }

        return response()->view('frontend.pages.contact', [
            'services' => Offering::where('kind', 'service')->visible()->editorialOrder()->get(['id', 'name']),
            'packages' => Offering::where('kind', 'package')->visible()->editorialOrder()->get(['id', 'name']),
            'selectedServiceId' => $selected['service']->id ?? null, 'selectedPackageId' => $selected['package']->id ?? null,
        ])->header('Cache-Control', 'no-store, max-age=0')->header('Surrogate-Control', 'no-store');
    }
}
