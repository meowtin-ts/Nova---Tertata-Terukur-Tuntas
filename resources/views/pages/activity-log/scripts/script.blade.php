<div
    class="d-none"
    data-nova-page="activity-log-index"
    data-nova-config="{{ json_encode([
        'datatableUrl' => route('activity-logs.datatable'),
        'baseUrl' => url('activity-logs'),
        'defaultAvatarUrl' => asset('media/avatars/blank.png'),
    ]) }}"
></div>
