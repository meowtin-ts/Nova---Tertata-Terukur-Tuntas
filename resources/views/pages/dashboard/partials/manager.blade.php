{{-- MANAGER DASHBOARD: Pengawasan Tim, Client, Beban Kerja Staff & Manager Report --}}
<div class="d-flex flex-column gap-4" data-role-dashboard="manager">
    {{-- BARIS 1: Informasi Tim (Dark Glass), Progres Mingguan (Klik Modal), Progres Bulan Ini --}}
    <div class="nova-dash-row">
        <div class="nova-col-overall">
            <div class="card nova-card-dark h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="nova-card-head">
                            <div>
                                <span class="badge bg-white bg-opacity-10 text-white fs-9 mb-1">Manager Workspace</span>
                                <h2 class="nova-card-title text-white" data-i18n="dashboard.overall_info">Ringkasan Tim Anda</h2>
                            </div>
                            <a href="{{ route('manager-report') }}" class="text-white text-decoration-none" title="Manager Report" aria-label="Manager Report">
                                <i class="ki-outline ki-chart-line-up fs-3 text-white" aria-hidden="true"></i>
                            </a>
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
                            <a href="{{ route('minutes-of-meeting.index') }}" class="text-white text-decoration-none d-flex flex-column align-items-center gap-1" title="Tertunda" aria-label="Tertunda">
                                <i class="ki-outline ki-time fs-3" aria-hidden="true"></i>
                                <span class="fs-9 opacity-90">Tertunda</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('pages.dashboard.partials.weekly-progress-card')

        @include('pages.dashboard.partials.month-progress-card', array_merge($monthCard, [
            'actionsHtml' => '<a href="' . e(route('minutes-of-meeting.index')) . '" class="nova-icon-circle text-decoration-none" style="background: var(--nova-surface-dark) !important; color: #fff !important;" title="Lihat Semua MoM" aria-label="Lihat Semua MoM"><i class="ki-outline ki-message-edit fs-4 text-white" aria-hidden="true"></i></a>'
                . '<a href="' . e(route('manager-report')) . '" class="btn btn-primary btn-sm flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2 h-40px"><span data-i18n="nav.manager_report">Manager Report</span></a>',
        ]))
    </div>

    {{-- BARIS 2: Ringkasan Client (sebelum Project) + Beban Kerja Anggota Tim --}}
    <div class="row g-4">
        <div class="col-lg-5">
            @include('pages.dashboard.partials.client-overview-card')
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="nova-card-head">
                            <div>
                                <h2 class="nova-card-title">Beban Kerja Anggota Tim (Staff)</h2>
                                <div class="text-muted fs-8">Pantau progres tugas anggota tim di bawah supervisi Anda</div>
                            </div>
                            <a href="{{ route('user-management') }}" class="text-muted text-decoration-none fw-medium fs-7">Daftar Akun &rsaquo;</a>
                        </div>

                        <div class="d-flex flex-column gap-3">
                            @forelse ($teamMembers as $member)
                                <a href="{{ route('profile.show', $member->id) }}" class="text-decoration-none p-3 rounded-4 d-block" style="background: var(--nova-glass-surface-soft); border: 1px solid var(--nova-glass-border);">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="fw-semibold text-gray-900">{{ $member->name }}</span>
                                        <span class="fs-8 fw-semibold text-primary">{{ $member->completed_tasks }}/{{ $member->total_tasks }} tugas ({{ $member->completion_pct }}%)</span>
                                    </div>
                                    <div class="progress h-6px">
                                        <div class="progress-bar bg-primary" style="width: {{ $member->completion_pct }}%;"></div>
                                    </div>
                                </a>
                            @empty
                                <div class="nova-empty-state py-4 text-center text-muted fs-8">
                                    Belum ada Staff yang ditugaskan di bawah tim Anda.
                                </div>
                            @endforelse
                        </div>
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

    {{-- BARIS 4: Proyek Terakhir --}}
    @include('pages.dashboard.partials.recent-projects-row', ['sectionTitle' => 'Proyek Tim Terakhir'])
</div>
