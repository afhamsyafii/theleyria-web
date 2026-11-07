<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunicationDelivery extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['payload' => 'encrypted:array', 'guard' => 'array', 'version' => 'integer', 'attempts' => 'integer', 'simulation' => 'boolean', 'confirmed_at' => 'datetime', 'next_attempt_at' => 'datetime', 'attempted_at' => 'datetime', 'accepted_at' => 'datetime', 'expires_at' => 'datetime'];

    protected $hidden = ['payload', 'recipient_hash', 'claim_token'];

    protected static function booted(): void
    {
        static::updating(function (self $delivery) {
            foreach (['payload', 'guard', 'recipient_hash', 'recipient_mask', 'kind', 'idempotency_key', 'communication_event_id', 'email_template_revision_id', 'enquiry_id'] as $field) {
                if ($delivery->isDirty($field)) {
                    throw new \LogicException('Reviewed communication snapshots are immutable.');
                }
            }
        });
    }

    public function event()
    {
        return $this->belongsTo(CommunicationEvent::class, 'communication_event_id');
    }

    public function revision()
    {
        return $this->belongsTo(EmailTemplateRevision::class, 'email_template_revision_id');
    }

    public function attemptHistory()
    {
        return $this->hasMany(CommunicationAttempt::class)->orderByDesc('number');
    }

    public function enquiry()
    {
        return $this->belongsTo(Enquiry::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
