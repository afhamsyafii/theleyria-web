<?php

namespace App\Services;

use App\Models\Faq;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommunityPublishing
{
    public const STATUSES = ['draft', 'pending', 'approved', 'scheduled', 'published', 'archived'];

    public static function lock(string $model, int $id): Model
    {
        if (! in_array($model, [Faq::class, Testimonial::class], true)) {
            throw new \InvalidArgumentException('Unknown content model');
        }
        $table = (new $model)->getTable();
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table($table)->where('id', $id)->update(['version' => DB::raw('version')]);
        }

        return $model::lockForUpdate()->findOrFail($id);
    }

    public static function checkVersion(Model $model, int $version): void
    {
        if ($model->exists && $model->version !== $version) {
            self::fail('version', 'This content changed in another session. Reload before saving.');
        }
    }

    public static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
