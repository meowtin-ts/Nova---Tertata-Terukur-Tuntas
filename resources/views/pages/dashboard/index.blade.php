@extends('layouts.app')

@section('content')
@php
    $roleKey = in_array($user->role ?? 'staff', ['admin', 'manager', 'staff'], true) ? $user->role : 'staff';

    $totalStatusCount = $projectStatuses->count();
    $activeCount = $projectStatuses->where('status', 'running')->count();
    $finishedCount = $projectStatuses->where('status', 'completed')->count();
    $planningCount = $projectStatuses->where('status', 'planning')->count();
    $activePct = $totalStatusCount > 0 ? (int) round(($activeCount / $totalStatusCount) * 100) : 0;
    $todayIso = now()->dayOfWeekIso;
    $weekLabels = ['M', 'T', 'W', 'T', 'F', 'S', 'S'];
    $recentMoms = $monthlyMom->take(2);
    $featuredProjects = $projectStatuses->take(3);
    $momCountDisplay = $monthlyMomCount ?? $monthlyMom->count();

    // Weekly Progress Curve (Monday .. Sunday)
    $weeklyProjects = array_map(fn ($d) => (int) ($d['projects'] ?? 0), $weeklyData);
    $weeklyMoms = array_map(fn ($d) => (int) ($d['moms'] ?? 0), $weeklyData);
    $hasWeeklyActivity = (max($weeklyProjects) > 0) || (max($weeklyMoms) > 0);
    $maxVal = max(array_merge($weeklyProjects, $weeklyMoms)) ?: 1;

    $projectPoints = [];
    $momPoints = [];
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

@include('pages.dashboard.partials.' . $roleKey)

@endsection

@push('modals')
    @include('pages.dashboard.partials.modals')
@endpush

@push('scripts')
<div class="d-none" data-nova-page="dashboard-index"></div>
<script id="novaRolePerformanceData" type="application/json">@json($rolePerformanceStats)</script>
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['dashboard-index'] = function(pageEl) {
    if (!pageEl || pageEl.dataset.novaPageInit === 'true') return;
    pageEl.dataset.novaPageInit = 'true';

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "{{ csrf_token() }}";

    // 1. Weekly SVG Chart Hover Tooltips
    const tooltip = document.getElementById('novaWeeklyChartTooltip');
    const wrap = document.getElementById('novaWeeklyChartWrap');
    if (tooltip && wrap) {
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
    }

    // 2. Role Performance Modal Filtering ("Semua", "Admin", "Manager", "Staff", "Semua Role Kecuali Admin") + ApexCharts
    let roleStats = [];
    try {
        roleStats = JSON.parse(document.getElementById('novaRolePerformanceData')?.textContent || '[]');
    } catch (_) {}

    let activeRoleFilter = 'all';
    let rolePerformanceChart = null;
    const weeklyModalEl = document.getElementById('modalWeeklyPerformance');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function destroyRoleChart() {
        if (rolePerformanceChart) {
            try { rolePerformanceChart.destroy(); } catch (_) {}
            rolePerformanceChart = null;
        }
    }

    function renderRoleStats(filterKey) {
        activeRoleFilter = filterKey || 'all';
        const filtered = roleStats.filter((item) => {
            if (activeRoleFilter === 'all') return true;
            if (activeRoleFilter === 'except_admin') return item.role !== 'admin';
            return item.role === activeRoleFilter;
        });

        const totalProjects = filtered.reduce((acc, r) => acc + (r.projects_count || 0), 0);
        const totalMoms = filtered.reduce((acc, r) => acc + (r.moms_count || 0), 0);
        const totalTasks = filtered.reduce((acc, r) => acc + (r.total_tasks || 0), 0);
        const completedTasks = filtered.reduce((acc, r) => acc + (r.completed_tasks || 0), 0);
        const avgRate = totalTasks > 0 ? Math.round((completedTasks / totalTasks) * 100) : 0;

        const usersEl = document.getElementById('statRoleUsers');
        const projEl = document.getElementById('statRoleProjects');
        const momsEl = document.getElementById('statRoleMoms');
        const rateEl = document.getElementById('statRoleRate');
        if (usersEl) usersEl.textContent = String(filtered.length);
        if (projEl) projEl.textContent = String(totalProjects);
        if (momsEl) momsEl.textContent = String(totalMoms);
        if (rateEl) rateEl.textContent = `${avgRate}%`;

        const chartEl = document.getElementById('novaRolePerformanceChart');
        const emptyEl = document.getElementById('novaRolePerformanceEmpty');
        if (!chartEl) return;

        destroyRoleChart();

        if (filtered.length === 0) {
            chartEl.classList.add('d-none');
            emptyEl?.classList.remove('d-none');
            return;
        }

        chartEl.classList.remove('d-none');
        emptyEl?.classList.add('d-none');

        if (typeof window.ApexCharts === 'undefined' || !weeklyModalEl?.classList.contains('show')) return;

        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const foreColor = isDark ? '#c2d7f0' : '#2b4a70';
        const gridColor = isDark ? 'rgba(73, 136, 196, 0.22)' : 'rgba(28, 77, 141, 0.14)';
        const seriesColors = isDark
            ? ['#4988C4', '#79afe3', '#a6c8eb', '#3ec97d']
            : ['#0f2854', '#1C4D8D', '#4988C4', '#1f8b4c'];

        const categories = filtered.map((u) => `${u.name} (${String(u.role || '').toUpperCase()})`);
        const options = {
            chart: {
                type: 'line',
                height: 350,
                background: 'transparent',
                foreColor,
                toolbar: { show: false },
                zoom: { enabled: false },
                animations: { enabled: true, speed: 350 },
                fontFamily: 'Inter, system-ui, sans-serif',
            },
            theme: { mode: isDark ? 'dark' : 'light' },
            colors: seriesColors,
            series: [
                { name: 'Proyek', data: filtered.map((u) => u.projects_count || 0) },
                { name: 'MoM', data: filtered.map((u) => u.moms_count || 0) },
                { name: 'Tugas Selesai', data: filtered.map((u) => u.completed_tasks || 0) },
                { name: 'Selesai Minggu Ini', data: filtered.map((u) => u.weekly_completed || 0) },
            ],
            dataLabels: { enabled: false },
            stroke: {
                curve: 'smooth',
                width: 3,
            },
            markers: {
                size: 5,
                strokeWidth: 2,
                hover: { size: 7 },
            },
            xaxis: {
                type: 'category',
                categories,
                axisBorder: { color: gridColor },
                axisTicks: { color: gridColor },
                labels: {
                    trim: true,
                    maxHeight: 90,
                    style: { fontSize: '12px', fontWeight: 600 },
                },
            },
            yaxis: {
                min: 0,
                forceNiceScale: true,
                labels: {
                    formatter: (val) => String(Math.round(val)),
                },
            },
            grid: {
                borderColor: gridColor,
                strokeDashArray: 4,
            },
            legend: {
                position: 'top',
                horizontalAlign: 'left',
                fontWeight: 600,
                markers: { size: 6, shape: 'circle' },
            },
            tooltip: {
                theme: isDark ? 'dark' : 'light',
                shared: true,
                intersect: false,
                custom: ({ dataPointIndex }) => {
                    const u = filtered[dataPointIndex];
                    if (!u) return '';
                    return `
                        <div class="p-3 fs-8" style="min-width: 210px;">
                            <div class="fw-bold mb-1">${escapeHtml(u.name)}</div>
                            <div class="text-muted mb-2">${escapeHtml(u.email)} &bull; ${escapeHtml(String(u.role || '').toUpperCase())}</div>
                            <div class="d-flex justify-content-between gap-3"><span>Proyek:</span><strong>${u.projects_count || 0}</strong></div>
                            <div class="d-flex justify-content-between gap-3"><span>MoM:</span><strong>${u.moms_count || 0}</strong></div>
                            <div class="d-flex justify-content-between gap-3"><span>Tugas Selesai:</span><strong>${u.completed_tasks || 0}/${u.total_tasks || 0}</strong></div>
                            <div class="d-flex justify-content-between gap-3"><span>Minggu Ini:</span><strong>+${u.weekly_completed || 0}</strong></div>
                            <div class="d-flex justify-content-between gap-3 mt-1 pt-1" style="border-top: 1px solid var(--nova-glass-border);"><span>Tingkat Kinerja:</span><strong>${u.completion_rate || 0}%</strong></div>
                        </div>
                    `;
                },
            },
        };

        rolePerformanceChart = new window.ApexCharts(chartEl, options);
        rolePerformanceChart.render();
    }

    const filterGroup = document.getElementById('novaRoleFilterGroup');
    if (filterGroup) {
        renderRoleStats('all');
        filterGroup.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-role-filter]');
            if (!btn) return;
            filterGroup.querySelectorAll('[data-role-filter]').forEach((b) => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            renderRoleStats(btn.dataset.roleFilter || 'all');
        });
    }

    weeklyModalEl?.addEventListener('shown.bs.modal', () => {
        renderRoleStats(activeRoleFilter);
    });

    const onThemeChange = () => {
        if (weeklyModalEl?.classList.contains('show')) {
            renderRoleStats(activeRoleFilter);
        }
    };
    window.addEventListener('nova:theme-change', onThemeChange);
    document.addEventListener('turbo:before-cache', () => {
        destroyRoleChart();
        window.removeEventListener('nova:theme-change', onThemeChange);
    }, { once: true });

    // 3. Target Proyek Direct Checklist (Silent DB Sync, Strikethrough & Move Completed to Bottom)
    const previewContainer = document.getElementById('novaTargetCardPreview');
    const cardCounter = document.getElementById('novaTargetCardCounter');
    const checkIconSvg = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';

    function syncTargetCardOrderAndCounter() {
        if (!previewContainer) return;
        const items = Array.from(previewContainer.querySelectorAll('.nova-goal-item'));
        const activeItems = items.filter((el) => el.dataset.taskStatus !== 'completed');
        const completedItems = items.filter((el) => el.dataset.taskStatus === 'completed');

        previewContainer.innerHTML = '';
        activeItems.forEach((el) => previewContainer.appendChild(el));
        completedItems.forEach((el) => previewContainer.appendChild(el));

        if (cardCounter) {
            cardCounter.textContent = `${completedItems.length}/${items.length}`;
        }
    }

    function applyGoalItemState(row, nextStatus) {
        const isCompleted = nextStatus === 'completed';
        row.dataset.taskStatus = nextStatus;
        row.classList.toggle('is-completed', isCompleted);
        row.classList.toggle('is-pending', !isCompleted);

        const btn = row.querySelector('.js-preview-toggle-task');
        if (btn) {
            btn.setAttribute('aria-pressed', isCompleted ? 'true' : 'false');
            const box = btn.querySelector('.nova-goal-check');
            if (box) {
                box.classList.toggle('is-done', isCompleted);
                box.innerHTML = isCompleted ? checkIconSvg : '';
            }
        }
    }

    async function toggleTargetTask(taskId) {
        if (!previewContainer || !taskId) return;
        const row = previewContainer.querySelector(`.nova-goal-item[data-task-id="${CSS.escape(String(taskId))}"]`);
        if (!row || row.dataset.busy === 'true') return;

        const prevStatus = row.dataset.taskStatus || 'running';
        const wasCompleted = prevStatus === 'completed';
        const nextCompleted = !wasCompleted;

        if (!wasCompleted && (prevStatus === 'planning' || prevStatus === 'running')) {
            row.dataset.prevStatus = prevStatus;
        }
        const restoreCandidate = (row.dataset.prevStatus === 'planning' || row.dataset.prevStatus === 'running')
            ? row.dataset.prevStatus
            : 'running';
        const optimisticStatus = nextCompleted ? 'completed' : restoreCandidate;

        row.dataset.busy = 'true';
        const btn = row.querySelector('.js-preview-toggle-task');
        if (btn) btn.disabled = true;

        applyGoalItemState(row, optimisticStatus);
        syncTargetCardOrderAndCounter();

        try {
            const res = await fetch(`{{ url('/dashboard/targets') }}/${taskId}/toggle`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ completed: nextCompleted }),
            });

            const data = await res.json();
            if (!res.ok || !data.status) {
                throw new Error('Failed');
            }

            const serverStatus = data.task_status || optimisticStatus;
            if (serverStatus === 'planning' || serverStatus === 'running') {
                row.dataset.prevStatus = serverStatus;
            }
            applyGoalItemState(row, serverStatus);
            syncTargetCardOrderAndCounter();
        } catch (_) {
            applyGoalItemState(row, prevStatus);
            syncTargetCardOrderAndCounter();
        } finally {
            row.dataset.busy = 'false';
            if (btn) btn.disabled = false;
        }
    }

    previewContainer?.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-preview-toggle-task');
        if (!btn) return;
        e.preventDefault();
        toggleTargetTask(btn.dataset.taskId);
    });

    previewContainer?.addEventListener('keydown', (e) => {
        const btn = e.target.closest('.js-preview-toggle-task');
        if (!btn) return;
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            toggleTargetTask(btn.dataset.taskId);
        }
    });

    // Keyboard accessibility for clickable dashboard cards (skip nested interactive elements)
    document.querySelectorAll('.nova-card-interactive[role="button"]').forEach((card) => {
        card.addEventListener('keydown', (e) => {
            if (e.target.closest('button, a, input, select, textarea, .js-preview-toggle-task')) return;
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                card.click();
            }
        });
    });
};
</script>
@endpush
