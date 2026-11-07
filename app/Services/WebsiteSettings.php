<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\ContentPage;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class WebsiteSettings
{
    public function publicValues(): array
    {
        $version = SiteSetting::whereKey(1)->value('version');
        if (! $version) {
            return [];
        }
        $key = 'website-settings:'.hash('sha256', json_encode([DB::connection()->getDriverName(), DB::connection()->getConfig('host'), DB::connection()->getConfig('port'), DB::connection()->getDatabaseName()])).':'.$version;

        return Cache::remember($key, 3600, fn () => array_intersect_key(SiteSetting::findOrFail(1)->data, array_merge(...array_values(config('website-settings')))));
    }

    public function save(string $group, array $data, int $version, bool $approved): SiteSetting
    {
        Gate::authorize($group === 'integrations' ? 'manage-integrations' : 'manage-site-settings');
        abort_unless(array_key_exists($group, config('website-settings')), 404);
        $fields = config('website-settings.'.$group);
        abort_unless(is_array($fields), 404);
        $data = Validator::make(['values' => $data], ['values' => 'array:'.implode(',', array_keys($fields)), ...collect($fields)->mapWithKeys(fn ($spec, $key) => ['values.'.$key => $spec['rules']])->all()])->validate()['values'];
        if (! $approved) {
            CommunityPublishing::fail('approved', 'Confirm approval of these public settings before saving.');
        }
        foreach ($fields as $key => $spec) {
            if (($spec['type'] ?? '') === 'checkbox') {
                $data[$key] = filter_var($data[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
            }
        }
        foreach ($data as $key => $value) {
            if (str_ends_with($key, '_url') && $value) {
                $this->validateUrl($key, $value);
            }
            if (is_string($value) && (! mb_check_encoding($value, 'UTF-8') || preg_match('/[<>\x00-\x08\x0B\x0C\x0E-\x1F]/u', $value))) {
                CommunityPublishing::fail('values.'.$key, 'Use plain text, not HTML or script snippets.');
            }
        }
        if (! empty($data['analytics_enabled']) && ((empty($data['ga4_id']) && empty($data['gtm_id'])) || ContentPage::whereIn('key', ['privacy', 'cookies'])->whereHas('publishedRevision', fn ($q) => $q->whereNotNull('approved_at')->where('schema_version', 1))->count() !== 2)) {
            CommunityPublishing::fail('values.analytics_enabled', 'Configure an ID and publish owner-approved Privacy and Cookie policies before enabling analytics.');
        }

        return DB::transaction(function () use ($group, $data, $version, $fields) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                DB::table('site_settings')->where('id', 1)->update(['version' => DB::raw('version')]);
            }
            $settings = SiteSetting::lockForUpdate()->findOrFail(1);
            CommunityPublishing::checkVersion($settings, $version);
            $merged = [...$settings->data];
            foreach (array_keys($fields) as $key) {
                $merged[$key] = $data[$key] ?? null;
            }
            $settings->data = $merged;
            $settings->version++;
            $settings->updated_by = auth()->id();
            $settings->save();
            if ($group === 'branding') {
                app(SiteAssets::class)->attach($settings, array_intersect_key($merged, array_flip(SiteAssets::BRAND_SLOTS)));
            }AuditEvent::record('website.settings_saved', $settings, ['group' => $group, 'keys' => array_keys($fields), 'version' => $settings->version]);

            return $settings;
        }, 3);
    }

    public function validateUrl(string $key, string $value): void
    {
        $url = parse_url($value);
        parse_str($url['query'] ?? '', $query);
        foreach (array_keys($query) as $keyName) {
            if (preg_match('/token|secret|password|api.?key|^key$|authorization/i', $keyName)) {
                CommunityPublishing::fail('values.'.$key, 'Do not place credential-bearing URLs in public settings.');
            }
        }
        $hosts = match ($key) {
            'maps_url' => ['maps.google.com', 'www.google.com', 'google.com', 'maps.app.goo.gl'],'instagram_url' => ['instagram.com', 'www.instagram.com'],'facebook_url' => ['facebook.com', 'www.facebook.com'],'tiktok_url' => ['tiktok.com', 'www.tiktok.com'],'youtube_url' => ['youtube.com', 'www.youtube.com', 'youtu.be'],'pinterest_url' => ['pinterest.com', 'www.pinterest.com', 'pin.it'],'vimeo_url' => ['vimeo.com', 'www.vimeo.com'],default => []
        };
        if ($key === 'maps_url' && in_array(strtolower($url['host'] ?? ''), ['google.com', 'www.google.com'], true) && ! str_starts_with($url['path'] ?? '', '/maps')) {
            CommunityPublishing::fail('values.maps_url', 'Use a Google Maps destination, not a generic Google redirect.');
        }
        if (! filter_var($value, FILTER_VALIDATE_URL) || ($url['scheme'] ?? '') !== 'https' || ! in_array(strtolower($url['host'] ?? ''), $hosts, true) || isset($url['user']) || isset($url['pass']) || isset($url['port'])) {
            CommunityPublishing::fail('values.'.$key, 'Use a valid HTTPS URL on the approved platform, without credentials or a custom port.');
        }
    }
}
