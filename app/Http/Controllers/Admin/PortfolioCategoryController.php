<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\PortfolioCategory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PortfolioCategoryController extends Controller
{
    public function index()
    {
        return view('admin.portfolio.categories', ['categories' => PortfolioCategory::withCount('collections')->orderBy('display_order')->paginate(30)]);
    }

    public function store(Request $request)
    {
        return $this->save($request);
    }

    public function update(Request $request, PortfolioCategory $category)
    {
        return $this->save($request, $category);
    }

    private function save(Request $request, ?PortfolioCategory $category = null)
    {
        if (! $request->filled('slug') && is_string($request->input('name'))) {
            $request->merge(['slug' => Str::slug($request->input('name', ''))]);
        }
        $data = $request->validate(['name' => 'required|string|max:255', 'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('portfolio_categories')->ignore($category?->id)], 'description' => 'nullable|string|max:2000', 'display_order' => 'required|integer|min:0|max:100000', 'active' => 'required|boolean', 'version' => 'required|integer|min:0']);
        $this->transaction(function () use ($category, $data) {
            if ($category) {
                if (DB::connection()->getDriverName() === 'sqlite') {
                    DB::table('portfolio_categories')->where('id', $category->id)->update(['version' => DB::raw('version')]);
                }
                $category = PortfolioCategory::lockForUpdate()->findOrFail($category->id);
                if ($category->version !== (int) $data['version']) {
                    throw ValidationException::withMessages(['version' => 'Category changed. Reload before saving.']);
                }
            } else {
                $category = new PortfolioCategory;
            }
            $data['version'] = $category->exists ? $category->version + 1 : 1;
            $category->fill($data)->save();
            AuditEvent::record('portfolio.category_saved', $category, ['active' => $category->active, 'version' => $category->version]);
        }, 3);

        return back()->with('status', 'Category saved.');
    }

    public function destroy(Request $request, PortfolioCategory $category)
    {
        $request->validate(['version' => 'required|integer|min:1']);
        $this->transaction(function () use ($request, $category) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                DB::table('portfolio_categories')->where('id', $category->id)->update(['version' => DB::raw('version')]);
            }
            $category = PortfolioCategory::lockForUpdate()->findOrFail($category->id);
            if ($category->version !== (int) $request->version || $category->collections()->exists()) {
                throw ValidationException::withMessages(['category' => 'Category is in use or has changed. Reassign its collections and reload first.']);
            }
            AuditEvent::record('portfolio.category_deleted', $category);
            $category->delete();
        }, 3);

        return back()->with('status', 'Category deleted.');
    }

    private function transaction(\Closure $callback, int $attempts = 3): mixed
    {
        try {
            return DB::transaction($callback, $attempts);
        } catch (QueryException $e) {
            if (in_array($e->getCode(), ['23000', '23505', '23503'])) {
                throw ValidationException::withMessages(['category' => 'A conflicting or in-use category was saved. Reload and review.']);
            }
            throw $e;
        }
    }
}
