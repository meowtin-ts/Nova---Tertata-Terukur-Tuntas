@extends('layouts.app')

@section('action')
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('project.index') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
            </svg>
            <span data-i18n="common.back">Kembali</span>
        </a>
        @if (auth()->user()->role !== 'staff')
            <a href="{{ route('project.edit', $project->id) }}" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                </svg>
                <span data-i18n="project.edit">Edit Project</span>
            </a>
        @endif
    </div>
@endsection

@section('content')
@php
    $statusColor = [
        'planning' => 'primary',
        'running' => 'info',
        'completed' => 'success',
        'cancelled' => 'danger',
    ][$project->status] ?? 'secondary';
@endphp
<div class="card border-0 shadow-sm">
    <div class="card-body p-6">
        <div class="d-flex justify-content-between align-items-start mb-5">
            <div>
                <h2 class="fw-bold mb-2">{{ $project->project_name }}</h2>
                <div class="text-muted fs-7 d-flex flex-wrap gap-2">
                    <span class="badge badge-light-{{ $statusColor }}" data-i18n="project.status_{{ $project->status }}">
                        {{ ucfirst($project->status) }}
                    </span>
                    <span class="badge badge-light-dark" data-i18n="project.phase_{{ $project->phase }}">
                        {{ ucfirst($project->phase) }}
                    </span>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label" data-i18n="project.field_client">Client</span>
                    <span class="nova-detail-field__value">{{ $project->client->client_name ?? '-' }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label" data-i18n="project.field_code">Kode Project</span>
                    <span class="nova-detail-field__value">{{ $project->project_code }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label" data-i18n="project.field_priority">Prioritas</span>
                    <span class="nova-detail-field__value text-capitalize">{{ $project->priority ?? 'medium' }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label" data-i18n="report.col_progress">Progres</span>
                    <div class="progress h-20px mt-1">
                        <div id="projectShowProgressBar" class="progress-bar" role="progressbar" style="width: {{ $project->progress }}%" aria-valuenow="{{ $project->progress }}" aria-valuemin="0" aria-valuemax="100">{{ $project->progress }}%</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label">Start Date</span>
                    <span class="nova-detail-field__value">{{ format_localized_date($project->start_date) }}</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label">End Date</span>
                    <span class="nova-detail-field__value">{{ format_localized_date($project->end_date) }}</span>
                </div>
            </div>
            <div class="col-12">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label" data-i18n="project.field_description">Deskripsi</span>
                    <span class="nova-detail-field__value">{{ $project->description ?: '-' }}</span>
                </div>
            </div>
        </div>

        <div class="mb-5">
            <h4 class="fw-bold mb-3" data-i18n="project.field_tasks">Daftar Tugas ({{ $tasks->count() }})</h4>
            @if($tasks->isEmpty())
                <p class="text-muted" data-i18n="project.no_tasks">Tidak ada tugas.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-row-bordered align-middle">
                        <thead>
                            <tr class="fw-bold fs-7 text-muted">
                                <th>Nama Tugas</th>
                                <th>PIC</th>
                                <th>Deadline</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tasks as $task)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $task->nama }}</div>
                                    <div class="text-muted fs-8">{{ $task->note }}</div>
                                </td>
                                <td>{{ $task->user->name ?? '-' }}</td>
                                <td>{{ format_localized_date($task->deadline) }}</td>
                                <td>
                                    <select class="form-select form-select-sm form-select-solid js-show-task-status" data-task-id="{{ $task->id }}" style="min-width: 140px;">
                                        <option value="planning" {{ $task->status === 'planning' ? 'selected' : '' }}>Planning</option>
                                        <option value="running" {{ $task->status === 'running' ? 'selected' : '' }}>Running</option>
                                        <option value="completed" {{ $task->status === 'completed' ? 'selected' : '' }}>Completed</option>
                                        <option value="cancelled" {{ $task->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div>
            <h4 class="fw-bold mb-3" data-i18n="project.field_documents">Dokumen Project ({{ $project->documents->count() }})</h4>
            @if($project->documents->isEmpty())
                <p class="text-muted" data-i18n="project.no_documents">Tidak ada dokumen.</p>
            @else
                <div class="list-group">
                    @foreach($project->documents as $doc)
                    <a href="{{ route('project.document.download', $doc->id) }}" target="_blank" data-turbo="false" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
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

@push('scripts')
<div class="d-none" data-nova-page="project-show"></div>
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['project-show'] = function() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";
    document.querySelectorAll('.js-show-task-status').forEach((sel) => {
        if (sel.dataset.bound === 'true') return;
        sel.dataset.bound = 'true';
        sel.addEventListener('change', function() {
            const taskId = this.dataset.taskId;
            const status = this.value;
            fetch(`{{ url('project-task') }}/${taskId}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ status })
            }).then(r => r.json()).then(res => {
                if (res.status) {
                    mandalaToast(res.message || 'Status task diperbarui', 'success');
                    return fetch(`{{ url('project-progress') }}/${taskId}`, {
                        method: 'PUT',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
                    }).then(r => r.json()).then(pRes => {
                        const match = String(pRes.message || '').match(/(\d+)%/);
                        if (match) {
                            const bar = document.getElementById('projectShowProgressBar');
                            if (bar) {
                                bar.style.width = match[1] + '%';
                                bar.textContent = match[1] + '%';
                            }
                        }
                    });
                }
            }).catch(() => mandalaToast('Gagal memperbarui status task', 'error'));
        });
    });
};
</script>
@endpush
