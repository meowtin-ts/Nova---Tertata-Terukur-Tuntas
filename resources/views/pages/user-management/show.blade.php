@extends('base')

@section('action')
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('user-management') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
            </svg>
            <span data-i18n="common.back">Kembali</span>
        </a>
        @if(Auth::user()->role === 'admin' || (Auth::user()->role === 'manager' && $user->manager_id === Auth::id()))
        <a href="{{ route('user-management.edit', $user->id) }}" class="btn btn-primary h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
            </svg>
            <span data-i18n="common.edit">Edit</span>
        </a>
        @endif
    </div>
@endsection

@section('content')
<div class="card">
    {{-- BANNER & AVATAR --}}
    <div class="nova-profile-banner" style="background: linear-gradient(135deg, var(--nova-primary) 0%, var(--nova-primary-active) 100%); height: 200px; position: relative;">
        <div style="position: absolute; bottom: -60px; left: 32px; z-index: 10;">
            <div class="nova-profile-avatar" style="width: 120px; height: 120px; border-radius: 50%; border: 4px solid var(--nova-card-bg); overflow: hidden; background: var(--nova-gray-200);">
                <img 
                    src="{{ $user->photo ? url('/user-photo/' . basename($user->photo)) : asset('media/avatars/blank.png') }}"
                    alt="{{ $user->name }}"
                    style="width: 100%; height: 100%; object-fit: cover; display: block; {{ $user->photoStyle() }}">
            </div>
        </div>
    </div>

    {{-- USER INFO --}}
    <div class="card-body" style="padding-top: 80px;">
        <div class="d-flex justify-content-between align-items-start mb-6">
            <div>
                <h2 class="fw-bold mb-2">{{ $user->name }}</h2>
                <div class="text-muted fs-5 mb-3">{{ $user->email }}</div>
                <div class="d-flex gap-2">
                    <span class="badge {{ ['admin' => 'badge-light-warning', 'manager' => 'badge-light-success', 'staff' => 'badge-light-primary'][$user->role] ?? 'badge-light-dark' }} fs-7 fw-bold">
                        <span data-i18n="user.role_{{ $user->role }}">{{ ucfirst($user->role) }}</span>
                    </span>
                    <span class="badge badge-light-success fs-7 fw-bold">
                        <span data-i18n="user.status_active">Active</span>
                    </span>
                </div>
            </div>
        </div>

        {{-- INFO GRID --}}
        <section class="mb-8">
            <h5 class="fw-bold mb-4" data-i18n="user.info_section">Informasi User</h5>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="nova-detail-field">
                        <span class="nova-detail-field__label" data-i18n="user.field_pic">PIC User</span>
                        <span class="nova-detail-field__value">{{ $user->pic_user ?? '-' }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="nova-detail-field">
                        <span class="nova-detail-field__label" data-i18n="user.field_manager">Manager</span>
                        <span class="nova-detail-field__value">{{ $user->manager?->name ?? '-' }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="nova-detail-field">
                        <span class="nova-detail-field__label" data-i18n="user.field_created">Tanggal Dibuat</span>
                        <span class="nova-detail-field__value">{{ $user->created_at?->format('d M Y') ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- PROJECTS --}}
        @if($user->role === 'manager' || $user->role === 'admin')
        <section class="mb-8">
            <h5 class="fw-bold mb-4" data-i18n="user.projects_section">Project Terkait</h5>
            @if($user->createdProjects && $user->createdProjects->count() > 0)
            <div class="table-responsive">
                <table class="table table-row-bordered align-middle gy-4">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th data-i18n="project.field_code">Kode</th>
                            <th data-i18n="project.field_name">Nama Project</th>
                            <th data-i18n="project.field_status">Status</th>
                            <th data-i18n="project.field_progress">Progres</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($user->createdProjects as $project)
                        <tr>
                            <td>{{ $project->project_code }}</td>
                            <td>
                                <a href="{{ route('project.show', $project->id) }}" class="text-gray-800 text-hover-primary fw-semibold">
                                    {{ $project->project_name }}
                                </a>
                            </td>
                            <td>
                                <span class="badge {{ ['planning' => 'badge-light-primary', 'running' => 'badge-light-info', 'completed' => 'badge-light-success', 'cancelled' => 'badge-light-danger'][$project->status] ?? 'badge-light-dark' }}">
                                    <span data-i18n="project.status_{{ $project->status }}">{{ ucfirst($project->status) }}</span>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <span class="fw-semibold text-gray-700 me-2">{{ $project->progress ?? 0 }}%</span>
                                    <div class="progress h-6px w-100px">
                                        <div class="progress-bar bg-primary" style="width: {{ $project->progress ?? 0 }}%"></div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="text-muted" data-i18n="user.no_projects">Belum ada project terkait.</div>
            @endif
        </section>
        @endif

        {{-- TASKS --}}
        <section>
            <h5 class="fw-bold mb-4" data-i18n="user.tasks_section">Tugas yang Ditugaskan</h5>
            @if($user->assignedTasks && $user->assignedTasks->count() > 0)
            <div class="table-responsive">
                <table class="table table-row-bordered align-middle gy-4">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th data-i18n="task.field_name">Tugas</th>
                            <th data-i18n="task.field_project">Project</th>
                            <th data-i18n="task.field_deadline">Tenggat</th>
                            <th data-i18n="task.field_status">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($user->assignedTasks as $task)
                        <tr>
                            <td>{{ $task->nama ?? $task->note ?? '-' }}</td>
                            <td>
                                @if($task->project)
                                <a href="{{ route('project.show', $task->project->id) }}" class="text-gray-800 text-hover-primary">
                                    {{ $task->project->project_name }}
                                </a>
                                @else
                                -
                                @endif
                            </td>
                            <td>{{ $task->deadline ? $task->deadline->format('d M Y') : '-' }}</td>
                            <td>
                                <span class="badge {{ ['planning' => 'badge-light-primary', 'running' => 'badge-light-info', 'completed' => 'badge-light-success'][$task->status] ?? 'badge-light-dark' }}">
                                    <span data-i18n="task.status_{{ $task->status }}">{{ ucfirst($task->status) }}</span>
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="text-muted" data-i18n="user.no_tasks">Belum ada tugas yang ditugaskan.</div>
            @endif
        </section>
    </div>
</div>
@endsection
