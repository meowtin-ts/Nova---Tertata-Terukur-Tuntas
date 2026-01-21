@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <!-- SUMMARY CARDS -->
    <div class="row g-4 mb-5">
        <!-- Total Projects -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-primary bg-opacity-10 rounded-3 p-3">
                                <i class="bi bi-folder text-primary fs-2"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Total Project</h6>
                            <h2 class="mb-0 fw-bold">{{ $totalProjects }}</h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total MoM -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-success bg-opacity-10 rounded-3 p-3">
                                <i class="bi bi-journal-text text-success fs-2"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Total MoM</h6>
                            <h2 class="mb-0 fw-bold">{{ $totalMom }}</h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Tasks -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-warning bg-opacity-10 rounded-3 p-3">
                                <i class="bi bi-clock-history text-warning fs-2"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Task Pending</h6>
                            <h2 class="mb-0 fw-bold">{{ $pendingTasks }}</h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Overdue Tasks -->
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="bg-danger bg-opacity-10 rounded-3 p-3">
                                <i class="bi bi-exclamation-triangle text-danger fs-2"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h6 class="text-muted text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Task Overdue</h6>
                            <h2 class="mb-0 fw-bold">{{ $overdueTasks }}</h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- MOM BULAN INI -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <h5 class="mb-0 fw-semibold">
                            <i class="bi bi-calendar-check text-primary me-2"></i>
                            MoM Bulan Ini
                        </h5>
                        <span class="badge bg-primary bg-opacity-10 text-primary">{{ now()->format('F Y') }}</span>
                    </div>
                </div>
                <div class="card-body">
                    @if($monthlyMom->count() > 0)
                        <div class="list-group list-group-flush">
                            @foreach($monthlyMom as $mom)
                                <div class="list-group-item px-0 border-bottom">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1 fw-semibold">{{ $mom->topic }}</h6>
                                            <p class="mb-1 text-muted">
                                                <i class="bi bi-building me-1"></i>
                                                <strong>{{ $mom->project->project_name }}</strong>
                                            </p>
                                        </div>
                                        <span class="badge bg-light text-dark">
                                            {{ \Carbon\Carbon::parse($mom->meeting_date)->format('d M') }}
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center text-muted small">
                                        <i class="bi bi-clock me-1"></i>
                                        {{ \Carbon\Carbon::parse($mom->meeting_time)->format('H:i') }}
                                        <span class="mx-2">•</span>
                                        <i class="bi bi-people me-1"></i>
                                        {{ $mom->participants }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-3 mb-0">Tidak ada MoM bulan ini</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- STATUS PROJECT -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0 fw-semibold">
                        <i class="bi bi-diagram-3 text-success me-2"></i>
                        Status Project
                    </h5>
                </div>
                <div class="card-body">
                    @if($projectStatuses->count() > 0)
                        <div class="list-group list-group-flush">
                            @foreach($projectStatuses as $project)
                                <div class="list-group-item px-0 border-bottom">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1 fw-semibold">{{ $project->project_name }}</h6>
                                            @if($project->minutes_of_meetings_max_meeting_date)
                                                <p class="text-muted mb-0 small">
                                                    <i class="bi bi-calendar3 me-1"></i>
                                                    Meeting terakhir: {{ \Carbon\Carbon::parse($project->minutes_of_meetings_max_meeting_date)->format('d M Y') }}
                                                </p>
                                            @else
                                                <p class="text-muted mb-0 small">
                                                    <i class="bi bi-calendar-x me-1"></i>
                                                    Belum ada meeting
                                                </p>
                                            @endif
                                        </div>
                                        <div class="ms-3">
                                            @php
                                                $badgeClass = match($project->status) {
                                                    'Active' => 'bg-success',
                                                    'On Going' => 'bg-primary',
                                                    'Finished' => 'bg-secondary',
                                                    default => 'bg-info'
                                                };
                                            @endphp
                                            <span class="badge {{ $badgeClass }}">{{ $project->status }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="bi bi-folder-x text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-3 mb-0">Belum ada project</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>

<style>
    .card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    
    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1) !important;
    }

    .list-group-item {
        transition: background-color 0.2s ease;
    }

    .list-group-item:hover {
        background-color: #f8f9fa;
    }

    .badge {
        font-weight: 500;
        padding: 0.35rem 0.65rem;
    }
</style>
@endsection