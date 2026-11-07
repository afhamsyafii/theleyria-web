<nav class="admin-actions mb-8" aria-label="Communication navigation">
@can('manage-communications')
<a href="{{ route('admin.communications.index') }}">Delivery history</a>
<a href="{{ route('admin.communications.index',['status'=>'failed']) }}">Failed messages</a>
<a href="{{ route('admin.communications.notifications') }}">Notifications &amp; preferences</a>
@endcan
<a href="{{ route('admin.communications.templates') }}">Email templates</a>
@can('configure-communications')
<a href="{{ route('admin.communications.settings') }}">Private routing settings</a>
@endcan
</nav>
