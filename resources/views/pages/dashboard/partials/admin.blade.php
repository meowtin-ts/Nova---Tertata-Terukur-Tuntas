{{-- ADMIN DASHBOARD: Tata Kelola Sistem, Klien, Portofolio Proyek & Performa Seluruh Role --}}
<div class="d-flex flex-column gap-4" data-role-dashboard="admin">
    {{-- BARIS 1: Kontrol Sistem (Dark Glass), Progres Mingguan (Klik Modal), Progres Bulan Ini --}}
    <div class="nova-dash-row">
        <div class="nova-col-overall">
            <div class="card nova-card-dark h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="nova-card-head">
                            <div>
                                <span class="badge bg-white bg-opacity-10 text-white fs-9 mb-1">Admin Control Center</span>
                                <h2 class="nova-card-title text-white" data-i18n="dashboard.overall_info">Informasi Keseluruhan</h2>
                            </div>
                            <a href="{{ route('user-management') }}" class="text-white opacity-75 text-decoration-none" title="Kelola Pengguna" aria-label="Kelola Pengguna">
                                <i class="ki-outline ki-user-square fs-3 text-white" aria-hidden="true"></i>
                            </a>
                        </div>

                        <div class="nova-big-metrics">
                            <div class="nova-big-metric">
                                <span class="nova-big-metric__num">{{ $totalUsers }}</span>
                                <span class="nova-big-metric__label">Akun Pengguna Terdaftar</span>
                            </div>
                            <div class="nova-big-metric">
                                <span class="nova-big-metric__num">{{ $overdueTasks }}</span>
                                <span class="nova-big-metric__label" data-i18n="dashboard.tasks_overdue">tugas melewati tenggat</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-4">
                            <a href="{{ route('client') }}" class="text-white text-decoration-none d-flex flex-column align-items-center gap-1" title="Ringkasan Client" aria-label="Ringkasan Client">
                                <i class="ki-outline ki-address-book fs-3" aria-hidden="true"></i>
                                <span class="fs-9 opacity-90">Client</span>
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="{{ route('project.index') }}" class="text-white text-decoration-none d-flex flex-column align-items-center gap-1" title="Proyek" aria-label="Proyek">
                                <i class="ki-outline ki-financial-schedule fs-3" aria-hidden="true"></i>
                                <span class="fs-9 opacity-90">Proyek</span>
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="{{ route('project.index', ['status' => 'completed']) }}" class="text-white text-decoration-none d-flex flex-column align-items-center gap-1" title="Selesai" aria-label="Selesai">
                                <i class="ki-outline ki-check-circle fs-3" aria-hidden="true"></i>
                                <span class="fs-9 opacity-90">Selesai</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('pages.dashboard.partials.weekly-progress-card')

        <div class="nova-col-month">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="nova-card-head mb-1">
                            <h2 class="nova-card-title" data-i18n="dashboard.month_progress">Progres Bulan Ini</h2>
                            <span class="badge badge-light-warning fs-9">Seluruh Sistem</span>
                        </div>
                        <p class="text-muted fs-8 mb-3">
                            <strong class="text-gray-900">{{ $momCountDisplay }} MoM</strong> pada {{ now()->format('F Y') }}
                        </p>
                    </div>

                    <div class="d-flex align-items-center justify-content-between gap-3 my-1">
                        <div class="nova-month-legend d-flex flex-column gap-2 fs-8">
                            <div class="nova-month-legend__item">
                                <span class="nova-legend-dot nova-legend-dot--active" aria-hidden="true"></span>
                                <span><span data-i18n="dashboard.legend_active">Aktif</span> ({{ $activeCount }})</span>
                            </div>
                            <div class="nova-month-legend__item">
                                <span class="nova-legend-dot nova-legend-dot--finished" aria-hidden="true"></span>
                                <span><span data-i18n="dashboard.legend_finished">Selesai</span> ({{ $finishedCount }})</span>
                            </div>
                            <div class="nova-month-legend__item">
                                <span class="nova-legend-dot nova-legend-dot--pending" aria-hidden="true"></span>
                                <span><span data-i18n="dashboard.legend_pending">Tertunda</span> ({{ $planningCount }})</span>
                            </div>
                        </div>

                        @php
                            $circumference = 2 * 3.14159 * 38;
                            $strokeDash = $circumference * ($activePct / 100);
                        @endphp
                        <div class="position-relative d-inline-flex align-items-center justify-content-center" style="width: 104px; height: 104px;">
                            <svg width="104" height="104" viewBox="0 0 100 100" aria-hidden="true">
                                <circle cx="50" cy="50" r="38" fill="none" stroke="var(--nova-surface-subtle)" stroke-width="7"/>
                                <circle cx="50" cy="50" r="29" fill="none" stroke="var(--nova-surface-muted)" stroke-width="5"/>
                                <circle cx="50" cy="50" r="38" fill="none" stroke="var(--nova-legend-active)" stroke-width="7"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ number_format($strokeDash, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                    transform="rotate(-90 50 50)"/>
                            </svg>
                            <div class="position-absolute text-center">
                                <div class="fw-bold text-gray-900 fs-5 lh-1">{{ $activePct }}%</div>
                                <div class="text-muted" style="font-size: 0.65rem;" data-i18n="dashboard.active_label">aktif</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 mt-3">
                        <a href="{{ route('user-management') }}" class="btn btn-light btn-sm flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2 h-40px">
                            <span>User Management</span>
                        </a>
                        <a href="{{ route('manager-report') }}" class="btn btn-primary btn-sm flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2 h-40px">
                            <span data-i18n="nav.manager_report">Manager Report</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- BARIS 2: Client Overview (Ditempatkan sebelum widget Project) + Tata Kelola Role Sistem --}}
    <div class="row g-4">
        <div class="col-lg-5">
            @include('pages.dashboard.partials.client-overview-card')
        </div>
        <div class="col-lg-7">
            <div class="card nova-card-interactive h-100" role="button" tabindex="0" data-bs-toggle="modal" data-bs-target="#modalWeeklyPerformance">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="nova-card-head">
                            <div>
                                <h2 class="nova-card-title">Distribusi Akun & Tata Kelola Role</h2>
                                <div class="text-muted fs-8">Klik untuk melihat statistik kinerja per role secara detail</div>
                            </div>
                            <a href="{{ route('user-management') }}" class="btn btn-light btn-sm" onclick="event.stopPropagation();">Kelola Akun</a>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-4">
                                <div class="p-3 rounded-4 text-center" style="background: var(--nova-glass-surface-soft); border: 1px solid var(--nova-glass-border);">
                                    <span class="badge badge-light-warning mb-2">ADMIN</span>
                                    <div class="fs-2 fw-bold">{{ $roleCounts['admin'] ?? 0 }}</div>
                                    <div class="fs-9 text-muted">Tata Kelola</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-3 rounded-4 text-center" style="background: var(--nova-glass-surface-soft); border: 1px solid var(--nova-glass-border);">
                                    <span class="badge badge-light-success mb-2">MANAGER</span>
                                    <div class="fs-2 fw-bold">{{ $roleCounts['manager'] ?? 0 }}</div>
                                    <div class="fs-9 text-muted">Pengawas Tim</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-3 rounded-4 text-center" style="background: var(--nova-glass-surface-soft); border: 1px solid var(--nova-glass-border);">
                                    <span class="badge badge-light-primary mb-2">STAFF</span>
                                    <div class="fs-2 fw-bold">{{ $roleCounts['staff'] ?? 0 }}</div>
                                    <div class="fs-9 text-muted">Pelaksana Tugas</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 mt-3 border-top d-flex align-items-center justify-content-between fs-8">
                        <span class="text-muted">Total MoM Sistem: <strong class="text-gray-900">{{ $totalMom }}</strong> &bull; Tugas Tertunda: <strong class="text-gray-900">{{ $pendingTasks }}</strong></span>
                        <span class="fw-semibold text-primary">Statistik Role &rsaquo;</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- BARIS 3: Target Proyek + MoM Bulan Ini --}}
    <div class="nova-dash-row align-items-stretch">
        @include('pages.dashboard.partials.target-proyek-card')
        @include('pages.dashboard.partials.mom-and-projects')
    </div>

    {{-- BARIS 4: Proyek Terakhir (Setelah Client) --}}
    @include('pages.dashboard.partials.recent-projects-row', ['sectionTitle' => 'Proyek Terakhir'])
</div>
