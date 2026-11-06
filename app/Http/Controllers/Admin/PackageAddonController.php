<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\PackageAddon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PackageAddonController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:200', 'active' => ['nullable', Rule::in(['0', '1'])]]);
        $addons = PackageAddon::when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$data['search'].'%'))->when($request->filled('active'), fn ($q) => $q->where('active', $data['active']))->orderBy('display_order')->paginate(20)->withQueryString();

        return view('admin.offerings.addons', compact('addons'));
    }

    public function store(Request $request)
    {
        return $this->save($request);
    }

    public function update(Request $request, int $addon)
    {
        return $this->save($request, $addon);
    }

    private function save(Request $request, ?int $id = null)
    {
        $request->merge(['form_addon_id' => (string) ($id ?? 'new'), 'active' => $request->boolean('active'), 'show_price' => $request->boolean('show_price')]);
        $data = $request->validate(['name' => 'required|string|max:255', 'description' => 'nullable|string|max:4000', 'price' => ['nullable', 'string', 'regex:/^\d{1,8}(?:\.\d{1,2})?$/D', 'required_if:show_price,true'], 'currency' => ['required', Rule::in(['MYR', 'SGD'])], 'show_price' => 'boolean', 'active' => 'boolean', 'display_order' => 'required|integer|min:0|max:100000', 'version' => 'required|integer|min:0']);
        $this->transaction(function () use ($data, $id) {
            $addon = $id ? $this->lock($id) : new PackageAddon;
            if ($id && $addon->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => 'Add-on changed. Reload before saving.']);
            }
            $addon->fill([...$data, 'price' => $data['price'] ?? null, 'version' => $addon->exists ? $addon->version + 1 : 1])->save();
            AuditEvent::record('offering.addon_saved', $addon, ['active' => $addon->active, 'version' => $addon->version]);
        });

        return back()->with('status', 'Add-on saved.');
    }

    private function lock(int $id): PackageAddon
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('package_addons')->where('id', $id)->update(['version' => DB::raw('version')]);
        }

        return PackageAddon::lockForUpdate()->findOrFail($id);
    }

    public function destroy(Request $request, int $addon)
    {
        $data = $request->validate(['version' => 'required|integer|min:1']);
        $this->transaction(function () use ($addon, $data) {
            $item = $this->lock($addon);
            if ($item->version !== (int) $data['version'] || $item->packages()->exists()) {
                throw ValidationException::withMessages(['addon' => 'Add-on changed or is assigned. Remove it from packages or deactivate it.']);
            }
            AuditEvent::record('offering.addon_deleted', $item);
            $item->delete();
        });

        return back()->with('status', 'Add-on deleted.');
    }

    private function transaction(\Closure $callback): void
    {
        try {
            DB::transaction($callback, 3);
        } catch (QueryException $error) {
            if (in_array($error->getCode(), ['23000', '23503', '23505'])) {
                throw ValidationException::withMessages(['addon' => 'A conflicting or in-use add-on was saved. Reload and review.']);
            }
            throw $error;
        }
    }
}
