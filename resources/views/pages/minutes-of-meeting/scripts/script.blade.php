<div
    class="d-none"
    data-nova-page="mom-index"
    data-default-sort="{{ $sortDir }}"
    data-nova-config="{{ $momIndexConfigJson }}"
></div>
@if (session('success'))
    <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
@endif
@if (session('error'))
    <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
@endif
