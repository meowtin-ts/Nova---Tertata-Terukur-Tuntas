@extends('layouts.app')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body p-6">
        <div class="d-flex justify-content-between align-items-start mb-5">
            <div>
                <h2 class="fw-bold mb-2">{{ $project->project_name }}</h2>
                <div class="text-muted fs-7">
                    <span class="badge badge-light-{{ $project->status === 'completed' ? 'success' : ($project->status === 'on-hold' ? 'warning' : 'primary') }} me-2">
                        {{ ucfirst($project->status) }}
                    </span>
                    <span class="badge badge-light-dark">{{ ucfirst($project->phase) }}</span>
                </div>
            </div>
            <a href="{{ route('project.edit', $project->id) }}" class="btn btn-primary btn-sm">
                <i class="ki-outline ki-pencil fs-6"></i> Edit Project
            </a>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="border rounded p-4 h-100">
                    <div class="fw-semibold text-muted mb-1">Client</div>
                    <div class="fw-bold fs-6">{{ $project->client->client_name ?? '-' }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-4 h-100">
                    <div class="fw-semibold text-muted mb-1">Project Code</div>
                    <div class="fw-bold fs-6">{{ $project->project_code }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-4 h-100">
                    <div class="fw-semibold text-muted mb-1">Priority</div>
                    <div class="fw-bold fs-6">{{ ucfirst($project->priority ?? 'medium') }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-4 h-100">
                    <div class="fw-semibold text-muted mb-1">Progress</div>
                    <div class="progress h-20px">
                        <div class="progress-bar" role="progressbar" style="width: {{ $project->progress }}%" aria-valuenow="{{ $project->progress }}" aria-valuemin="0" aria-valuemax="100">{{ $project->progress }}%</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-4 h-100">
                    <div class="fw-semibold text-muted mb-1">Start Date</div>
                    <div class="fw-bold fs-6">{{ $project->start_date ? $project->start_date->format('d M Y') : '-' }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-4 h-100">
                    <div class="fw-semibold text-muted mb-1">End Date</div>
                    <div class="fw-bold fs-6">{{ $project->end_date ? $project->end_date->format('d M Y') : '-' }}</div>
                </div>
            </div>
            <div class="col-12">
                <div class="border rounded p-4">
                    <div class="fw-semibold text-muted mb-1">Description</div>
                    <div class="fs-6">{{ $project->description ?: '-' }}</div>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <h4 class="fw-bold mb-3">Tasks ({{ $tasks->count() }})</h4>
            @if($tasks->isEmpty())
                <p class="text-muted">No tasks assigned.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-row-bordered align-middle">
                        <thead>
                            <tr class="fw-bold fs-7 text-muted">
                                <th>Task Name</th>
                                <th>Assigned To</th>
                                <th>Deadline</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tasks as $task)
                            <tr>
                                <td>{{ $task->nama }}</td>
                                <td>{{ $task->user->name ?? '-' }}</td>
                                <td>{{ $task->deadline ? $task->deadline->format('d M Y') : '-' }}</td>
                                <td><span class="badge badge-light-{{ $task->status === 'completed' ? 'success' : 'primary' }}">{{ ucfirst($task->status) }}</span></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div>
            <h4 class="fw-bold mb-3">Documents ({{ $project->documents->count() }})</h4>
            @if($project->documents->isEmpty())
                <p class="text-muted">No documents uploaded.</p>
            @else
                <div class="list-group">
                    @foreach($project->documents as $doc)
                    <a href="{{ route('project.document.download', $doc->id) }}" target="_blank" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <div>
                            <i class="ki-outline ki-file fs-3 me-2"></i>
                            <span class="fw-semibold">{{ $doc->name }}</span>
                        </div>
                        <i class="ki-outline ki-arrow-right"></i>
                    </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
