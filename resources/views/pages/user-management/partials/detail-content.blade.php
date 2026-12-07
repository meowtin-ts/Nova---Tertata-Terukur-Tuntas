<div class="nova-detail-stack">
    {{-- BANNER ONLY --}}
    <div class="nova-profile-banner rounded-4 overflow-hidden" style="background: linear-gradient(135deg, var(--nova-accent-dark, #0f2854) 0%, var(--nova-primary, #1C4D8D) 55%, var(--nova-primary-hover, #4988C4) 100%); height: 140px; position: relative;">
        @if ($user->banner)
            <img src="{{ url('/user-banner/' . basename($user->banner)) }}" alt="Banner" style="width: 100%; height: 100%; object-fit: cover; display: block; {{ $user->bannerStyle() }}" />
        @else
            <div style="width: 100%; height: 100%; background: radial-gradient(circle at 20% 35%, rgba(255, 255, 255, 0.14) 0%, transparent 45%), radial-gradient(circle at 80% 65%, rgba(255, 255, 255, 0.08) 0%, transparent 50%);"></div>
        @endif
    </div>

    {{-- AVATAR OUTSIDE BANNER --}}
    <div style="position: relative; height: 0;">
        <div style="position: absolute; top: -78px; left: 24px; z-index: 20;">
            <div class="nova-profile-avatar-frame" style="width: 160px; height: 160px; border-radius: 50%; border: 6px solid var(--nova-surface-white, #fff); overflow: hidden; background: var(--nova-surface-muted, #eef6fa); box-shadow: 0 8px 24px rgba(0,0,0,0.2); flex-shrink: 0;">
                <img
                    src="{{ $user->photo ? url('/user-photo/' . basename($user->photo)) : asset('media/avatars/blank.png') }}"
                    alt="{{ $user->name }}"
                    style="width: 100%; height: 100%; object-fit: cover; object-position: center; display: block;">
            </div>
        </div>
    </div>

    <div class="px-2" style="padding-top: 120px;">
        <div class="d-flex justify-content-between align-items-start mb-5">
            <div>
                <h3 class="fw-bold mb-1">{{ $user->name }}</h3>
                <div class="text-muted fs-6 mb-3">{{ $user->email }}</div>
                <div class="d-flex gap-2">
                    <span class="badge {{ ['admin' => 'badge-light-warning', 'manager' => 'badge-light-success', 'staff' => 'badge-light-primary'][$user->role] ?? 'badge-light-dark' }} fs-7 fw-bold">
                        <span data-i18n="user.role_{{ $user->role }}">{{ ucfirst($user->role) }}</span>
                    </span>
                    <span class="badge badge-light-success fs-7 fw-bold">
                        <span data-i18n="user.status_active">Aktif</span>
                    </span>
                </div>
            </div>
        </div>

        {{-- INFO GRID --}}
        <section class="nova-detail-section mb-5">
            <h6 class="nova-detail-section__title" data-i18n="user.info_section">Informasi User</h6>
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
                        <span class="nova-detail-field__value">{{ format_localized_date($user->created_at) }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- PROJECTS --}}
        @if($user->role === 'manager' || $user->role === 'admin')
        <section class="nova-detail-section mb-5">
            <h6 class="nova-detail-section__title" data-i18n="user.projects_section">Project Terkait</h6>
            @if($user->createdProjects && $user->createdProjects->count() > 0)
            <div class="table-responsive">
                <table class="table table-row-bordered align-middle gy-3 mb-0">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th data-i18n="project.field_code">Kode Project</th>
                            <th data-i18n="project.field_name">Nama Project</th>
                            <th data-i18n="project.field_status">Status</th>
                            <th data-i18n="report.col_progress">Progres</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($user->createdProjects as $project)
                        <tr>
                            <td>{{ $project->project_code }}</td>
                            <td>
                                <a href="{{ route('project.show', $project->id) }}" class="text-primary text-hover-primary fw-semibold" style="color: var(--nova-text-primary);">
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
                                    <span class="fw-semibold me-2" style="color: var(--nova-text-primary);">{{ $project->progress ?? 0 }}%</span>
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
            <div class="text-muted fs-7" data-i18n="user.no_projects">Belum ada project terkait.</div>
            @endif
        </section>
        @endif

        {{-- TASKS --}}
        <section class="nova-detail-section">
            <h6 class="nova-detail-section__title" data-i18n="user.tasks_section">Tugas yang Ditugaskan</h6>
            @if($user->assignedTasks && $user->assignedTasks->count() > 0)
            <div class="table-responsive">
                <table class="table table-row-bordered align-middle gy-3 mb-0">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th data-i18n="project.col_name">Tugas</th>
                            <th data-i18n="mom.field_project">Project</th>
                            <th data-i18n="report.col_deadline">Tenggat</th>
                            <th data-i18n="project.field_status">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($user->assignedTasks as $task)
                        <tr>
                            <td>{{ $task->nama ?? $task->note ?? '-' }}</td>
                            <td>
                                @if($task->project)
                                <a href="{{ route('project.show', $task->project->id) }}" class="text-primary text-hover-primary" style="color: var(--nova-text-primary);">
                                    {{ $task->project->project_name }}
                                </a>
                                @else
                                -
                                @endif
                            </td>
                            <td>{{ format_localized_date($task->deadline) }}</td>
                            <td>
                                <span class="badge {{ ['planning' => 'badge-light-primary', 'running' => 'badge-light-info', 'completed' => 'badge-light-success'][$task->status] ?? 'badge-light-dark' }}">
                                    {{ ucfirst($task->status) }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="text-muted fs-7" data-i18n="user.no_tasks">Belum ada tugas yang ditugaskan.</div>
            @endif
        </section>
    </div>
</div>
