<?php

namespace App\Http\Controllers;

use App\Models\CommunicationDelivery;
use App\Services\OfferingEnquiries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[+0-9() .-]{6,40}$/'],
            'partner_name' => ['nullable', 'string', 'max:255'],
            'event_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'event_type' => ['required', Rule::in(['Wedding', 'Solemnisation / Nikah', 'Reception', 'Other'])],
            'venue' => ['required', 'string', 'max:255'],
            'service' => ['required', Rule::in(['Wedding Photography', 'Wedding Films', 'Photography & Film', 'Please advise'])],
            'service_id' => ['nullable', 'integer'],
            'package_id' => ['nullable', 'integer'],
            'preferred_package' => ['nullable', 'string', 'max:255'],
            'budget' => ['nullable', 'string', 'max:255'],
            'referral' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'privacy_consent' => ['accepted'],
            'website' => ['prohibited'],
        ]);
        unset($data['privacy_consent'], $data['website']);
        $enquiry = app(OfferingEnquiries::class)->create($data);
        $acknowledgement = CommunicationDelivery::where('enquiry_id', $enquiry->id)->where('kind', 'enquiry_ack')->exists();

        return to_route('contact')->with(['enquiry_received' => true, 'acknowledgement_requested' => $acknowledgement]);
    }
}
