@props(['item','field','label','type'=>'text','required'=>false,'max'=>null,'min'=>null,'rows'=>4])
@php
$value=old($field,$item->$field);
if($type==='date' && $value instanceof DateTimeInterface) $value=$value->format('Y-m-d');
if($type==='datetime-local') {
    try { $value=$value?Carbon\Carbon::parse($value,'Asia/Kuala_Lumpur')->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i'):''; } catch(Throwable) {$value='';}
}
if(!is_scalar($value)) $value='';
@endphp
<label for="{{ $field }}">{{ $label }}</label>
@if($type==='textarea')
<textarea id="{{ $field }}" name="{{ $field }}" rows="{{ $rows }}" @if($max) maxlength="{{ $max }}" @endif @required($required)>{{ $value }}</textarea>
@else
<input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $value }}" @if($max!==null) {{ $type==='number'?'max':'maxlength' }}="{{ $max }}" @endif @if($min!==null) min="{{ $min }}" @endif @required($required)>
@endif
