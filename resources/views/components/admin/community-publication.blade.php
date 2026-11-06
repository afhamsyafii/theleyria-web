@props(['item','kind'])
<h2>Publication</h2>
<x-admin.content-field :item="$item" field="display_order" label="Display order" type="number" :required="true" :min="0" :max="100000" />
<label class="portfolio-check"><input name="featured" type="checkbox" value="1" @checked(old('featured',$item->featured))>Featured content</label>
<label for="status">Publication status</label>
<select id="status" name="status">
@foreach(Gate::allows('publish-community')?App\Services\CommunityPublishing::STATUSES:['draft'] as $status)
<option value="{{ $status }}" @selected(old('status',$item->status)===$status)>{{ ['pending'=>'Pending approval','approved'=>'Approved (private)'][$status]??ucfirst($status) }}</option>
@endforeach
</select>
<x-admin.content-field :item="$item" field="published_at" label="Publish at (MYT)" type="datetime-local" />
@can('publish-community')
<label class="portfolio-check"><input name="content_approved" type="checkbox" value="1" @checked(old('content_approved',$item->content_approved))>I approve this {{ $kind==='faqs'?'answer and its public placements':'authentic testimonial, selected public details and imagery permissions' }} for publication.</label>
@else
<p>Admin approval is required. Saving an Editor draft resets content approval.</p>
@endcan
