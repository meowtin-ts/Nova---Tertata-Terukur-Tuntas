@extends('base')

@section('content')

    {{-- =========================
    PAGE HEADER
    ========================= --}}

    <div class="card mb-5">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <h2 class="fw-bold text-gray-800 m-0">Manager Report</h2>

            <div class="ms-auto d-flex gap-2">
                <button class="btn btn-light-primary btn-sm">
                    <i class="ki-solid ki-filter fs-5"></i>
                    Filter
                </button>

                <button class="btn btn-light-danger btn-sm">
                    <i class="ki-solid ki-file fs-5"></i>
                    Export PDF
                </button>
            </div>
        </div>
    </div>

    </div>

    {{-- =========================
    SUMMARY SECTION
    ========================= --}}

    <div class="row g-5 mb-5">
        <div class="col-md-2">
            <div class="card shadow-sm">
                <div class="card-body">
                    <span class="text-muted fs-7">Total Project</span>
                    <h2 class="fw-bold mt-2">{{ $stats['total'] }}</h2>
                </div>
            </div>
        </div>

    <div class="col-md-2">
        <div class="card shadow-sm">
            <div class="card-body">
                <span class="text-muted fs-7">Planning Project</span>
                <h2 class="fw-bold mt-2 text-primary">{{ $stats['planning'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md-2">
        <div class="card shadow-sm">
            <div class="card-body">
                <span class="text-muted fs-7">Running Project</span>
                <h2 class="fw-bold mt-2 text-primary">{{ $stats['running'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md-2">
        <div class="card shadow-sm">
            <div class="card-body">
                <span class="text-muted fs-7">Completed Project</span>
                <h2 class="fw-bold mt-2 text-success">{{ $stats['completed'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md-2">
        <div class="card shadow-sm">
            <div class="card-body">
                <span class="text-muted fs-7">Cancelled Project</span>
                <h2 class="fw-bold mt-2 text-danger">{{ $stats['cancelled'] }}</h2>
            </div>
        </div>
    </div>

    <div class="col-md-2">
        <div class="card shadow-sm">
            <div class="card-body">
                <span class="text-muted fs-7">MoM This Month</span>
                <h2 class="fw-bold mt-2">{{ $stats['total_mom'] }}</h2>
            </div>
        </div>
    </div>

    </div>

    {{-- =========================
    PROJECT PROGRESS TABLE
    ========================= --}}

    <div class="card mb-5">
        <div class="card-header">
            <h3 class="card-title fw-bold">Project Progress</h3>
        </div>

    <div class="card">
        <div class="card-body">
            {{-- TABLE PROJECT PROGRESS --}}
            <div class="table-responsive">
                <table id="projectTable" class="table table-row-bordered align-middle gs-7 gy-5">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th class="ps-4 rounded-start">Project Name</th>
                            <th>Progress</th>
                            <th>Status</th>
                            <th>Deadline</th>
                            <th class="pe-4 rounded-end">PIC</th>
                        </tr>
                    </thead>
                    <tbody>

                    </tbody>
                </table>
            </div>

        </div>
    </div>

    </div>

    {{-- =========================
    MOM FOLLOW UP
    ========================= --}}

    <div class="card mb-5">
        <div class="card-header">
            <h3 class="card-title fw-bold">MoM Follow Up</h3>
        </div>

    <div class="card-body">
        <div class="row g-5">
            <div class="col-md-4">
                <div class="border rounded p-4">
                    <span class="text-muted fs-7">Total Task</span>
                    <h2 class="fw-bold mt-2">{{ $stats['total_task'] }}</h2>
                </div>
            </div>

            <div class="col-md-4">
                <div class="border rounded p-4">
                    <span class="text-muted fs-7">Developer Task</span>
                    <h2 class="fw-bold mt-2 text-primary">{{ $stats['developer'] }}</h2>
                </div>
            </div>

            <div class="col-md-4">
                <div class="border rounded p-4">
                    <span class="text-muted fs-7">Client Task</span>
                    <h2 class="fw-bold mt-2 text-primary">{{ $stats['client'] }}</h2>
                </div>
            </div>
        </div>
    </div>

    </div>

    {{-- =========================
    TEAM PERFORMANCE
    ========================= --}}

    <div class="card">
        <div class="card-header">
            <h3 class="card-title fw-bold">Team Performance</h3>
        </div>

    <div class="card">
        <div class="card-body">
            {{-- TABLE CLIENT --}}
            <div class="table-responsive">
                <table id="MomTable" class="table table-row-bordered align-middle">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th>Project</th>
                            <th>Total Task</th>
                            <th>Completed</th>
                            <th>Pending</th>
                        </tr>
                    </thead>

                </table>

            </div>

        </div>
    </div>

    </div>

@endsection
@push('scripts')
<script>
    $(document).ready(function() {
    $('#projectTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        // Pastikan route ini sesuai dengan route datatable project Anda
        ajax: "{{ route('project.datatable') }}", 
        columns: [
            { data: 'project_name', name: 'project_name' },
            { 
                data: 'progress', 
                render: function(data) {
                    return `
                        <div class="d-flex align-items-center w-100px w-sm-150px flex-column mt-3">
                            <div class="d-flex justify-content-between w-100 mt-auto mb-2">
                                <span class="fw-semibold fs-7 text-gray-400">${data}%</span>
                            </div>
                            <div class="h-5px mx-3 w-100 bg-light-success rounded">
                                <div class="bg-success rounded h-5px" role="progressbar" style="width: ${data}%;"></div>
                            </div>
                        </div>`;
                }
            },
            { 
                data: 'status',
                render: function(data) {
                    let color = {
                        'planning': 'primary',
                        'running': 'info',
                        'completed': 'success',
                        'cancelled': 'danger'
                    }[data] || 'secondary';
                    return `<span class="badge badge-light-${color} text-capitalize">${data}</span>`;
                }
            },
            { 
                data: 'end_date', 
                name: 'end_date',
                render: function(data, type, row) {
                    if (!data) return '-';
                    
                    const date = new Date(data);
                    return date.toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric'
                    });
                }
            },
            { data: 'client', name: 'pic_name', defaultContent: '-' }
        ]
    });
});

//MoM
    $(document).ready(function() {
        $('#MomTable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            // Pastikan route ini sesuai dengan route datatable project Anda
            ajax: "{{ route('minutes-of-meeting.datatable') }}", 
            columns: [
                { data: 'project', name: 'project_name' },
                { 
                    data: 'progress', 
                    render: function(data) {
                        return `
                            <div class="d-flex align-items-center w-100px w-sm-150px flex-column mt-3">
                                <div class="d-flex justify-content-between w-100 mt-auto mb-2">
                                    <span class="fw-semibold fs-7 text-gray-400">${data}%</span>
                                </div>
                                <div class="h-5px mx-3 w-100 bg-light-success rounded">
                                    <div class="bg-success rounded h-5px" role="progressbar" style="width: ${data}%;"></div>
                                </div>
                            </div>`;
                    }
                },
                { 
                    data: 'status',
                    render: function(data) {
                        let color = {
                            'planning': 'primary',
                            'running': 'info',
                            'completed': 'success',
                            'cancelled': 'danger'
                        }[data] || 'secondary';
                        return `<span class="badge badge-light-${color} text-capitalize">${data}</span>`;
                    }
                },
                { 
                    data: 'end_date', 
                    name: 'end_date',
                    render: function(data, type, row) {
                        if (!data) return '-';
                        
                        const date = new Date(data);
                        return date.toLocaleDateString('id-ID', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        });
                    }
                },
                { data: 'client', name: 'pic_name', defaultContent: '-' }
            ]
        });
    });

</script>
@endpush
