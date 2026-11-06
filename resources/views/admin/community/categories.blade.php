<x-admin.layout title="FAQ Categories">
<a href="{{ route('admin.faqs.index') }}">← All FAQs</a><p class="mt-6">Deactivating a category preserves its questions and withdraws them publicly.</p>
@foreach($categories as $category)<section class="admin-card mt-8"><h2>{{ $category->name }}</h2><p>{{ $category->faqs_count }} FAQs</p><x-admin.portfolio-category-form :category="$category" route-base="admin.faq-categories" />
<form class="mt-6" method="post" action="{{ route('admin.faq-categories.destroy',$category) }}" onsubmit="return confirm('Delete this unused FAQ category?')">
@csrf
@method('delete')
<input type="hidden" name="version" value="{{ $category->version }}"><button class="admin-button secondary">Delete category</button>
</form></section>
@endforeach
{{ $categories->links() }}
<section class="admin-card mt-8"><h2>Add category</h2><x-admin.portfolio-category-form :category="new App\Models\FaqCategory(['display_order'=>0,'version'=>0,'active'=>true])" route-base="admin.faq-categories" /></section>
</x-admin.layout>
