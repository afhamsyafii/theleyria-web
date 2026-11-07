<x-admin.layout title="Journal Categories">
<a href="{{ route('admin.journal.index') }}">← All articles</a><p class="mt-6">Deactivating a category preserves its articles and withdraws them publicly.</p>
@foreach($categories as $category)<section class="admin-card mt-8"><h2>{{ $category->name }}</h2><p>{{ $category->articles_count }} articles</p><x-admin.portfolio-category-form :category="$category" route-base="admin.journal.categories" />
<form class="mt-6" method="post" action="{{ route('admin.journal.categories.destroy',$category) }}" onsubmit="return confirm('Delete this unused Journal category?')">
@csrf
@method('delete')
<input type="hidden" name="version" value="{{ $category->version }}"><button class="admin-button secondary">Delete category</button>
</form></section>
@endforeach
{{ $categories->links() }}
<section class="admin-card mt-8"><h2>Add category</h2><x-admin.portfolio-category-form :category="new App\Models\JournalCategory(['display_order'=>0,'version'=>0,'active'=>true])" route-base="admin.journal.categories" /></section>
</x-admin.layout>
