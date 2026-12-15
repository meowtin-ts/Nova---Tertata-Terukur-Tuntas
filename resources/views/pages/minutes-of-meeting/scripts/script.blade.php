<div
    class="d-none"
    data-nova-page="mom-index"
    data-default-sort="{{ $sortDir ?? 'asc' }}"
    data-nova-config="{{ json_encode([
        'indexUrl' => route('minutes-of-meeting.index'),
        'baseUrl' => url('minutes-of-meeting'),
        'defaultSort' => $sortDir ?? 'asc',
    ]) }}"
></div>
@if (session('success'))
    <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
@endif
@if (session('error'))
    <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
@endif
