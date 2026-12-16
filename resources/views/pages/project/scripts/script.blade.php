<div
    class="d-none"
    data-nova-page="project-index"
    data-nova-config="{{ json_encode([
        'datatableUrl' => route('project.datatable'),
        'baseUrl' => url('project'),
        'documentDownloadBaseUrl' => url('project/document/download'),
        'taskBaseUrl' => url('project-task'),
        'progressBaseUrl' => url('project-progress'),
        'hasErrors' => $errors->any(),
    ]) }}"
></div>
@if (session('success'))
    <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
@endif
@if (session('error'))
    <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
@endif
