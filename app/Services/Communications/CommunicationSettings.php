<?php

namespace App\Services\Communications;

use App\Models\AuditEvent;
use App\Models\CommunicationSetting;
use App\Models\EmailTemplate;
use App\Services\CommunityPublishing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class CommunicationSettings
{
    public const TOGGLES = ['enabled', 'in_app', 'acknowledgements', 'staff_alerts', 'booking_confirmations', 'booking_releases', 'staff_reminders'];

    public function values(): array
    {
        return CommunicationSetting::findOrFail(1)->data;
    }

    public function save(array $values, int $version, bool $approved): void
    {
        Gate::authorize('configure-communications');
        $rules = ['values' => 'array:sender_name,from_address,reply_to,staff_recipients,test_recipient,enabled,in_app,acknowledgements,staff_alerts,booking_confirmations,booking_releases,staff_reminders,reminder_lead_days', 'values.sender_name' => 'nullable|string|max:120', 'values.from_address' => 'nullable|email:rfc|max:254', 'values.reply_to' => 'nullable|email:rfc|max:254', 'values.test_recipient' => 'nullable|email:rfc|max:254', 'values.staff_recipients' => 'sometimes|array|list|max:5', 'values.staff_recipients.*' => 'required|email:rfc|max:254|distinct', 'values.reminder_lead_days' => 'required|integer|min:0|max:14'];
        foreach (self::TOGGLES as $key) {
            $rules['values.'.$key] = 'sometimes|boolean';
        }$values = Validator::make(['values' => $values], $rules)->validate()['values'];
        if (! $approved) {
            CommunityPublishing::fail('approved', 'Approve routing and transactional rules explicitly.');
        }
        $values['reminder_lead_days'] = (int) $values['reminder_lead_days'];
        foreach (['from_address', 'reply_to', 'test_recipient'] as $key) {
            if (! empty($values[$key])) {
                $values[$key] = TemplateRenderer::address($values[$key]);
            }
        }foreach ($values['staff_recipients'] ?? [] as $email) {
            TemplateRenderer::address($email);
        }if (preg_match('/[\r\n\x00-\x1F<>]/', $values['sender_name'] ?? '')) {
            CommunityPublishing::fail('sender_name', 'Use a safe single-line sender name.');
        }foreach (self::TOGGLES as $key) {
            $values[$key] = (bool) ($values[$key] ?? false);
        }
        if ($values['enabled']) {
            if (empty($values['from_address']) || empty($values['sender_name'])) {
                CommunityPublishing::fail('from_address', 'Enabled email requires an approved sender name and address.');
            }foreach (['acknowledgements' => 'enquiry_ack', 'staff_alerts' => 'new_enquiry', 'booking_confirmations' => 'booking_confirmation', 'booking_releases' => 'booking_release', 'staff_reminders' => 'staff_reminder'] as $flag => $key) {
                if ($values[$flag] && ! EmailTemplate::where('key', $key)->where('enabled', true)->whereHas('publishedRevision', fn ($q) => $q->whereNotNull('approved_at')->where('schema_version', 1))->exists()) {
                    CommunityPublishing::fail('templates', 'Approve and activate the selected rule template first.');
                }
            }if ($values['staff_alerts'] && empty($values['staff_recipients'])) {
                CommunityPublishing::fail('staff_recipients', 'Configure at least one staff alert recipient.');
            }
        }
        DB::transaction(function () use ($values, $version) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                DB::table('communication_settings')->where('id', 1)->update(['version' => DB::raw('version')]);
            }$s = CommunicationSetting::lockForUpdate()->findOrFail(1);
            CommunityPublishing::checkVersion($s, $version);
            $s->data = $values;
            $s->version++;
            $s->updated_by = auth()->id();
            $s->save();
            AuditEvent::record('communications.settings_updated', $s, ['keys' => array_keys($values), 'version' => $s->version]);
        }, 3);
    }
}
