<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(string $action, ?Model $subject = null, array $changes = []): void
    {
        static::create(['actor_id' => auth()->id(), 'action' => $action, 'subject_type' => $subject ? class_basename($subject) : null, 'subject_id' => $subject?->getKey(), 'changes' => $changes]);
    }
}
