<x-site.layout title="Contact & Wedding Enquiry" description="Share your celebration with TheLeyria. Enquire about wedding photography and films in Malaysia and Singapore.">
<x-site.hero eyebrow="Begin a conversation" title="Tell us your story." intro="A date. A place. The people you want beside you. We would love to hear what you are imagining." />
<section class="editorial-wrap section-space editorial-split">
<div>
<p class="eyebrow">Kluang, Johor</p>
<h2 class="editorial-heading mt-6">Let’s make room<br>for <em>your memories.</em>
</h2>
<p class="editorial-copy mt-6">Serving celebrations across Malaysia and Singapore. Share the details you know, and tell us where you would like some guidance.</p>
<p class="editorial-copy mt-6">An enquiry does not reserve your date or confirm a booking. Availability and all terms are verified personally.</p>
<details class="mt-8 editorial-copy" id="enquiry-privacy">
<summary class="cursor-pointer underline">How your enquiry information is used</summary>
<p class="mt-4">We store the details you submit so the studio can assess and respond to your enquiry. Please share only information needed to discuss your celebration, and avoid sensitive personal details. This notice covers this enquiry form; the full studio privacy policy is awaiting owner approval.</p>
</details>
</div>
<div>
@if(session('enquiry_received'))<div role="status" class="border border-border bg-sand p-8 mb-10">
<h2 class="text-3xl">Your enquiry has been received.</h2>
<p class="mt-4">Your details are saved for studio review. Your date is not yet reserved. No confirmation email has been sent.</p>
</div>@endif
@if($errors->any())<div role="alert" tabindex="-1" id="form-errors" class="border border-red-700 p-6 mb-8">
<h2 class="text-2xl">Please check your enquiry</h2>
<ul class="mt-4 list-disc pl-5">@foreach($errors->messages() as $field => $messages)<li>
<a class="underline" href="#{{ $field }}">{{ $messages[0] }}</a>
</li>@endforeach</ul>
</div>@endif
<form method="post" action="{{ route('contact.store') }}" class="grid gap-6 sm:grid-cols-2">@csrf
@foreach(['full_name' => ['Full name', 'text', true], 'email' => ['Email', 'email', true], 'phone' => ['Phone / WhatsApp', 'tel', true], 'partner_name' => ["Partner’s name", 'text', false], 'event_date' => ['Wedding / event date', 'date', true], 'venue' => ['Venue / location', 'text', true]] as $field => [$label, $type, $required])
<div>
<label for="{{ $field }}">{{ $label }} {{ $required ? '*' : '(optional)' }}</label>
<input class="editorial-input mt-2" id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field) }}" @required($required) @if($type === 'date') min="{{ now()->format('Y-m-d') }}" @endif maxlength="{{ $field === 'phone' ? 40 : 255 }}" autocomplete="{{ ['full_name' => 'name', 'email' => 'email', 'phone' => 'tel'][$field] ?? 'off' }}" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>@error($field)<p id="{{ $field }}-error" class="text-red-800 mt-2">{{ $message }}</p>@enderror</div>@endforeach
@foreach(['event_type' => ['Event type', ['Wedding', 'Solemnisation / Nikah', 'Reception', 'Other']], 'service' => ['Interested service', ['Wedding Photography', 'Wedding Films', 'Photography & Film', 'Please advise']]] as $field => [$label, $options])<div>
<label for="{{ $field }}">{{ $label }} *</label>
<select class="editorial-input mt-2" id="{{ $field }}" name="{{ $field }}" required @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
<option value="">Please select</option>@foreach($options as $option)<option @selected(old($field, $field === 'service' && ($selectedServiceId || $selectedPackageId) ? 'Please advise' : null) === $option)>{{ $option }}</option>@endforeach</select>@error($field)<p id="{{ $field }}-error" class="text-red-800 mt-2">{{ $message }}</p>@enderror</div>@endforeach
@foreach(['service_id'=>['Selected service',$services,$selectedServiceId],'package_id'=>['Selected package',$packages,$selectedPackageId]] as $field=>[$label,$options,$selected])
<div class="sm:col-span-2">
<label for="{{ $field }}">{{ $label }} (optional)</label>
<select class="editorial-input mt-2" id="{{ $field }}" name="{{ $field }}" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
<option value="">Please advise / no selection</option>
@foreach($options as $option)<option value="{{ $option->id }}" @selected(is_scalar(old($field,$selected)) && (string)old($field,$selected)===(string)$option->id)>{{ $option->name }}</option>@endforeach
</select>
@error($field)<p id="{{ $field }}-error" class="text-red-800 mt-2">{{ $message }}</p>@enderror
</div>
@endforeach
<p class="sm:col-span-2 text-sm">Selections identify your interest. Prices and availability require a written quotation; no total or date is confirmed here.</p>
@foreach(['preferred_package' => 'Preferred collection', 'budget' => 'Estimated budget', 'referral' => 'How did you find us?'] as $field => $label)<div>
<label for="{{ $field }}">{{ $label }} (optional)</label>
<input class="editorial-input mt-2" id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" maxlength="255" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>@error($field)<p id="{{ $field }}-error" class="text-red-800 mt-2">{{ $message }}</p>@enderror</div>@endforeach
<div class="sm:col-span-2">
<label for="message">Tell us about your celebration *</label>
<textarea id="message" name="message" rows="6" class="editorial-input mt-2" minlength="10" maxlength="5000" required @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>@error('message')<p id="message-error" class="text-red-800 mt-2">{{ $message }}</p>@enderror</div>
<div class="honeypot" aria-hidden="true">
<label for="website">Leave this blank</label>
<input id="website" name="website" tabindex="-1" autocomplete="off">
</div>
<div class="sm:col-span-2">
<label class="flex items-start gap-3">
<input id="privacy_consent" type="checkbox" name="privacy_consent" value="1" required @checked(old('privacy_consent')) @error('privacy_consent') aria-invalid="true" aria-describedby="consent-error" @enderror>
<span>I agree that TheLeyria may store these details and contact me about this enquiry, as described in the <a class="underline" href="#enquiry-privacy">enquiry privacy notice</a>. *</span>
</label>@error('privacy_consent')<p id="consent-error" class="text-red-800 mt-2">{{ $message }}</p>@enderror</div>
<button class="editorial-button sm:col-span-2" type="submit">Send your enquiry</button>
<p class="sm:col-span-2 text-sm">* Required fields. No date is reserved by submitting this form.</p>
</form>
</div>
</section>
</x-site.layout>
