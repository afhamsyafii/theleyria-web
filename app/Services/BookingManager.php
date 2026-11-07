<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\BookingSetting;
use App\Models\CalendarEntry;
use App\Models\Enquiry;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingManager
{
    // All calendar mutations take the same singleton lock, including capacity changes.
    // SQLite serialises writers; the unique date constraint remains the final safety net.
    public function save(array $data, ?int $id = null): CalendarEntry
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $settings = BookingSetting::lockCurrent();
                $entry = $id ? CalendarEntry::lockForUpdate()->findOrFail($id) : new CalendarEntry;
                $before = $entry->exists ? $entry->only(['date', 'status', 'enquiry_id']) : [];
                if (CalendarEntry::whereDate('date', $data['date'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists()) {
                    throw ValidationException::withMessages(['date' => 'This date already has an entry. Edit that entry instead.']);
                }
                $enquiry = ! empty($data['enquiry_id']) ? Enquiry::lockForUpdate()->findOrFail($data['enquiry_id']) : null;
                if ($enquiry && CalendarEntry::where('enquiry_id', $enquiry->id)->when($id, fn ($q) => $q->where('id', '!=', $id))->exists()) {
                    throw ValidationException::withMessages(['enquiry_id' => 'This enquiry already has a calendar entry.']);
                }
                if ($enquiry && $enquiry->event_date->format('Y-m-d') !== $data['date']) {
                    throw ValidationException::withMessages(['enquiry_id' => 'The calendar date must match the enquiry event date.']);
                }
                if ($data['status'] === 'confirmed') {
                    if (! $enquiry) {
                        throw ValidationException::withMessages(['enquiry_id' => 'Select an enquiry before confirming a booking.']);
                    }
                    $count = CalendarEntry::where('status', 'confirmed')->whereYear('date', substr($data['date'], 0, 4))->when($id, fn ($q) => $q->where('id', '!=', $id))->count();
                    if ($count >= $settings->annual_capacity) {
                        throw ValidationException::withMessages(['date' => 'The annual confirmed wedding capacity has been reached.']);
                    }
                }
                if ($entry->enquiry_id && ($entry->enquiry_id != ($data['enquiry_id'] ?? null) || $data['status'] !== 'confirmed')) {
                    $old = Enquiry::lockForUpdate()->find($entry->enquiry_id);
                    if ($old?->status === 'confirmed') {
                        $old->update(['status' => 'contacted']);
                        AuditEvent::record('enquiry.booking_released', $old);
                    }
                }
                $entry->fill($data)->save();
                if ($enquiry && $data['status'] === 'confirmed') {
                    $enquiry->update(['status' => 'confirmed']);
                    AuditEvent::record('enquiry.booking_confirmed', $enquiry);
                }
                AuditEvent::record($id ? 'calendar.updated' : 'calendar.created', $entry, ['before' => $before, 'after' => $entry->only(['date', 'status', 'enquiry_id'])]);

                app(Communications\WorkflowCommunications::class)->booking($entry, $before);

                return $entry;
            }, 3);
        } catch (QueryException $e) {
            if (in_array($e->getCode(), ['23000', '23505'])) {
                throw ValidationException::withMessages(['date' => 'A conflicting date or enquiry was saved. Reload and review the calendar.']);
            }
            throw $e;
        }
    }
}
