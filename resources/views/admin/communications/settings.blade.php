<x-admin.layout title="Private communication settings">
<div class="communication-admin">
@include('admin.communications.nav')
<p>Super Admin routing only. These values are private and separate from public Website Settings. Provider credentials remain in the environment.</p>
<p class="admin-notice">{{ $readiness ? 'Outbound delivery is blocked by environment or transport configuration.' : 'Transport is ready for configured transactional queueing. Provider and inbox delivery have not been verified by this screen.' }}</p>
<form method="post" action="{{ route('admin.communications.settings.save') }}" class="admin-card admin-form mt-8">@csrf @method('put')<input type="hidden" name="version" value="{{ $setting->version }}">
@foreach(['sender_name'=>'Sender display name','from_address'=>'Sender email','reply_to'=>'Reply-to email','test_recipient'=>'Controlled test recipient'] as $key=>$label)<label for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" name="values[{{ $key }}]" type="{{ $key==='sender_name'?'text':'email' }}" maxlength="254" value="{{ old('values.'.$key,$setting->data[$key]??'') }}">@endforeach
<label for="staff_recipients">Studio alert recipients (one address per line, maximum five)</label><textarea id="staff_recipients" name="values[staff_recipients]" rows="4">{{ old('values.staff_recipients',implode("\n",$setting->data['staff_recipients']??[])) }}</textarea>
<label for="reminder_lead_days">Upcoming reminder lead days (Malaysia dates)</label><input type="number" min="0" max="14" id="reminder_lead_days" name="values[reminder_lead_days]" value="{{ old('values.reminder_lead_days',$setting->data['reminder_lead_days']??1) }}">
@foreach(['enabled'=>'Enable transactional email workflows','in_app'=>'Enable staff in-app notifications','acknowledgements'=>'Automatic customer enquiry acknowledgements','staff_alerts'=>'Automatic new-enquiry studio alerts','booking_confirmations'=>'Automatic real booking confirmations','booking_releases'=>'Automatic real booking releases','staff_reminders'=>'Allow opted-in assigned staff email reminders'] as $key=>$label)
<input type="hidden" name="values[{{ $key }}]" value="0"><label><input type="checkbox" name="values[{{ $key }}]" value="1" @checked(old('values.'.$key,$setting->data[$key]??false))> {{ $label }}</label>
@endforeach
<p>Enabled rules require approved active templates. The separate environment delivery fuse defaults off. Routing edits invalidate older queued snapshots; review cancelled records and prepare fresh previews where appropriate.</p>
<label><input type="checkbox" name="approved" value="1" required> I approve these private sender, recipient and transactional rules.</label><button class="admin-button">Save communication settings</button></form>
<section class="admin-card mt-8"><h2>Controlled test workflow</h2><p>Synthetic rendering uses no customer records. A saved test recipient and approved acknowledgement template are required. This action creates a preview only; queueing needs a separate explicit confirmation.</p><form method="post" action="{{ route('admin.communications.test-preview') }}">@csrf<input type="hidden" name="nonce" value="{{ (string)Illuminate\Support\Str::uuid() }}"><button class="admin-button secondary">Prepare synthetic test preview</button></form></section>
</div>
</x-admin.layout>
