<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\OfferingCategory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OfferingCategoryController extends Controller
{
    public function index(string $kind)
    {
        return view('admin.offerings.categories', ['kind' => $kind, 'categories' => OfferingCategory::where('kind', $kind)->withCount('offerings')->orderBy('display_order')->paginate(20)]);
    }

    public function store(Request $request, string $kind)
    {
        return $this->save($request, $kind);
    }

    public function update(Request $request, string $kind, int $category)
    {
        return $this->save($request, $kind, $category);
    }

    private function save(Request $request, string $kind, ?int $id = null)
    {
        if (! $request->filled('slug') && is_string($request->name)) {
            $request->merge(['slug' => Str::slug($request->name)]);
        }
        $data = $request->validate(['name' => 'required|string|max:255', 'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('offering_categories')->where('kind', $kind)->ignore($id)], 'description' => 'nullable|string|max:2000', 'display_order' => 'required|integer|min:0|max:100000', 'active' => 'required|boolean', 'version' => 'required|integer|min:0']);
        try {
            DB::transaction(function () use ($kind, $id, $data) {
                $category = $id ? $this->lock($kind, $id) : new OfferingCategory(['kind' => $kind]);
                if ($id && $category->version !== (int) $data['version']) {
                    throw ValidationException::withMessages(['version' => 'Category changed. Reload before saving.']);
                }
                $category->fill([...$data, 'version' => $category->exists ? $category->version + 1 : 1])->save();
                AuditEvent::record('offering.category_saved', $category, ['kind' => $kind, 'active' => $category->active]);
            }, 3);
        } catch (QueryException $e) {
            if (in_array($e->getCode(), ['23000', '23505', '23503'])) {
                throw ValidationException::withMessages(['category' => 'Category is conflicting or in use. Reload and review.']);
            }
            throw $e;
        }

        return back()->with('status', 'Category saved.');
    }

    private function lock(string $kind, int $id): OfferingCategory
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('offering_categories')->where('id', $id)->update(['version' => DB::raw('version')]);
        }

        return OfferingCategory::where('kind', $kind)->lockForUpdate()->findOrFail($id);
    }

    public function destroy(Request $request, string $kind, int $category)
    {
        $data = $request->validate(['version' => 'required|integer|min:1']);
        $this->transaction(function () use ($data, $kind, $category) {
            $item = $this->lock($kind, $category);
            if ($item->version !== (int) $data['version'] || $item->offerings()->exists()) {
                throw ValidationException::withMessages(['category' => 'Category changed or is in use. Reassign content and reload first.']);
            }
            AuditEvent::record('offering.category_deleted', $item);
            $item->delete();
        });

        return back()->with('status', 'Category deleted.');
    }

    private function transaction(\Closure $callback): void
    {
        try {
            DB::transaction($callback, 3);
        } catch (QueryException $error) {
            if (in_array($error->getCode(), ['23000', '23503', '23505'])) {
                throw ValidationException::withMessages(['category' => 'Category is conflicting or in use. Reload and review.']);
            }
            throw $error;
        }
    }
}
