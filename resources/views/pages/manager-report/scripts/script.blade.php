<div
    class="d-none"
    data-nova-page="manager-report-index"
    data-nova-config="{{ json_encode([
        'projectDatatableUrl' => route('project.datatable'),
        'momDatatableUrl' => route('minutes-of-meeting.datatable'),
        'momBaseUrl' => url('minutes-of-meeting'),
        'projectStatusBaseUrl' => url('manager-report/projects'),
    ]) }}"
></div>
