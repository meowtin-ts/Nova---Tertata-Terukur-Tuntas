<div class="nova-detail-stack">
    {{-- BANNER ONLY --}}
    <div class="nova-profile-banner rounded-4 nova-user-detail-banner">
        @if ($user->banner)
            <img src="{{ $user->banner_url }}" alt="Banner" class="nova-user-detail-banner__img" style="{{ $user->banner_style }}" />
        @else
            <div class="nova-user-detail-banner__pattern"></div>
        @endif
    </div>

    {{-- AVATAR OUTSIDE & BELOW BANNER --}}
    <div class="nova-user-detail-avatar-wrap">
        <div class="nova-profile-avatar-frame nova-user-detail-avatar-frame">
            <img
                src="{{ $user->photo_url }}"
                alt="{{ $user->name }}"
                class="nova-user-detail-avatar-img">
        </div>
    </div>

    <div class="px-0">
        <div class="mb-4">
            <h3 class="fw-bold mb-1 text-start">{{ $user->name }}</h3>
            <div class="text-muted fs-6 mb-2 text-start">{{ $user->email }}</div>
            <div class="d-flex gap-2">
                <span class="badge {{ $user->role_badge_class }} fs-7 fw-bold">
                    <span data-i18n="user.role_{{ $user->role }}">{{ $user->role_label }}</span>
                </span>
                @if ($user->role === 'staff' && $user->category)
                    <span class="badge {{ $user->category_badge_class }} fs-7 fw-bold">{{ $user->category_label }}</span>
                @endif
                <span class="badge badge-light-success fs-7 fw-bold">
                    <span data-i18n="user.status_active">Aktif</span>
                </span>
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
                        <span class="nova-detail-field__label" data-i18n="user.field_category">Kategori Staff</span>
                        <span class="nova-detail-field__value">{{ $user->category_label }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="nova-detail-field">
                        <span class="nova-detail-field__label" data-i18n="user.field_created">Tanggal Dibuat</span>
                        <span class="nova-detail-field__value">{{ $user->created_at_label }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- PROJECTS --}}
        @if($user->role === 'manager')
        <section class="nova-detail-section mb-5">
            <h6 class="nova-detail-section__title" data-i18n="user.projects_section">Project Terkait</h6>
            @if($hasProjects)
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
                                <a href="{{ route('project.show', $project->id) }}" class="text-primary text-hover-primary fw-semibold nova-user-detail-text">
                                    {{ $project->project_name }}
                                </a>
                            </td>
                            <td>
                                <span class="badge {{ $project->status_badge_class }}">
                                    <span data-i18n="project.status_{{ $project->status }}">{{ $project->status_label }}</span>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <span class="fw-semibold me-2 nova-user-detail-text">{{ $project->progress_percent }}%</span>
                                    <div class="progress h-6px w-100px">
                                        <div class="progress-bar bg-primary" style="width: {{ $project->progress_percent }}%"></div>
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
            @if($hasTasks)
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
                            <td>{{ $task->display_name }}</td>
                            <td>
                                @if($task->project)
                                <a href="{{ route('project.show', $task->project->id) }}" class="text-primary text-hover-primary nova-user-detail-text">
                                    {{ $task->project->project_name }}
                                </a>
                                @else
                                -
                                @endif
                            </td>
                            <td>{{ $task->deadline_label }}</td>
                            <td>
                                <span class="badge {{ $task->status_badge_class }}">
                                    {{ $task->status_label }}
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
