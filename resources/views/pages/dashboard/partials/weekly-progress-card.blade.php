<div class="nova-col-weekly">
    <div
        class="card nova-card-glass nova-card-interactive h-100"
        role="button"
        tabindex="0"
        data-bs-toggle="modal"
        data-bs-target="#modalWeeklyPerformance"
        aria-label="Buka detail statistik kinerja semua role"
        data-i18n-aria="dashboard.open_role_stats_aria"
    >
        <div class="card-body d-flex flex-column justify-content-between">
            <div>
                <div class="nova-card-head mb-2">
                    <h2 class="nova-card-title" data-i18n="dashboard.weekly_progress">Progres Mingguan</h2>
                    <span class="badge badge-light-primary px-2 py-1 fs-9"><span data-i18n="dashboard.role_detail_badge">Detail Role</span> &rsaquo;</span>
                </div>

                <div class="nova-legend-row mb-2">
                    <span><span class="nova-legend-dot nova-legend-dot--primary"></span><span data-i18n="dashboard.projects">Projects</span></span>
                    <span><span class="nova-legend-dot nova-legend-dot--secondary"></span><span data-i18n="dashboard.mom_label">MoM</span></span>
                </div>
            </div>

            <div class="position-relative my-1" id="novaWeeklyChartWrap">
                <span
                    id="novaWeeklyChartTooltip"
                    class="badge rounded-pill position-absolute shadow-sm nova-weekly-tooltip"
                    style="top: {{ $weeklyChart['badgeTopPx'] }}px; left: {{ $weeklyChart['badgeLeftPct'] }}%;"
                    data-pct="{{ $activePct }}"
                    data-i18n="dashboard.active_pct"
                    data-i18n-params='@json(["pct" => $activePct])'
                >
                    {{ $activePct }}% active
                </span>

                <svg viewBox="0 0 320 112" class="w-100 nova-weekly-svg" role="img" aria-label="Grafik ringkas aktivitas mingguan" data-i18n-aria="dashboard.week_chart_aria">
                    <line x1="8" y1="92" x2="312" y2="92" stroke="var(--nova-border-subtle)" stroke-width="1" />
                    <path d="{{ $weeklyChart['momPath'] }}" fill="none" stroke="var(--nova-primary-hover)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="{{ $weeklyChart['projectPath'] }}" fill="none" stroke="var(--nova-primary)" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="{{ $weeklyChart['peakPoint']['x'] }}" cy="{{ $weeklyChart['peakPoint']['y'] }}" r="4.5" fill="var(--nova-primary)" stroke="#ffffff" stroke-width="2" />

                    @foreach ($weeklyChart['projectPoints'] as $pt)
                        <circle
                            cx="{{ $pt['x'] }}"
                            cy="{{ $pt['y'] }}"
                            r="12"
                            fill="transparent"
                            class="nova-weekly-hit"
                            data-day-label="{{ $pt['label'] }}"
                            data-day-date="{{ $pt['date'] }}"
                            data-projects="{{ $pt['projects'] }}"
                            data-moms="{{ $pt['moms'] }}"
                            data-x-pct="{{ $pt['x_pct'] }}"
                            data-top-px="{{ $pt['top_px'] }}"
                        />
                    @endforeach
                </svg>
            </div>

            <div class="nova-week-axis" aria-label="Hari dalam minggu" data-i18n-aria="dashboard.week_days_aria">
                @foreach ($weeklyChart['weekLabels'] as $idx => $dayChar)
                    <span
                        class="nova-week-axis__day {{ ($idx + 1) === $weeklyChart['todayIso'] ? 'is-today' : '' }}"
                        title="{{ $weeklyData[$idx]['label'] ?? $dayChar }}: {{ $weeklyData[$idx]['projects'] ?? 0 }} Projects, {{ $weeklyData[$idx]['moms'] ?? 0 }} MoM"
                    >
                        {{ $dayChar }}
                    </span>
                @endforeach
            </div>
        </div>
    </div>
</div>
