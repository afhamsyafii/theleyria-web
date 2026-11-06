<x-admin.layout title="Wedding Story categories">
<a href="{{ route('admin.stories.index') }}">← Wedding Stories</a>
<p class="mt-4">Only active categories containing visible stories appear in public filters. Deactivating a category withdraws its stories and derivatives from public access.</p>@foreach($categories as $category)<section class="admin-card mt-8">
<h2>{{ $category->name }}</h2>
<x-admin.portfolio-category-form route-base="admin.stories.categories" :category="$category" />
<form class="mt-4" method="post" action="{{ route('admin.stories.categories.destroy',$category) }}" onsubmit="return confirm('Delete this category? Categories in use cannot be deleted.')">@csrf @method('delete')<input type="hidden" name="version" value="{{ $category->version }}">
<button class="admin-button secondary">Delete category</button>
</form>
</section>@endforeach {{ $categories->links() }}<section class="admin-card mt-8">
<h2>Add category</h2>
<x-admin.portfolio-category-form route-base="admin.stories.categories" :category="new App\Models\WeddingStoryCategory(['version'=>0,'active'=>true,'display_order'=>0])" />
</section>
</x-admin.layout>
