<?php

namespace App\Services\Communications;

use App\Models\Enquiry;
use App\Services\CommunityPublishing;
use App\Services\WebsiteSettings;

class MessageContext
{
    public function origin(): string
    {
        $origin = rtrim((string) config('app.url'), '/');
        $url = parse_url($origin);
        if (! filter_var($origin, FILTER_VALIDATE_URL) || ! in_array($url['scheme'] ?? '', ['http', 'https'], true) || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])) {
            CommunityPublishing::fail('configuration', 'Configure a trusted application URL.');
        }

return $origin;
    }

    public function forEnquiry(Enquiry $enquiry): array
    {
        $public = app(WebsiteSettings::class)->publicValues();
        $settings = app(CommunicationSettings::class)->values();
        $snapshot = $enquiry->offering_snapshot ?? [];
        $service = $snapshot['service']['name'] ?? $enquiry->service;
        $package = $snapshot['package']['name'] ?? ($enquiry->preferred_package ?? '');
        $displayed = $snapshot['package']['displayed_price'] ?? null;

        return ['customer_name' => $enquiry->full_name, 'customer_email' => $enquiry->email, 'enquiry_reference' => self::reference($enquiry->id), 'event_date' => $enquiry->event_date?->format('d F Y') ?? 'Not supplied', 'venue' => $enquiry->venue ?? '', 'customer_message' => $enquiry->message, 'selected_service' => $service, 'selected_package' => $package, 'selected_offerings' => trim($service.($package ? "\n".$package : '').($displayed ? "\n".$displayed : '')), 'studio_name' => $public['business_name'] ?? 'TheLeyria', 'studio_email' => $public['email'] ?? ($settings['reply_to'] ?? $settings['from_address'] ?? ''), 'studio_phone' => $public['phone'] ?? '', 'contact_url' => $this->origin().'/contact', 'admin_url' => $this->origin().'/admin/enquiries/'.$enquiry->id, 'follow_up_date' => $enquiry->follow_up_date?->format('d F Y') ?? 'Not scheduled'];
    }

    public function synthetic(): array
    {
        return ['customer_name' => 'Synthetic Preview Customer', 'customer_email' => 'synthetic@example.test', 'enquiry_reference' => 'TL-ENQ-PREVIEW', 'event_date' => 'Synthetic event date', 'venue' => 'Synthetic venue', 'customer_message' => 'Synthetic preview text only. No customer record is used.', 'selected_service' => 'Synthetic service', 'selected_package' => 'Synthetic collection', 'selected_offerings' => 'Synthetic selection; no actual price', 'studio_name' => 'TheLeyria', 'studio_email' => 'studio@example.test', 'studio_phone' => 'Synthetic phone', 'contact_url' => $this->origin().'/contact', 'admin_url' => $this->origin().'/admin/enquiries', 'follow_up_date' => 'Synthetic follow-up date'];
    }

    public static function reference(int $id): string
    {
        return 'TL-ENQ-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
}
