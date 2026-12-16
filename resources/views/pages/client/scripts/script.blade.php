<div
    class="d-none"
    data-nova-page="client-index"
    data-nova-config="{{ json_encode([
        'datatableUrl' => route('client.datatable'),
        'baseUrl' => url('client'),
        'projectBaseUrl' => url('project'),
    ]) }}"
></div>
@if (session('success'))
    <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
@endif
@if (session('error'))
    <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
@endif
