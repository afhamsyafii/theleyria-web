<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplateRevision extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['schema_version' => 'integer', 'approved_at' => 'datetime'];

    protected $hidden = ['body', 'created_by', 'approved_by'];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function template()
    {
        return $this->belongsTo(EmailTemplate::class, 'email_template_id');
    }

    protected static function booted(): void
    {
        static::updating(function ($r) {
            if ($r->isDirty(['email_template_id', 'number', 'schema_version', 'subject', 'body', 'created_by'])) {
                throw new \LogicException('Template revisions are immutable.');
            }
        });
        static::deleting(fn () => throw new \LogicException('Keep template revision history.'));
    }
}
