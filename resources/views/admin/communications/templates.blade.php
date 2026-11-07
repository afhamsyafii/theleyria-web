<x-admin.layout title="Email templates">
<div class="communication-admin">
@include('admin.communications.nav')
<p>Fixed transactional purposes, controlled Markdown and allowlisted variables. Drafting and synthetic rendering never send email. Approval and routing are separate.</p>
<div class="admin-table-wrap mt-8"><table><thead><tr><th>Template</th><th>Key</th><th>Approval / enabled</th><th>Version</th><th>Action</th></tr></thead><tbody>
@foreach($templates as $template)<tr><td>{{ $template->name }}</td><td>{{ $template->key }}</td><td>{{ $template->publishedRevision?->approved_at ? 'Approved revision #'.$template->publishedRevision->number : 'Unapproved' }} · {{ $template->enabled?'Enabled':'Disabled' }}</td><td>{{ $template->version }}</td><td><a href="{{ route('admin.communications.template',$template) }}">Edit {{ $template->name }}</a></td></tr>@endforeach
</tbody></table></div>
</div>
</x-admin.layout>
