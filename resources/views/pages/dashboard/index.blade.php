@extends('layouts.app')

@section('content')
@php
    $totalStatusCount = $projectStatuses->count();
    $activeCount = $projectStatuses->where('status', 'running')->count();
    $finishedCount = $projectStatuses->where('status', 'completed')->count();
    $planningCount = $projectStatuses->where('status', 'planning')->count();
    $activePct = $totalStatusCount > 0 ? (int) round(($activeCount / $totalStatusCount) * 100) : 0;
    $todayIso = now()->dayOfWeekIso; // 1 (Mon) .. 7 (Sun)
    $weekLabels = ['M', 'T', 'W', 'T', 'F', 'S', 'S'];
    $recentMoms = $monthlyMom->take(2);
    $featuredProjects = $projectStatuses->take(3);
    $momCountDisplay = $monthlyMomCount ?? $monthlyMom->count();

    // Weekly Progress Curve (Monday .. Sunday) matching Nova Dashboard design
    $weeklyProjects = array_map(fn ($d) => (int) ($d['projects'] ?? 0), $weeklyData);
    $weeklyMoms = array_map(fn ($d) => (int) ($d['moms'] ?? 0), $weeklyData);
    $hasWeeklyActivity = (max($weeklyProjects) > 0) || (max($weeklyMoms) > 0);
    $maxVal = max(array_merge($weeklyProjects, $weeklyMoms)) ?: 1;

    $projectPoints = [];
    $momPoints = [];
    // Baseline wave coordinates when week has 0 activity so card matches reference visual
    $baselineProjectY = [66, 86, 76, 68, 70, 50, 74];
    $baselineMomY     = [74, 78, 74, 62, 68, 60, 72];

    foreach ($weeklyData as $i => $day) {
        $x = 12 + ($i * 49);
        if ($hasWeeklyActivity) {
            $yProject = 84 - (($day['projects'] / $maxVal) * 52);
            $yMom = 84 - (($day['moms'] / $maxVal) * 52);
        } else {
            $yProject = $baselineProjectY[$i] ?? 74;
            $yMom = $baselineMomY[$i] ?? 72;
        }
        $projectPoints[] = [
            'x' => $x,
            'y' => round($yProject, 1),
            'projects' => (int) ($day['projects'] ?? 0),
            'moms' => (int) ($day['moms'] ?? 0),
            'label' => $day['label'] ?? ($weekLabels[$i] ?? ''),
        ];
        $momPoints[] = [
            'x' => $x,
            'y' => round($yMom, 1),
        ];
    }

    $buildSmoothPath = function (array $pts): string {
        $count = count($pts);
        if ($count === 0) return '';
        $path = 'M' . $pts[0]['x'] . ' ' . $pts[0]['y'];
        for ($i = 0; $i < $count - 1; $i++) {
            $p0 = $pts[max(0, $i - 1)];
            $p1 = $pts[$i];
            $p2 = $pts[$i + 1];
            $p3 = $pts[min($count - 1, $i + 2)];
            $cp1x = round($p1['x'] + ($p2['x'] - $p0['x']) / 6, 1);
            $cp1y = round($p1['y'] + ($p2['y'] - $p0['y']) / 6, 1);
            $cp2x = round($p2['x'] - ($p3['x'] - $p1['x']) / 6, 1);
            $cp2y = round($p2['y'] - ($p3['y'] - $p1['y']) / 6, 1);
            $path .= " C{$cp1x} {$cp1y}, {$cp2x} {$cp2y}, {$p2['x']} {$p2['y']}";
        }
        return $path;
    };

    $projectPath = $buildSmoothPath($projectPoints);
    $momPath = $buildSmoothPath($momPoints);

    // Peak point for highlight marker & pill badge
    $peakIndex = 0;
    $lowestY = 999;
    foreach ($projectPoints as $idx => $pt) {
        if ($pt['y'] < $lowestY) {
            $lowestY = $pt['y'];
            $peakIndex = $idx;
        }
    }
    $peakPoint = $projectPoints[$peakIndex] ?? ['x' => 257, 'y' => 50];
    $badgeLeftPct = round(($peakPoint['x'] / 320) * 100, 1);
    $badgeTopPx = max(2, (int) round($peakPoint['y'] - 34));
@endphp

<div class="d-flex flex-column gap-4">
    {{-- BARIS 1: Overall Information (Dark), Progres Mingguan (Glass), Month Progress (White) --}}
    <div class="nova-dash-row">
        {{-- 1. Overall Information (Dark Card) --}}
        <div class="nova-col-overall">
            <div class="card nova-card-dark h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="nova-card-head">
                            <h2 class="nova-card-title text-white" data-i18n="dashboard.overall_info">Informasi Keseluruhan</h2>
                            <div class="d-flex align-items-center gap-2">
                                <a href="{{ route('project.index') }}" class="text-white opacity-75 text-decoration-none" title="Lihat semua project" aria-label="Lihat semua project">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
                                        <line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/>
                                    </svg>
                                </a>
                            </div>
                        </div>

                        <div class="nova-big-metrics">
                            <div class="nova-big-metric">
                                <span class="nova-big-metric__num">{{ $totalMom }}</span>
                                <span class="nova-big-metric__label" data-i18n="dashboard.mom_recorded">Minutes of Meeting tercatat</span>
                            </div>
                            <div class="nova-big-metric">
                                <span class="nova-big-metric__num">{{ $overdueTasks }}</span>
                                <span class="nova-big-metric__label" data-i18n="dashboard.tasks_overdue">tugas melewati tenggat</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-4">
                            <a href="{{ route('project.index') }}" class="nova-stat-chip nova-stat-chip--active">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3" fill="currentColor"/>
                                </svg>
                                <div class="nova-stat-chip__num">{{ $totalProjects }}</div>
                                <div class="nova-stat-chip__label" data-i18n="dashboard.projects">Proyek</div>
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="{{ route('minutes-of-meeting.index') }}" class="nova-stat-chip">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-dasharray="4 3" aria-hidden="true">
                                    <circle cx="12" cy="12" r="8"/>
                                </svg>
                                <div class="nova-stat-chip__num">{{ $pendingTasks }}</div>
                                <div class="nova-stat-chip__label" data-i18n="dashboard.pending">Tertunda</div>
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="{{ route('project.index', ['status' => 'completed']) }}" class="nova-stat-chip">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5" fill="currentColor"/>
                                </svg>
                                <div class="nova-stat-chip__num">{{ $finishedCount }}</div>
                                <div class="nova-stat-chip__label" data-i18n="dashboard.finished">Selesai</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Progres Mingguan (Glass Card - sesuai foto) --}}
        <div class="nova-col-weekly">
            <div class="card nova-card-glass h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="nova-card-head mb-2">
                            <h2 class="nova-card-title" data-i18n="dashboard.weekly_progress">Progres Mingguan</h2>
                            <span class="text-muted" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/>
                                </svg>
                            </span>
                        </div>

                        <div class="nova-legend-row mb-2">
                            <span><span class="nova-legend-dot" style="background: var(--nova-primary);"></span>Projects</span>
                            <span><span class="nova-legend-dot" style="background: var(--nova-primary-hover);"></span>MoM</span>
                        </div>
                    </div>

                    <div class="position-relative my-1" id="novaWeeklyChartWrap">
                        <span
                            id="novaWeeklyChartTooltip"
                            class="badge rounded-pill position-absolute shadow-sm"
                            style="top: {{ $badgeTopPx }}px; left: {{ $badgeLeftPct }}%; transform: translateX(-50%); background: var(--nova-primary); color: #ffffff; font-size: 0.72rem; font-weight: 600; padding: 0.35rem 0.75rem; pointer-events: none; white-space: nowrap; z-index: 2;"
                            data-default-text="{{ $activePct }}% active"
                        >
                            {{ $activePct }}% active
                        </span>

                        <svg viewBox="0 0 320 112" class="w-100" style="height: 112px; overflow: visible;" role="img" aria-label="Grafik ringkas aktivitas mingguan">
                            {{-- Subtle reference baseline --}}
                            <line x1="8" y1="92" x2="312" y2="92" stroke="rgba(28,77,141,0.10)" stroke-width="1" />

                            {{-- MoM curve (secondary blue) --}}
                            <path d="{{ $momPath }}" fill="none" stroke="var(--nova-primary-hover)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>

                            {{-- Projects curve (primary blue) --}}
                            <path d="{{ $projectPath }}" fill="none" stroke="var(--nova-primary)" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>

                            {{-- Highlight node on peak --}}
                            <circle cx="{{ $peakPoint['x'] }}" cy="{{ $peakPoint['y'] }}" r="4.5" fill="var(--nova-primary)" stroke="#ffffff" stroke-width="2" />

                            {{-- Interactive hover hit-targets per day --}}
                            @foreach ($projectPoints as $idx => $pt)
                                <circle
                                    cx="{{ $pt['x'] }}"
                                    cy="{{ $pt['y'] }}"
                                    r="12"
                                    fill="transparent"
                                    class="nova-weekly-hit"
                                    style="cursor: pointer;"
                                    data-day-label="{{ $pt['label'] }}"
                                    data-projects="{{ $pt['projects'] }}"
                                    data-moms="{{ $pt['moms'] }}"
                                    data-x-pct="{{ round(($pt['x'] / 320) * 100, 1) }}"
                                    data-top-px="{{ max(2, (int) round($pt['y'] - 34)) }}"
                                />
                            @endforeach
                        </svg>
                    </div>

                    <div class="nova-week-axis" aria-label="Hari dalam minggu">
                        @foreach ($weekLabels as $idx => $dayChar)
                            <span
                                class="nova-week-axis__day {{ ($idx + 1) === $todayIso ? 'is-today' : '' }}"
                                title="{{ $weeklyData[$idx]['label'] ?? $dayChar }}: {{ $weeklyData[$idx]['projects'] ?? 0 }} Projects, {{ $weeklyData[$idx]['moms'] ?? 0 }} MoM"
                            >
                                {{ $dayChar }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Month Progress (White Card) --}}
        <div class="nova-col-month">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="nova-card-head mb-1">
                            <h2 class="nova-card-title" data-i18n="dashboard.month_progress">Progres Bulan Ini</h2>
                            <span class="text-muted" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>
                                </svg>
                            </span>
                        </div>
                        <p class="text-muted fs-8 mb-3">
                            <strong class="text-gray-900">{{ $momCountDisplay }} MoM</strong> pada {{ now()->format('F Y') }}
                        </p>
                    </div>

                    <div class="d-flex align-items-center justify-content-between gap-3 my-1">
                        <div class="d-flex flex-column gap-2 fs-8 text-secondary">
                            <div><span class="nova-legend-dot" style="background: var(--nova-primary);"></span>Active ({{ $activeCount }})</div>
                            <div><span class="nova-legend-dot" style="background: var(--nova-primary-hover);"></span>Finished ({{ $finishedCount }})</div>
                            <div><span class="nova-legend-dot" style="background: #9cb8db;"></span>Pending ({{ $planningCount }})</div>
                        </div>

                        @php
                            $circumference = 2 * 3.14159 * 38;
                            $strokeDash = $circumference * ($activePct / 100);
                        @endphp
                        <div class="position-relative d-inline-flex align-items-center justify-content-center" style="width: 104px; height: 104px;">
                            <svg width="104" height="104" viewBox="0 0 100 100" aria-hidden="true">
                                <circle cx="50" cy="50" r="38" fill="none" stroke="var(--nova-surface-subtle)" stroke-width="7"/>
                                <circle cx="50" cy="50" r="29" fill="none" stroke="var(--nova-surface-muted)" stroke-width="5"/>
                                <circle cx="50" cy="50" r="38" fill="none" stroke="var(--nova-primary)" stroke-width="7"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ number_format($strokeDash, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                    transform="rotate(-90 50 50)"/>
                            </svg>
                            <div class="position-absolute text-center">
                                <div class="fw-bold text-gray-900 fs-5 lh-1">{{ $activePct }}%</div>
                                <div class="text-muted" style="font-size: 0.65rem;">active</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 mt-3">
                        <a href="{{ route('minutes-of-meeting.index') }}" class="nova-icon-circle text-decoration-none" style="background: var(--nova-surface-dark); color: #fff; border-color: transparent;" title="Lihat Semua MoM" aria-label="Lihat Semua MoM">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
                                <line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/>
                            </svg>
                        </a>
                        @if (auth()->check() && in_array(auth()->user()->role, ['admin', 'manager'], true))
                            <a href="{{ route('manager-report') }}" class="btn btn-light btn-sm flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2 h-40px">
                                <span data-i18n="nav.manager_report">Manager Report</span>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>
                                </svg>
                            </a>
                        @else
                            <a href="{{ route('project.index') }}" class="btn btn-light btn-sm flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2 h-40px">
                                <span data-i18n="dashboard.view_all_projects">Lihat Semua Project</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- BARIS 2: Project Checklist (1 kolom) + MoM Bulan Ini (2 kolom, 3 slot kartu) --}}
    <div class="nova-dash-row align-items-stretch">
        <div class="nova-col-goals">
            <div class="card h-100">
                <div class="card-body">
                    <div class="nova-card-head">
                        <h2 class="nova-card-title" data-i18n="dashboard.project_goals">Target Proyek:</h2>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge badge-light-primary px-3 py-2">{{ $finishedCount }}/{{ $totalStatusCount }}</span>
                            <a href="{{ route('project.index') }}" class="text-muted text-decoration-none" title="Kelola Project" aria-label="Kelola Project">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                </svg>
                            </a>
                        </div>
                    </div>

                    @if ($projectStatuses->count() > 0)
                        <div class="d-flex flex-column">
                            @foreach ($projectStatuses->take(4) as $proj)
                                @php $isDone = $proj->status === 'completed'; @endphp
                                <a href="{{ route('project.show', $proj->id) }}" class="nova-goal-item text-decoration-none {{ $isDone ? '' : 'is-pending' }}">
                                    <span class="nova-goal-check {{ $isDone ? 'is-done' : '' }}" aria-hidden="true">
                                        @if ($isDone)
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                        @endif
                                    </span>
                                    <span class="text-truncate fw-medium">{{ $proj->project_name }}</span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="nova-empty-state py-4">
                            <p class="mb-0 fs-7" data-i18n="dashboard.no_projects">Belum ada project terdaftar.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="nova-col-tasks d-flex flex-column">
            <div class="d-flex align-items-center justify-content-between mb-3 px-1">
                <h2 class="nova-card-title" data-i18n="dashboard.mom_this_month" data-i18n-params='@json(["count" => $momCountDisplay])'>MoM Bulan Ini ({{ $momCountDisplay }})</h2>
                <a href="{{ route('minutes-of-meeting.index') }}" class="text-muted text-decoration-none fw-medium fs-7 d-inline-flex align-items-center gap-1">
                    <span data-i18n="dashboard.open_archive">Buka arsip</span>
                    <span aria-hidden="true">&rsaquo;</span>
                </a>
            </div>

            <div class="nova-task-cards flex-grow-1">
                @forelse ($recentMoms as $idx => $mom)
                    <div class="nova-task-note {{ $idx === 0 ? 'nova-task-note--tilted' : '' }}">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="text-gray-900" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/>
                                </svg>
                            </span>
                            <a href="{{ route('minutes-of-meeting.show', $mom->id) }}" class="text-gray-900 text-decoration-none fw-bold fs-5 lh-1" title="Detail MoM" aria-label="Detail {{ $mom->topic }}">
                                &hellip;
                            </a>
                        </div>

                        <div class="mb-3">
                            <a href="{{ route('minutes-of-meeting.show', $mom->id) }}" class="text-gray-900 text-decoration-none fw-semibold fs-6 d-block mb-1">
                                {{ \Illuminate\Support\Str::limit($mom->topic, 46) }}
                            </a>
                            <div class="text-muted fs-8 text-truncate">
                                {{ $mom->project->project_name ?? '-' }}
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between pt-2">
                            <span class="text-muted fs-8 fw-medium">
                                {{ format_localized_date($mom->meeting_date) }} &bull; {{ $mom->meeting_time ? \Carbon\Carbon::parse($mom->meeting_time)->format('H:i') : '-' }}
                            </span>
                            <a href="{{ route('minutes-of-meeting.show', $mom->id) }}"
                               class="d-inline-flex align-items-center justify-content-center rounded-3 text-decoration-none"
                               style="width: 34px; height: 34px; {{ $idx === 0 ? 'background: var(--nova-surface-dark); color: #fff;' : 'background: var(--nova-surface-muted); color: var(--nova-text-primary);' }}"
                               aria-label="Buka MoM {{ $mom->topic }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="nova-task-note justify-content-center align-items-center text-center">
                        <div class="text-muted fs-7" data-i18n="dashboard.no_mom_month">Tidak ada MoM bulan ini</div>
                    </div>
                @endforelse

                <a href="{{ route('minutes-of-meeting.create') }}" class="nova-task-add">
                    <span class="fs-4 lh-1">+</span>
                    <span data-i18n="dashboard.add_mom">Tambah MoM</span>
                </a>
            </div>
        </div>
    </div>

    {{-- BARIS 3: Last Projects (3 Dark Cards) --}}
    <div>
        <div class="d-flex align-items-center justify-content-between mb-3 px-1">
            <h2 class="nova-card-title" data-i18n="dashboard.last_projects">Proyek Terakhir</h2>
            <a href="{{ route('project.index') }}" class="text-muted text-decoration-none fw-medium fs-7 d-inline-flex align-items-center gap-1">
                <span data-i18n="dashboard.view_all">Lihat semua</span>
                <span aria-hidden="true">&rsaquo;</span>
            </a>
        </div>

        @if ($featuredProjects->count() > 0)
            <div class="row g-4">
                @foreach ($featuredProjects as $project)
                    @php
                        $isFinished = $project->status === 'completed';
                        $ringPct = $project->progress > 0
                            ? (int) $project->progress
                            : ($isFinished ? 100 : ($project->status === 'running' ? 65 : 25));
                        $ringCirc = 2 * 3.14159 * 14;
                        $ringDash = $ringCirc * ($ringPct / 100);
                    @endphp
                    <div class="col-lg-4 col-md-6">
                        <a href="{{ route('project.show', $project->id) }}" class="nova-project-tile">
                            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                                <div>
                                    <h3 class="text-white fw-semibold fs-5 mb-1">{{ $project->project_name }}</h3>
                                    <div class="d-inline-flex align-items-center gap-2 fs-8" style="color: var(--nova-text-on-dark-muted);">
                                        <span class="rounded-circle d-inline-block" style="width: 6px; height: 6px; background: {{ $isFinished ? '#22c55e' : ($project->status === 'running' ? '#4988C4' : '#9cb8db') }};"></span>
                                        <span data-i18n="project.status_{{ $project->status }}">{{ ucfirst($project->status) }}</span>
                                    </div>
                                </div>

                                <div class="position-relative d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                    <svg width="36" height="36" viewBox="0 0 36 36" aria-hidden="true">
                                        <circle cx="18" cy="18" r="14" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="3"/>
                                        <circle cx="18" cy="18" r="14" fill="none" stroke="#ffffff" stroke-width="3"
                                            stroke-linecap="round"
                                            stroke-dasharray="{{ number_format($ringDash, 2, '.', '') }} {{ number_format($ringCirc, 2, '.', '') }}"
                                            transform="rotate(-90 18 18)"/>
                                    </svg>
                                </div>
                            </div>

                            <div class="fs-8" style="color: var(--nova-text-on-dark-muted);">
                                @if ($project->minutes_of_meetings_max_meeting_date)
                                    <strong class="text-white fw-medium" data-i18n="dashboard.last_meeting">Meeting terakhir:</strong>
                                    {{ format_localized_date($project->minutes_of_meetings_max_meeting_date) }}
                                @else
                                    <span data-i18n="dashboard.no_meeting">Belum ada meeting terjadwal</span>
                                @endif
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            <div class="card">
                <div class="card-body nova-empty-state">
                    <p class="mb-0" data-i18n="dashboard.no_projects">Belum ada project.</p>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<div class="d-none" data-nova-page="dashboard-index"></div>
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['dashboard-index'] = function(pageEl) {
    if (!pageEl || pageEl.dataset.novaPageInit === 'true') return;
    pageEl.dataset.novaPageInit = 'true';

    const tooltip = document.getElementById('novaWeeklyChartTooltip');
    const wrap = document.getElementById('novaWeeklyChartWrap');
    if (!tooltip || !wrap) return;

    const defaultText = tooltip.dataset.defaultText || tooltip.textContent;
    const defaultLeft = tooltip.style.left;
    const defaultTop = tooltip.style.top;

    wrap.querySelectorAll('.nova-weekly-hit').forEach((circle) => {
        circle.addEventListener('mouseenter', () => {
            const label = circle.dataset.dayLabel || '';
            const projects = circle.dataset.projects || '0';
            const moms = circle.dataset.moms || '0';
            tooltip.textContent = `${label}: ${projects}P • ${moms} MoM`;
            tooltip.style.left = (circle.dataset.xPct || 50) + '%';
            tooltip.style.top = (circle.dataset.topPx || 10) + 'px';
        });
    });

    wrap.addEventListener('mouseleave', () => {
        tooltip.textContent = defaultText;
        tooltip.style.left = defaultLeft;
        tooltip.style.top = defaultTop;
    });
};
</script>
@endpush
