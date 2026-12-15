<div class="nova-col-weekly">
    <div
        class="card nova-card-glass nova-card-interactive h-100"
        role="button"
        tabindex="0"
        data-bs-toggle="modal"
        data-bs-target="#modalWeeklyPerformance"
        aria-label="Buka detail statistik kinerja semua role"
    >
        <div class="card-body d-flex flex-column justify-content-between">
            <div>
                <div class="nova-card-head mb-2">
                    <h2 class="nova-card-title" data-i18n="dashboard.weekly_progress">Progres Mingguan</h2>
                    <span class="badge badge-light-primary px-2 py-1 fs-9">Detail Role &rsaquo;</span>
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
                    style="top: {{ $weeklyChart['badgeTopPx'] }}px; left: {{ $weeklyChart['badgeLeftPct'] }}%; transform: translateX(-50%); background: var(--nova-primary); color: #ffffff; font-size: 0.72rem; font-weight: 600; padding: 0.35rem 0.75rem; pointer-events: none; white-space: nowrap; z-index: 2;"
                    data-default-text="{{ $activePct }}% active"
                >
                    {{ $activePct }}% active
                </span>

                <svg viewBox="0 0 320 112" class="w-100" style="height: 112px; overflow: visible;" role="img" aria-label="Grafik ringkas aktivitas mingguan">
                    <line x1="8" y1="92" x2="312" y2="92" stroke="rgba(28,77,141,0.10)" stroke-width="1" />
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
                            style="cursor: pointer;"
                            data-day-label="{{ $pt['label'] }}"
                            data-projects="{{ $pt['projects'] }}"
                            data-moms="{{ $pt['moms'] }}"
                            data-x-pct="{{ $pt['x_pct'] }}"
                            data-top-px="{{ $pt['top_px'] }}"
                        />
                    @endforeach
                </svg>
            </div>

            <div class="nova-week-axis" aria-label="Hari dalam minggu">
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
