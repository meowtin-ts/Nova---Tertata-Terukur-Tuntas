<div
    class="d-none"
    data-nova-page="project-edit"
    data-nova-config="{{ json_encode([
        'taskDeleteBaseUrl' => url('/project/task/delete'),
        'fileDeleteBaseUrl' => url('project/file'),
    ]) }}"
></div>
@if (session('success'))
    <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
@endif
@if (session('error'))
    <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
@endif
@if ($errors->any())
    <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ $errors->first() }}"></div>
@endif
