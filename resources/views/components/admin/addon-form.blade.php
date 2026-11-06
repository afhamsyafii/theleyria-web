@props(['addon'])
@php($restore=(string)old('form_addon_id')===(string)($addon->id??'new'))
<form method="post" class="admin-form" action="{{ $addon->exists?route('admin.addons.update',$addon):route('admin.addons.store') }}" x-data="{dirty:false}" @input="dirty=true" @submit="dirty=false" @beforeunload.window="if(dirty){$event.preventDefault();$event.returnValue='';}">
@csrf
@if($addon->exists) @method('put') @endif
<input name="version" type="hidden" value="{{ $restore && is_scalar(old('version'))?old('version'):$addon->version }}">
@foreach(['name'=>'Add-on name','description'=>'Description','price'=>'Optional price','display_order'=>'Display order'] as $field=>$label)
<label>{{ $label }}
@if($field==='description')<textarea name="{{ $field }}" rows="3" maxlength="4000">{{ $restore && is_scalar(old($field))?old($field):$addon->$field }}</textarea>
@else<input name="{{ $field }}" value="{{ $restore && is_scalar(old($field))?old($field):$addon->$field }}" @required(in_array($field,['name','display_order'])) @if($field==='price') inputmode="decimal" @elseif($field==='display_order') type="number" min="0" max="100000" @endif>
@endif</label>
@endforeach
<label for="addon-{{ $addon->id??'new' }}-currency">Currency</label><select id="addon-{{ $addon->id??'new' }}-currency" name="currency">
@foreach(['MYR','SGD'] as $currency)<option @selected(($restore?old('currency'):$addon->currency)===$currency)>{{ $currency }}</option>
@endforeach</select>
<label class="portfolio-check"><input name="show_price" type="checkbox" value="1" @checked($restore?old('show_price'):$addon->show_price)>Show add-on price</label>
<label class="portfolio-check"><input name="active" type="checkbox" value="1" @checked($restore?old('active'):$addon->active)>Active (approved for public display on assigned packages)</label>
<button class="admin-button">Save add-on</button>
</form>
