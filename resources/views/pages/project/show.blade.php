@extends('layouts.app')

@section('action')
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('project.index') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
            </svg>
            <span data-i18n="common.back">Kembali</span>
        </a>
        @can('manage-projects')
            <a href="{{ route('project.edit', $project->id) }}" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                </svg>
                <span data-i18n="project.edit">Edit Project</span>
            </a>
        @endcan
    </div>
@endsection

@section('content')
<div class="card">
    <div class="card-body p-6">
        <div class="nova-detail-stack">
            {{-- 1. HEADER & INFORMASI PROJECT --}}
            <section class="nova-detail-section">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div>
                        <div class="fs-8 fw-semibold text-muted mb-1">{{ $project->project_code }}</div>
                        <h2 class="fw-bold mb-2">{{ $project->project_name }}</h2>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span id="projectShowStatusBadge" class="badge {{ $project->status_badge_class }}" data-i18n="project.status_{{ $project->status }}">
                            {{ $project->status_label }}
                        </span>
                        <span class="badge badge-light-dark" data-i18n="project.phase_{{ $project->phase }}">
                            {{ $project->phase_label }}
                        </span>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="nova-detail-field">
                            <span class="nova-detail-field__label" data-i18n="project.field_client">Client</span>
                            <span class="nova-detail-field__value">{{ $project->client->client_name ?? '-' }}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="nova-detail-field">
                            <span class="nova-detail-field__label" data-i18n="project.field_code">Kode Project</span>
                            <span class="nova-detail-field__value">{{ $project->project_code }}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="nova-detail-field">
                            <span class="nova-detail-field__label" data-i18n="project.field_priority">Prioritas</span>
                            <span class="nova-detail-field__value text-capitalize">{{ $project->priority ?? 'medium' }}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="nova-detail-field">
                            <span class="nova-detail-field__label" data-i18n="project.start_date">Tanggal Mulai</span>
                            <span class="nova-detail-field__value">{{ $project->start_date_label }}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="nova-detail-field">
                            <span class="nova-detail-field__label" data-i18n="project.end_date">Tanggal Selesai</span>
                            <span class="nova-detail-field__value">{{ $project->end_date_label }}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="nova-detail-field">
                            <span class="nova-detail-field__label" data-i18n="report.col_progress">Progres</span>
                            <div class="progress h-20px mt-1">
                                <div id="projectShowProgressBar" class="progress-bar bg-primary" role="progressbar" style="width: {{ $project->progress_percent }}%" aria-valuenow="{{ $project->progress_percent }}" aria-valuemin="0" aria-valuemax="100">{{ $project->progress_percent }}%</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 2. DESKRIPSI --}}
            <section class="nova-detail-section">
                <h6 class="nova-detail-section__title" data-i18n="project.field_description">Deskripsi</h6>
                <div class="nova-detail-rich">
                    @if ($project->description_html !== '')
                        {!! $project->description_html !!}
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </div>
            </section>

            {{-- 3. DAFTAR TUGAS & PAPAN KANBAN --}}
            <section class="nova-detail-section">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h6 class="nova-detail-section__title mb-0"><span data-i18n="project.field_tasks">Daftar Tugas</span> <span>({{ $tasksCount }})</span></h6>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Mode tampilan tugas">
                        <button type="button" class="btn btn-primary js-task-view-btn" data-view="list">Daftar</button>
                        <button type="button" class="btn btn-light js-task-view-btn" data-view="kanban">Papan Kanban</button>
                    </div>
                </div>
                @if(!$hasTasks)
                    <p class="text-muted mb-0" data-i18n="project.no_tasks">Tidak ada tugas.</p>
                @else
                    <div class="table-responsive" id="projectTasksListView">
                        <table class="table table-row-bordered align-middle mb-0">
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
                                        @if ($task->note)
                                            <div class="text-muted fs-8">{{ $task->note }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $task->assignee_names_label }}</td>
                                    <td>{{ $task->deadline_label }}</td>
                                    <td>
                                        @can('manage-tasks')
                                            <select class="form-select form-select-sm form-select-solid js-show-task-status nova-min-w-140" data-task-id="{{ $task->id }}">
                                                <option value="planning" {{ $task->status === 'planning' ? 'selected' : '' }}>Planning</option>
                                                <option value="running" {{ $task->status === 'running' ? 'selected' : '' }}>Running</option>
                                                <option value="completed" {{ $task->status === 'completed' ? 'selected' : '' }}>Selesai (Done)</option>
                                                <option value="cancelled" {{ $task->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                            </select>
                                        @else
                                            <span class="badge {{ $task->status_badge_class }}">{{ $task->status_label }}</span>
                                        @endcan
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="nova-kanban-grid d-none" id="projectTasksKanbanView">
                        @foreach ($kanbanColumns as $colKey => $colMeta)
                            <div class="nova-kanban-col" data-kanban-col="{{ $colKey }}">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="fw-bold fs-7">{{ $colMeta['label'] }}</span>
                                    <span class="badge {{ $colMeta['badge'] }} js-kanban-col-count">{{ $colMeta['count'] }}</span>
                                </div>
                                <div class="js-kanban-col-body">
                                    @forelse ($colMeta['tasks'] as $kTask)
                                        <div class="nova-kanban-card" data-task-id="{{ $kTask->id }}">
                                            <div class="fw-semibold fs-7 mb-1 js-kanban-card-title {{ $colKey === 'completed' ? 'text-decoration-line-through text-muted' : '' }}">{{ $kTask->nama }}</div>
                                            <div class="text-muted fs-9">{{ $kTask->assignee_names_label }} &bull; {{ $kTask->deadline_label }}</div>
                                        </div>
                                    @empty
                                        <div class="text-muted fs-9 text-center py-4 js-kanban-empty">Kosong</div>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- 4. DOKUMEN PROJECT --}}
            <section class="nova-detail-section">
                <h6 class="nova-detail-section__title"><span data-i18n="project.field_documents">Dokumen Project</span> <span>({{ $documentsCount }})</span></h6>
                @if(!$hasDocuments)
                    <p class="text-muted mb-0" data-i18n="project.no_documents">Tidak ada dokumen.</p>
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach($project->documents as $doc)
                            <div>
                                <a href="{{ route('project.document.download', $doc->id) }}" target="_blank" rel="noopener noreferrer" data-turbo="false" class="nova-detail-file-link">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    <span class="text-truncate flex-grow-1">{{ $doc->name }}</span>
                                    <span class="badge badge-light" data-i18n="mom.open_download">Download / Buka File</span>
                                </a>
                                @if ($doc->description)
                                    <div class="nova-detail-file-meta px-1">{{ $doc->description }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            @include('pages.project.partials.members')
        </div>
    </div>
</div>
@endsection

@push('modals')
    @if ($canManageMembers)
        @include('pages.project.modals.add-member-modal')
        @include('pages.project.modals.edit-member-modal')
    @endif
@endpush

@push('scripts')
    @include('pages.project.scripts.show')
<div
    class="d-none"
    data-nova-page="project-show"
    data-nova-config="{{ $projectShowConfigJson }}"
></div>
@endpush
