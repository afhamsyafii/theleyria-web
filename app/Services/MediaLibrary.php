<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\MediaAsset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaLibrary
{
    public function upload(array $files): array
    {
        $keys = [];
        $assets = [];
        try {
            // Process first, then atomically register the whole upload batch.
            foreach ($files as $file) {
                $key = (string) Str::uuid();
                $keys[] = $key;
                $processed = app(MediaProcessor::class)->process($file, $key);
                $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                $name = mb_substr(preg_replace('/[\x00-\x1F\x7F]/', '', $name), 0, 200);
                $assets[] = [...$processed, 'storage_key' => $key, 'original_name' => $name, 'title' => pathinfo($name, PATHINFO_FILENAME),
                    'byte_size' => $file->getSize(), 'sha256' => hash_file('sha256', $file->getRealPath()), 'uploaded_by' => auth()->id()];
            }

            return DB::transaction(function () use ($assets) {
                return array_map(function ($data) {
                    $asset = MediaAsset::create($data);
                    AuditEvent::record('media.uploaded', $asset);

                    return $asset;
                }, $assets);
            });
        } catch (\Throwable $error) {
            foreach ($keys as $key) {
                try {
                    Storage::disk('media')->deleteDirectory($key);
                } catch (\Throwable) {
                    Log::warning('Media upload cleanup needs operator attention', ['storage_key' => $key]);
                }
            }
            throw $error;
        }
    }

    public function lock(int $id): MediaAsset
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('media_assets')->where('id', $id)->update(['id' => DB::raw('id')]);
        }

        return MediaAsset::lockForUpdate()->findOrFail($id);
    }

    // Future CMS modules must use these methods in their own content transaction.
    // Actual owner-table foreign keys arrive with the corresponding CMS migrations.
    public function reference(int $id, string $type, int $ownerId, string $slot): void
    {
        if (! in_array($type, ['portfolio', 'story', 'page', 'service', 'package', 'testimonial', 'journal', 'site_setting', 'page_revision'], true) || $ownerId < 1 || ! preg_match('/^[a-z0-9_-]{1,80}$/', $slot)) {
            throw new \InvalidArgumentException('Invalid media reference');
        }
        DB::transaction(function () use ($id, $type, $ownerId, $slot) {
            $asset = $this->lock($id);
            $asset->references()->firstOrCreate(['owner_type' => $type, 'owner_id' => $ownerId, 'slot' => $slot]);
        });
    }

    public function unreference(int $id, string $type, int $ownerId, string $slot): void
    {
        DB::transaction(function () use ($id, $type, $ownerId, $slot) {
            $this->lock($id)->references()->where(['owner_type' => $type, 'owner_id' => $ownerId, 'slot' => $slot])->delete();
        });
    }

    public function delete(array $ids): bool
    {
        sort($ids);
        $assets = DB::transaction(function () use ($ids) {
            $assets = [];
            foreach ($ids as $id) {
                $asset = $this->lock($id);
                if ($asset->references()->exists()) {
                    throw ValidationException::withMessages(['media' => 'A selected image is still referenced by content. Remove its references first. No selected images were deleted.']);
                }
                $assets[] = $asset;
            }
            foreach ($assets as $asset) {
                $asset->delete();
                AuditEvent::record('media.deleted', $asset);
            }

            return $assets;
        });
        $complete = true;
        foreach ($assets as $asset) {
            if (! $this->purge($asset)) {
                $complete = false;
            }
        }

        return $complete;
    }

    public function purge(MediaAsset $asset): bool
    {
        if (! $asset->trashed()) {
            return false;
        }
        try {
            if (! Storage::disk('media')->deleteDirectory($asset->storage_key)) {
                return false;
            }

            // Retain the soft-deleted tombstone and audit history after erasure.
            return true;
        } catch (\Throwable) {
            Log::warning('Media deletion cleanup pending', ['media_id' => $asset->id]);

            return false;
        }
    }
}
