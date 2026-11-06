<x-admin.layout :title="ucfirst($kind).' Categories'">
<a href="{{ route('admin.offerings.index',$kind) }}">← All {{ $kind }}s</a>
<p class="mt-6">Disabling a category preserves its content and withdraws it publicly.</p>
@foreach($categories as $category)
<section class="admin-card mt-8"><h2>{{ $category->name }}</h2><p>{{ $category->offerings_count }} {{ $kind }}s</p>
<x-admin.portfolio-category-form :category="$category" route-base="admin.offering-categories" :route-parameters="['kind'=>$kind]" />
<form class="mt-6" method="post" action="{{ route('admin.offering-categories.destroy',[$kind,$category]) }}" onsubmit="return confirm('Delete this unused category?')">
@csrf @method('delete')<input type="hidden" name="version" value="{{ $category->version }}"><button class="admin-button secondary">Delete category</button></form>
</section>
@endforeach
{{ $categories->links() }}
<section class="admin-card mt-8"><h2>Add category</h2><x-admin.portfolio-category-form :category="new App\Models\OfferingCategory(['display_order'=>0,'active'=>true,'version'=>0])" route-base="admin.offering-categories" :route-parameters="['kind'=>$kind]" /></section>
</x-admin.layout>
