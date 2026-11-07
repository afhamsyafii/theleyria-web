<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\MediaAsset;
use App\Models\SiteSetting;
use App\Services\SiteAssets;
use App\Services\WebsiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WebsiteSettingController extends Controller
{
    public function index(Request $request)
    {
        $groups = array_keys(config('website-settings'));
        if (! Gate::allows('manage-integrations')) {
            $groups = array_values(array_diff($groups, ['integrations']));
        }
        $group = $request->query('group', 'general');
        abort_unless(is_string($group) && in_array($group, $groups, true), 404);
        $settings = SiteSetting::findOrFail(1);
        $selection = is_array(old('values')) ? [...$settings->data, ...old('values')] : $settings->data;
        $assets = MediaAsset::whereIn('id', array_filter(collect($selection)->only(SiteAssets::BRAND_SLOTS)->map(fn ($id) => filter_var($id, FILTER_VALIDATE_INT))->all()))->get()->mapWithKeys(fn ($m) => [$m->id => $m->pickerData()]);

        return view('admin.website.settings', compact('group', 'groups', 'settings', 'assets') + ['fields' => config('website-settings.'.$group), 'history' => AuditEvent::with('actor')->where('subject_type', 'SiteSetting')->latest('id')->limit(30)->get()]);
    }

    public function update(Request $request, string $group, WebsiteSettings $manager)
    {
        $data = $request->validate(['version' => 'required|integer|min:1', 'approved' => 'required|accepted', 'values' => 'present|array']);
        $manager->save($group, $data['values'], (int) $data['version'], true);

        return back()->with('status', 'Website settings saved.');
    }
}
