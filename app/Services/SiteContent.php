<?php

namespace App\Services;

use App\Models\ContentPage;
use App\Models\ContentRevision;
use App\Models\MediaAsset;
use Illuminate\View\ComponentAttributeBag;

class SiteContent
{
    public const PATHS = ['/', '/about', '/experience', '/contact', '/portfolio', '/stories', '/services', '/packages', '/journal', '/faq', '/privacy-policy', '/terms-and-conditions', '/cookie-policy'];

    private ?array $settings = null;

    private ?array $pages = null;

    private array $previews = [];

    private array $assetUrls = [];

    public function values(): array
    {
        return $this->settings ??= app(WebsiteSettings::class)->publicValues();
    }

    public function setting(string $key, ?string $fallback = null): ?string
    {
        $value = $this->values()[$key] ?? null;
        if (array_key_exists($key, $this->values()) && ($value === null || $value === '') && in_array($key, ['email', 'secondary_email', 'phone', 'whatsapp', 'address', 'hours', 'maps_url'], true)) {
            return null;
        }
        if ($value !== null && $value !== '') {
            return is_scalar($value) ? (string) $value : $fallback;
        }
        foreach (config('website-settings') as $group) {
            if (isset($group[$key])) {
                return $fallback ?? ($group[$key]['fallback'] ?? null);
            }
        }

        return $fallback;
    }

    public function pages(): array
    {
        return $this->pages ??= ContentPage::with('publishedRevision')->get()->keyBy('key')->all();
    }

    public function revision(string $page): ?ContentRevision
    {
        $revision = ($this->pages()[$page] ?? null)?->publishedRevision;

        return $revision && $revision->schema_version === 1 && $revision->approved_at && (! config('website-content.'.$page.'.legal') || ($revision->effective_date && $revision->effective_date->format('Y-m-d') <= now('Asia/Kuala_Lumpur')->format('Y-m-d'))) && $revision->content_page_id === ($this->pages()[$page]->id) ? $revision : null;
    }

    public function override(string $page): array
    {
        return $this->previews[$page] ?? $this->revision($page)?->data ?? [];
    }

    public function text(string $page, string $field): string
    {
        $value = $this->override($page)[$field] ?? null;
        if ($value !== null && $value !== '') {
            return (string) $value;
        }
        if ($page === 'shared' && $field === 'section_1_a_1') {
            return $this->setting('contact_cta') ?? '';
        }
        if (($page === 'home' && $field === 'at_a_glance_p_2') || ($page === 'contact' && $field === 'section_1_p_1')) {
            return $this->setting('location') ?? '';
        }

        return (string) (config('website-content.'.$page.'.fields.'.$field.'.fallback') ?? '');
    }

    public function preview(string $page, array $data): void
    {
        $this->previews[$page] = $data;
    }

    public function isPreview(): bool
    {
        return (bool) $this->previews;
    }

    public function currentPage(): ?string
    {
        if ($this->previews) {
            return array_key_first($this->previews);
        }
        $name = request()->route()?->getName();
        if (request()->path() === '/') {
            return 'home';
        }

        return is_string($name) && config('website-content.'.$name) ? $name : null;
    }

    public function asset(?int $id, string $variant = 'medium'): ?string
    {
        if (! $id) {
            return null;
        }
        $key = $id.':'.$variant;
        if (! array_key_exists($key, $this->assetUrls)) {
            $media = MediaAsset::find($id);
            $this->assetUrls[$key] = $media && app(PublicMediaAccess::class)->allows($media) ? $media->editorialUrl($variant) : null;
        }

        return $this->assetUrls[$key];
    }

    public function pageImage(string $page, string $field): ?MediaAsset
    {
        if (config('website-content.'.$page.'.fields.'.$field.'.type') !== 'asset') {
            return null;
        }
        $id = $this->override($page)[$field] ?? null;
        $media = $id ? MediaAsset::find($id) : null;

        return $media && (($this->isPreview() && auth()->user()?->isStaff()) || app(PublicMediaAccess::class)->allows($media)) ? $media : null;
    }

    public function brandAsset(string $key, ?string $fallback = null): ?string
    {
        return $this->asset((int) ($this->values()[$key] ?? 0), 'thumb') ?? $fallback;
    }

    public function whatsapp(): string
    {
        if (! $this->setting('whatsapp')) {
            return '';
        }

        return 'https://wa.me/'.$this->setting('whatsapp').'?text='.urlencode($this->setting('whatsapp_text') ?? '');
    }

    public function unavailableLinkAttributes(string $reason): ComponentAttributeBag
    {
        return new ComponentAttributeBag(['role' => 'link', 'aria-disabled' => 'true', 'tabindex' => '0',
            'title' => $reason, 'aria-description' => $reason, 'style' => 'cursor: not-allowed;']);
    }

    public function internalLinkAttributes(string $path): ComponentAttributeBag
    {
        $legal = ['/privacy-policy' => 'privacy', '/terms-and-conditions' => 'terms', '/cookie-policy' => 'cookies'];
        if (! in_array($path, self::PATHS, true) || (isset($legal[$path]) && ! $this->revision($legal[$path]))) {
            return $this->unavailableLinkAttributes('This page is not published yet; its destination is currently unavailable.');
        }

        return new ComponentAttributeBag(['href' => $path]);
    }

    public function whatsappLinkAttributes(): ComponentAttributeBag
    {
        $url = $this->whatsapp();

        return $url !== '' ? new ComponentAttributeBag(['href' => $url])
            : $this->unavailableLinkAttributes('WhatsApp is currently unavailable; please use the Contact enquiry page.');
    }

    public function socials(): array
    {
        $links = [];
        foreach (['instagram', 'facebook', 'tiktok', 'youtube', 'pinterest', 'vimeo'] as $platform) {
            $values = $this->values();
            if (! empty($values[$platform.'_enabled']) && ! empty($values[$platform.'_url'])) {
                $links[$platform] = $values[$platform.'_url'];
            }
        }

        return $links;
    }

    public function legalPages(): array
    {
        return array_filter($this->pages(), fn ($page) => config('website-content.'.$page->key.'.legal') && $this->revision($page->key));
    }

    public function analytics(): ?array
    {
        if (request()->is('admin', 'admin/*')) {
            return null;
        }
        $v = $this->values();
        if (empty($v['analytics_enabled']) || ! $this->revision('privacy') || ! $this->revision('cookies') || $this->isPreview()) {
            return null;
        }
        $ids = array_intersect_key($v, array_flip(['ga4_id', 'gtm_id']));
        if (empty($ids['ga4_id']) && empty($ids['gtm_id'])) {
            return null;
        }

        return [...$ids, 'signature' => hash('sha256', json_encode($ids).$this->revision('privacy')->id.':'.$this->revision('cookies')->id)];
    }

    public function seo(string $field, ?string $specific = null): ?string
    {
        $page = $this->currentPage();
        $override = $page ? ($this->override($page)[$field] ?? null) : null;

        return $override ?: ($specific ?: $this->setting($field));
    }

    public function socialImage(?string $specific = null): ?string
    {
        $page = $this->currentPage();
        $id = $page ? ($this->override($page)['social_image_id'] ?? null) : null;

        return $this->asset($id ? $id : null, 'large') ?? $specific ?? $this->asset((int) ($this->values()['seo_image_id'] ?? 0), 'large');
    }
}
