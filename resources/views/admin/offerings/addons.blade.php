<x-admin.layout title="Package Add-ons">
<p>Reusable optional additions are reviewed by an Admin. Currency amounts are independent; no final quote or total is calculated. Deactivate to hide an assigned add-on.</p>
<form class="admin-filters" method="get"><label>Search add-ons<input name="search" value="{{ request('search') }}" maxlength="200"></label><label>Status<select name="active"><option value="">All add-ons</option><option value="1" @selected(request('active')==='1')>Active</option><option value="0" @selected(request('active')==='0')>Inactive</option></select></label><button class="admin-button">Filter add-ons</button></form>
@foreach($addons as $addon)
<section class="admin-card mt-8"><h2>{{ $addon->name }}</h2><x-admin.addon-form :addon="$addon" />
<form class="mt-6" method="post" action="{{ route('admin.addons.destroy',$addon) }}" onsubmit="return confirm('Delete this unassigned add-on?')">
@csrf @method('delete')<input name="version" type="hidden" value="{{ $addon->version }}"><button class="admin-button secondary">Delete add-on</button></form>
</section>
@endforeach
{{ $addons->links() }}
<section class="admin-card mt-8"><h2>Add optional addition</h2><x-admin.addon-form :addon="new App\Models\PackageAddon(['currency'=>'MYR','version'=>0,'display_order'=>0])" /></section>
</x-admin.layout>
