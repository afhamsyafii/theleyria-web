<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\BookingSetting;
use App\Models\CalendarEntry;
use App\Models\Enquiry;
use App\Models\PortfolioCollection;
use App\Models\User;
use App\Models\WeddingStory;
use App\Services\BookingManager;
use App\Services\Communications\CommunicationSettings;
use App\Services\Communications\WorkflowCommunications;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BusinessController extends Controller
{
    public function dashboard()
    {
        $counts = ['Total enquiries' => Enquiry::count(), 'New enquiries' => Enquiry::where('status', 'new')->count(),
            'Pending enquiries' => Enquiry::whereIn('status', ['contacted', 'in_discussion', 'quotation_sent'])->count(),
            'Confirmed bookings' => CalendarEntry::where('status', 'confirmed')->count(),
            'Portfolio collections' => PortfolioCollection::count(),
            'Published portfolio collections' => PortfolioCollection::visible()->count(), 'Published wedding stories' => WeddingStory::visible()->count()];

        return view('admin.dashboard', ['counts' => $counts,
            'upcoming' => CalendarEntry::with('enquiry')->where('status', 'confirmed')->whereDate('date', '>=', today('Asia/Kuala_Lumpur'))->orderBy('date')->limit(8)->get(),
            'activity' => AuditEvent::with('actor')->latest('id')->limit(10)->get()]);
    }

    private function filtered(Request $request)
    {
        $request->validate(['search' => ['nullable', 'string', 'max:200'], 'status' => ['nullable', Rule::in(Enquiry::STATUSES)]]);

        return Enquiry::query()->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($q) => $q->where('full_name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('venue', 'like', $term));
            });
    }

    public function enquiries(Request $request)
    {
        return view('admin.enquiries', ['enquiries' => $this->filtered($request)->with('assignee')->latest()->paginate(20)->withQueryString()]);
    }

    public function enquiry(Enquiry $enquiry)
    {
        return view('admin.enquiry', ['enquiry' => $enquiry->load(['notes.author', 'booking']),
            'staff' => User::where(fn ($q) => $q->where(fn ($q) => $q->whereIn('admin_role', ['super-admin', 'admin'])->where('is_active', true)->where('password_setup_required', false))->orWhere('id', $enquiry->assigned_to))->orderBy('name')->get(),
            'activity' => AuditEvent::with('actor')->where('subject_type', 'Enquiry')->where('subject_id', $enquiry->id)->latest('id')->get()]);
    }

    public function updateEnquiry(Request $request, Enquiry $enquiry)
    {
        $data = $request->validate(['status' => ['required', Rule::in(Enquiry::STATUSES)],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'follow_up_date' => ['nullable', 'date_format:Y-m-d'], 'note' => ['nullable', 'string', 'max:5000']]);
        DB::transaction(function () use ($data, $enquiry) {
            BookingSetting::lockCurrent();
            $enquiry = Enquiry::lockForUpdate()->findOrFail($enquiry->id);
            $confirmed = $enquiry->booking()->where('status', 'confirmed')->exists();
            if (($data['status'] === 'confirmed') !== $confirmed) {
                throw ValidationException::withMessages(['status' => 'Confirm or release this booking through the calendar first.']);
            }
            if (! empty($data['assigned_to']) && (int) $data['assigned_to'] !== (int) $enquiry->assigned_to && ! User::find($data['assigned_to'])?->managesBusiness()) {
                throw ValidationException::withMessages(['assigned_to' => 'Choose an active, password-ready Admin or Super Admin.']);
            }
            $before = $enquiry->only(['status', 'assigned_to', 'follow_up_date']);
            $enquiry->update(collect($data)->except('note')->all());
            if (! empty($data['note'])) {
                $enquiry->notes()->create(['author_id' => auth()->id(), 'body' => $data['note']]);
            }
            app(WorkflowCommunications::class)->assigned($enquiry, $before);
            AuditEvent::record('enquiry.updated', $enquiry, ['before' => $before, 'after' => $enquiry->only(['status', 'assigned_to', 'follow_up_date']), 'note_added' => ! empty($data['note'])]);
        });

        return back()->with('status', 'Enquiry updated.');
    }

    public function export(Request $request)
    {
        $query = $this->filtered($request)->orderBy('id');
        AuditEvent::record('enquiries.exported', null, ['search_used' => $request->filled('search'), 'status' => $request->input('status')]);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Name', 'Email', 'Phone', 'Event date', 'Venue', 'Service', 'Status', 'Follow-up'], ',', '"', '');
            foreach ($query->cursor() as $enquiry) {
                $row = [$enquiry->id, $enquiry->full_name, $enquiry->email, $enquiry->phone, $enquiry->event_date->format('Y-m-d'), $enquiry->venue, $enquiry->service, $enquiry->status, $enquiry->follow_up_date?->format('Y-m-d') ?? ''];
                // Neutralise spreadsheet formulas, including leading whitespace/control characters.
                $row = array_map(fn ($v) => preg_match('/^[\s\x00-\x1F]*[=+@-]/u', (string) $v) ? "'".$v : $v, $row);
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, 'theleyria-enquiries.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public function calendar(Request $request)
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = CarbonImmutable::createFromFormat('!Y-m', $request->input('month', now('Asia/Kuala_Lumpur')->format('Y-m')));

        return view('admin.calendar', ['month' => $month,
            'entries' => CalendarEntry::with('enquiry')->whereBetween('date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])->get()->keyBy(fn ($e) => $e->date->format('Y-m-d')),
            'capacity' => BookingSetting::findOrFail(1)->annual_capacity,
            'confirmed' => CalendarEntry::where('status', 'confirmed')->whereYear('date', $month->year)->count()]);
    }

    public function bookingForm(Request $request, ?CalendarEntry $entry = null)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        return view('admin.booking', ['entry' => $entry ?? new CalendarEntry(['date' => $request->input('date', today('Asia/Kuala_Lumpur')->format('Y-m-d')), 'status' => 'available'])]);
    }

    public function saveBooking(Request $request, BookingManager $manager, ?CalendarEntry $entry = null)
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'status' => ['required', Rule::in(CalendarEntry::STATUSES)],
            'enquiry_id' => ['nullable', 'integer', 'exists:enquiries,id', 'required_if:status,confirmed'], 'notes' => ['nullable', 'string', 'max:5000']]);
        $entry = $manager->save($data, $entry?->id);

        return to_route('admin.calendar', ['month' => $entry->date->format('Y-m')])->with('status', app(CommunicationSettings::class)->values()['enabled'] ? 'Calendar saved. Review Communications for any configured notification workflow; this is not inbox confirmation.' : 'Calendar saved. No customer email was sent.');
    }

    public function capacity(Request $request)
    {
        Gate::authorize('manage-capacity');
        $data = $request->validate(['annual_capacity' => ['required', 'integer', 'min:1', 'max:1000']]);
        DB::transaction(function () use ($data) {
            $setting = BookingSetting::lockCurrent();
            $max = CalendarEntry::where('status', 'confirmed')->get()->groupBy(fn ($entry) => $entry->date->year)->map->count()->max() ?? 0;
            if ($data['annual_capacity'] < $max) {
                throw ValidationException::withMessages(['annual_capacity' => 'Capacity cannot be lower than an existing year’s confirmed bookings.']);
            }
            $before = $setting->annual_capacity;
            $setting->update($data);
            AuditEvent::record('capacity.updated', $setting, ['before' => $before, 'after' => $setting->annual_capacity]);
        });

        return back()->with('status', 'Annual capacity updated.');
    }
}
