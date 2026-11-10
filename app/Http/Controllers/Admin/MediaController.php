<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\MediaAsset;
use App\Services\MediaLibrary;
use App\Services\MediaProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:200'], 'type' => ['nullable', Rule::in(['image/jpeg', 'image/png', 'image/webp'])],
            'filter' => ['nullable', Rule::in(['approved', 'needs-alt', 'unused'])], 'view' => ['nullable', Rule::in(['grid', 'list'])], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = MediaAsset::withCount('references')->with('uploader')->latest('id');
        if ($request->filled('search')) {
            $query->where(fn ($q) => $q->where('title', 'like', '%'.$data['search'].'%')->orWhere('original_name', 'like', '%'.$data['search'].'%')->orWhere('alt_text', 'like', '%'.$data['search'].'%'));
        }
        if ($request->filled('type')) {
            $query->where('mime_type', $data['type']);
        }
        if (($data['filter'] ?? '') === 'approved') {
            $query->where('client_approved', true);
        }
        if (($data['filter'] ?? '') === 'needs-alt') {
            $query->where('alt_text', '');
        }
        if (($data['filter'] ?? '') === 'unused') {
            $query->doesntHave('references');
        }
        $media = $query->paginate(24)->withQueryString();
        if ($request->expectsJson()) {
            return response()->json(['data' => $media->getCollection()->map->pickerData(),
                'pagination' => ['current_page' => $media->currentPage(), 'last_page' => $media->lastPage(), 'total' => $media->total()]]);
        }

        return view('admin.media.index', compact('media'));
    }

    public function upload(Request $request, MediaLibrary $library)
    {
        $request->validate(['images' => ['required', 'array', 'min:1', 'max:8'], 'images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:20480']]);
        try {
            $assets = $library->upload($request->file('images'));
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Private media upload failed; inspect storage and database health');
            throw ValidationException::withMessages(['images' => 'The upload could not be completed. No images from this batch were added. Please retry or contact your administrator.']);
        }
        if ($request->expectsJson()) {
            $request->session()->flash('status', count($assets).' photographs uploaded privately. Add alternative text before using them.');
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => count($assets).' photographs uploaded privately. Add alternative text before using them.', 'data' => array_map(fn ($asset) => $asset->pickerData(), $assets)], 201);
        }

        return to_route('admin.media.index')->with('status', count($assets).' photographs uploaded privately.');
    }

    public function show(MediaAsset $media)
    {
        return view('admin.media.show', ['media' => $media->load(['uploader', 'references'])]);
    }

    public function update(Request $request, MediaAsset $media, MediaLibrary $library)
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'alt_text' => ['required', 'string', 'max:500'], 'caption' => ['nullable', 'string', 'max:2000'], 'client_approved' => ['required', 'boolean']]);
        DB::transaction(function () use ($media, $data, $library) {
            $media = $library->lock($media->id);
            Gate::authorize('edit-media-metadata', $media);
            $media->update($data);
            AuditEvent::record('media.metadata_updated', $media, ['fields' => array_keys($data)]);
        });

        return back()->with('status', 'Image metadata saved.');
    }

    public function image(MediaAsset $media, string $variant)
    {
        abort_unless(array_key_exists($variant, MediaProcessor::WIDTHS), 404);
        $info = $media->variants[$variant] ?? null;
        // Neither a supplied variant nor request data can select a filesystem path.
        abort_unless($info && str_starts_with($info['path'], $media->storage_key.'/') && ! str_contains($info['path'], '..'), 404);
        abort_unless(Storage::disk('media')->exists($info['path']), 404);

        return Storage::disk('media')->response($info['path'], $variant.'.webp', ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox", 'Cache-Control' => 'no-store, private']);
    }

    public function selection(Request $request)
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:50'], 'ids.*' => ['required', 'integer', 'distinct', Rule::exists('media_assets', 'id')->whereNull('deleted_at')]]);
        $assets = MediaAsset::whereIn('id', $data['ids'])->get()->keyBy('id');
        abort_unless($assets->count() === count($data['ids']), 404);

        return response()->json(['data' => array_map(fn ($id) => $assets[$id]->pickerData(), $data['ids'])]);
    }

    public function destroy(Request $request, MediaLibrary $library)
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:50'], 'ids.*' => ['required', 'integer', 'distinct', Rule::exists('media_assets', 'id')->whereNull('deleted_at')]]);
        $complete = $library->delete($data['ids']);

        return to_route('admin.media.index')->with('status', $complete ? 'Selected images deleted. Private masters and derivatives erased.' : 'Selected images removed from the library. File cleanup is pending; ask your administrator to run media:purge.');
    }
}
