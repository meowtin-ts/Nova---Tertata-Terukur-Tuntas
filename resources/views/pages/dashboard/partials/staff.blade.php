{{-- STAFF DASHBOARD: Tugas Saya, Tenggat Mendatang, Target Proyek & Catatan Rapat --}}
@php
    $myTotalTasks = $targetTasks->count();
    $myCompletedTasks = $targetTasks->where('status', 'completed')->count();
    $myRunningTasks = $targetTasks->where('status', 'running')->count();
    $myPlanningTasks = $targetTasks->where('status', 'planning')->count();
    $myTaskPct = $myTotalTasks > 0 ? (int) round(($myCompletedTasks / $myTotalTasks) * 100) : 0;
    $upcomingDeadlines = $targetTasks->where('status', '!=', 'completed')->take(4);
@endphp

<div class="d-flex flex-column gap-4" data-role-dashboard="staff">
    {{-- BARIS 1: Ringkasan Tugas Saya (Dark Glass), Progres Mingguan (Klik Modal), Status Tugas Saya --}}
    <div class="nova-dash-row">
        <div class="nova-col-overall">
            <div class="card nova-card-dark h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="nova-card-head">
                            <div>
                                <span class="badge bg-white bg-opacity-10 text-white fs-9 mb-1">Workspace Pelaksana</span>
                                <h2 class="nova-card-title text-white">Tugas & Aktivitas Saya</h2>
                            </div>
                            <a href="{{ route('project.index') }}" class="text-white text-decoration-none" title="Proyek Saya" aria-label="Proyek Saya">
                                <i class="ki-outline ki-financial-schedule fs-3 text-white" aria-hidden="true"></i>
                            </a>
                        </div>

                        <div class="nova-big-metrics">
                            <div class="nova-big-metric">
                                <span class="nova-big-metric__num">{{ $myTotalTasks }}</span>
                                <span class="nova-big-metric__label">Total Tugas Ditugaskan</span>
                            </div>
                            <div class="nova-big-metric">
                                <span class="nova-big-metric__num">{{ $myCompletedTasks }}</span>
                                <span class="nova-big-metric__label">Tugas Telah Selesai</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-4">
                            <a href="{{ route('project.index') }}" class="nova-stat-chip nova-stat-chip--active">
                                <i class="ki-outline ki-financial-schedule fs-4" aria-hidden="true"></i>
                                <div class="nova-stat-chip__num">{{ $totalProjects }}</div>
                                <div class="nova-stat-chip__label" data-i18n="dashboard.projects">Proyek</div>
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="{{ route('minutes-of-meeting.index') }}" class="nova-stat-chip">
                                <i class="ki-outline ki-message-edit fs-4" aria-hidden="true"></i>
                                <div class="nova-stat-chip__num">{{ $totalMom }}</div>
                                <div class="nova-stat-chip__label">MoM</div>
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="#novaTargetCardTrigger" class="nova-stat-chip">
                                <i class="ki-outline ki-check-square fs-4" aria-hidden="true"></i>
                                <div class="nova-stat-chip__num">{{ $myTotalTasks - $myCompletedTasks }}</div>
                                <div class="nova-stat-chip__label">Belum Selesai</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('pages.dashboard.partials.weekly-progress-card')

        @include('pages.dashboard.partials.month-progress-card', [
            'title' => 'Penyelesaian Tugas Saya',
            'titleI18n' => null,
            'badgeLabel' => 'Personal',
            'badgeClass' => 'badge-light-primary',
            'subtitleHtml' => '<strong class="text-gray-900">' . e($myCompletedTasks) . ' dari ' . e($myTotalTasks) . '</strong> tugas selesai',
            'legendItems' => [
                ['dotClass' => 'nova-legend-dot--finished', 'i18n' => 'dashboard.legend_finished', 'label' => 'Selesai', 'count' => $myCompletedTasks],
                ['dotClass' => 'nova-legend-dot--active', 'i18n' => 'dashboard.legend_running', 'label' => 'Berjalan', 'count' => $myRunningTasks],
                ['dotClass' => 'nova-legend-dot--pending', 'i18n' => 'dashboard.legend_planning', 'label' => 'Perencanaan', 'count' => $myPlanningTasks],
            ],
            'pct' => $myTaskPct,
            'pctLabel' => 'selesai',
            'pctLabelI18n' => 'dashboard.done_label',
            'ringColor' => 'var(--nova-legend-finished)',
            'actionsHtml' => '<a href="' . e(route('project.index')) . '" class="btn btn-light btn-sm flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2 h-40px"><span data-i18n="dashboard.view_all_projects">Lihat Semua Project</span></a>'
                . '<a href="' . e(route('chatbot.index')) . '" class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center px-3 h-40px"><span>AI Support</span></a>',
        ])
    </div>

    {{-- BARIS 2: Target Proyek Saya + Tenggat Waktu Mendatang --}}
    <div class="row g-4">
        <div class="col-lg-5">
            @include('pages.dashboard.partials.target-proyek-card')
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <div class="nova-card-head">
                        <div>
                            <h2 class="nova-card-title">Tenggat Waktu Mendatang</h2>
                            <div class="text-muted fs-8">Daftar prioritas tugas Anda berdasarkan batas waktu terdekat</div>
                        </div>
                        <a href="{{ route('project.index') }}" class="btn btn-light btn-sm">
                            Lihat Project &rsaquo;
                        </a>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        @forelse ($upcomingDeadlines as $uTask)
                            <a href="{{ $uTask->project ? route('project.show', $uTask->project->id) : route('project.index') }}"
                               class="nova-list-row text-decoration-none px-3 rounded-3"
                               style="background: var(--nova-glass-surface-soft); border: 1px solid var(--nova-glass-border);">
                                <div class="min-w-0">
                                    <div class="fw-semibold text-gray-900 text-truncate">{{ $uTask->nama }}</div>
                                    <div class="text-muted fs-8 text-truncate">{{ $uTask->project?->project_name ?? '-' }}</div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <span class="badge badge-light-primary fs-9">{{ format_localized_date($uTask->deadline) }}</span>
                                    <div class="fs-9 text-muted mt-1 text-capitalize">{{ $uTask->status }}</div>
                                </div>
                            </a>
                        @empty
                            <div class="nova-empty-state py-4 text-center text-muted fs-8">
                                Semua tugas Anda sudah selesai atau belum ada tugas yang ditugaskan.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- BARIS 3: MoM Terkait --}}
    <div class="nova-dash-row align-items-stretch">
        <div class="col-12" style="grid-column: span 12;">
            @include('pages.dashboard.partials.mom-and-projects')
        </div>
    </div>

    {{-- BARIS 4: Proyek Terkait Saya --}}
    @include('pages.dashboard.partials.recent-projects-row', ['sectionTitle' => 'Proyek Terkait Saya'])
</div>
