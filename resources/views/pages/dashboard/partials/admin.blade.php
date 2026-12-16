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
                                <span class="badge bg-white bg-opacity-10 text-white fs-9 mb-1" data-i18n="dashboard.admin_control_center">Admin Control Center</span>
                                <h2 class="nova-card-title text-white" data-i18n="dashboard.overall_info">Informasi Keseluruhan</h2>
                            </div>
                            <a href="{{ route('user-management') }}" class="text-white text-decoration-none" title="Kelola Pengguna" aria-label="Kelola Pengguna" data-i18n-title="dashboard.manage_users" data-i18n-aria="dashboard.manage_users">
                                <i class="ki-outline ki-user-square fs-3 text-white" aria-hidden="true"></i>
                            </a>
                        </div>

                        <div class="nova-big-metrics">
                            <div class="nova-big-metric">
                                <span class="nova-big-metric__num">{{ $totalUsers }}</span>
                                <span class="nova-big-metric__label" data-i18n="dashboard.registered_users">Akun Pengguna Terdaftar</span>
                            </div>
                            <div class="nova-big-metric">
                                <span class="nova-big-metric__num">{{ $overdueTasks }}</span>
                                <span class="nova-big-metric__label" data-i18n="dashboard.tasks_overdue">tugas melewati tenggat</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-4">
                            <a href="{{ route('client') }}" class="text-white text-decoration-none d-flex flex-column align-items-center gap-1" title="Ringkasan Client" aria-label="Ringkasan Client" data-i18n-title="dashboard.client_summary" data-i18n-aria="dashboard.client_summary">
                                <i class="ki-outline ki-address-book fs-3" aria-hidden="true"></i>
                                <span class="fs-9 opacity-90" data-i18n="nav.client">Client</span>
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="{{ route('project.index') }}" class="text-white text-decoration-none d-flex flex-column align-items-center gap-1" title="Proyek" aria-label="Proyek" data-i18n-title="dashboard.projects" data-i18n-aria="dashboard.projects">
                                <i class="ki-outline ki-financial-schedule fs-3" aria-hidden="true"></i>
                                <span class="fs-9 opacity-90" data-i18n="dashboard.projects">Proyek</span>
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="{{ route('project.index', ['status' => 'completed']) }}" class="text-white text-decoration-none d-flex flex-column align-items-center gap-1" title="Selesai" aria-label="Selesai" data-i18n-title="dashboard.finished" data-i18n-aria="dashboard.finished">
                                <i class="ki-outline ki-check-circle fs-3" aria-hidden="true"></i>
                                <span class="fs-9 opacity-90" data-i18n="dashboard.finished">Selesai</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('pages.dashboard.partials.weekly-progress-card')

        @include('pages.dashboard.partials.month-progress-card', $monthCard)
    </div>

    {{-- BARIS 2: Client Overview (Ditempatkan sebelum widget Project) + Tata Kelola Role Sistem --}}
    <div class="row g-4 nova-dashboard-pair">
        <div class="col-lg-5">
            @include('pages.dashboard.partials.client-overview-card')
        </div>
        <div class="col-lg-7">
            @include('pages.dashboard.partials.role-governance-card')
        </div>
    </div>

    {{-- BARIS 3: Target Proyek + MoM Bulan Ini --}}
    <div class="nova-dash-row align-items-stretch">
        @include('pages.dashboard.partials.target-proyek-card')
        @include('pages.dashboard.partials.mom-and-projects')
    </div>

    {{-- BARIS 4: Proyek Terakhir (Setelah Client) --}}
    @include('pages.dashboard.partials.recent-projects-row')
</div>
