@props(['category', 'routeBase'=>'admin.portfolio.categories', 'routeParameters'=>[]])
<form method="post" class="admin-form" action="{{ $category->exists ? route($routeBase.'.update',[...$routeParameters,'category'=>$category]) : route($routeBase.'.store',$routeParameters) }}">@csrf @if($category->exists) @method('put') @endif<input type="hidden" name="version" value="{{ $category->version }}">@foreach(['name'=>'Category name','slug'=>'Slug (generated if blank)','description'=>'Description','display_order'=>'Display order'] as $field=>$label)<label>{{ $label }}<input name="{{ $field }}" value="{{ $category->$field }}" @required(in_array($field,['name','display_order'])) @if($field==='display_order') type="number" min="0" max="100000" @endif>
</label>@endforeach<label>Active<select name="active">
<option value="1" @selected($category->active)>Yes</option>
<option value="0" @selected(!$category->active)>No</option>
</select>
</label>
<button class="admin-button">Save category</button>
</form>
