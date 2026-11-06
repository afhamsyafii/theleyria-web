<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FaqCategory;
use App\Services\CommunityOrdering;
use App\Services\CommunityPublishing;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

abstract class CommunityContentController extends Controller
{
    protected string $model;

    protected string $kind;

    protected string $titleField;

    public function index(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:200', 'status' => ['nullable', Rule::in(CommunityPublishing::STATUSES)], 'sort' => ['nullable', Rule::in(['order', 'newest', 'title'])], 'category' => 'nullable|integer|min:1']);
        $items = ($this->model)::query()->when($request->filled('search'), function ($q) use ($data) {
            $term = '%'.$data['search'].'%';
            $q->where(function ($q) use ($term) {
                $q->where($this->titleField, 'like', $term);
                if ($this->kind === 'testimonials') {
                    $q->orWhere('client_name', 'like', $term);
                } else {
                    $q->orWhere('answer_text', 'like', $term);
                }
            });
        })->when($request->filled('status'), fn ($q) => $q->where('status', $data['status']));
        if ($this->kind === 'faqs') {
            $items->with('category')->when($request->filled('category'), fn ($q) => $q->where('category_id', $data['category']));
        }
        match ($data['sort'] ?? 'order') {
            'newest' => $items->orderByDesc('id'),'title' => $items->orderBy($this->titleField)->orderBy('id'),default => $items->orderBy('display_order')->orderBy('id')
        };
        $items = $items->paginate(20)->withQueryString();
        $records = $items->map(fn ($item) => ['id' => $item->id, 'version' => $item->version, 'title' => $item->{$this->titleField}, 'status' => $item->status, 'order' => $item->display_order, 'category' => $this->kind === 'faqs' ? $item->category?->name : null, 'edit' => route('admin.'.$this->kind.'.edit', $item), 'preview' => route('admin.'.$this->kind.'.preview', $item)]);

        return view('admin.community.index', ['kind' => $this->kind, 'items' => $items, 'records' => $records, 'canReorder' => ! $request->filled('search') && ! $request->filled('status') && ! $request->filled('category') && in_array($data['sort'] ?? 'order', ['order'], true), 'categories' => $this->kind === 'faqs' ? FaqCategory::orderBy('display_order')->get() : collect()]);
    }

    public function create()
    {
        return $this->form(new ($this->model)(['status' => 'draft', 'display_order' => 0, 'version' => 0, ...($this->kind === 'testimonials' ? ['consent_status' => 'not_recorded'] : [])]));
    }

    public function edit(int $item)
    {
        return $this->form(($this->model)::findOrFail($item));
    }

    abstract protected function form($item);

    public function order(Request $request, CommunityOrdering $ordering)
    {
        if (is_string($request->records)) {
            $request->merge(['records' => json_decode($request->records, true)]);
        }
        $data = $request->validate(['records' => 'required|array|list|min:1|max:20', 'records.*' => 'array:id,version', 'records.*.id' => 'required|integer|distinct|min:1', 'records.*.version' => 'required|integer|min:1', 'start' => 'required|integer|min:0|max:99980']);
        $ordering->save($this->kind, $data['records'], (int) $data['start']);

        return back()->with('status', 'Display order saved.');
    }
}
