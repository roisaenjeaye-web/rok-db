@include('general.partials.styles')

<a href="{{ route('general.dashboard') }}"
   title="Rois General — {{ $open }} insiden terbuka ({{ $critical }} critical)"
   style="display:inline-flex;align-items:center;gap:8px;text-decoration:none;color:inherit;padding:2px 0">
    <span>General</span>
    <span class="gen-badge {{ $open === 0 ? 'is-calm' : '' }}">{{ $open }}</span>
</a>