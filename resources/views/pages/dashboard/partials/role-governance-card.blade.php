<div class="card nova-card-interactive h-100" role="button" tabindex="0" data-bs-toggle="modal" data-bs-target="#modalWeeklyPerformance" aria-label="Distribusi Akun & Tata Kelola Role" data-i18n-aria="dashboard.role_governance_title">
    <div class="card-body d-flex flex-column justify-content-between">
        <div>
            <div class="nova-card-head">
                <div>
                    <h2 class="nova-card-title" data-i18n="dashboard.role_governance_title">Distribusi Akun & Tata Kelola Role</h2>
                    <div class="text-muted fs-8" data-i18n="dashboard.role_governance_desc">Klik untuk melihat statistik kinerja per role secara detail</div>
                </div>
                <a href="{{ route('user-management') }}" class="btn btn-light btn-sm" data-nova-stop-propagation data-i18n="dashboard.manage_accounts">Kelola Akun</a>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-4">
                    <div class="p-3 rounded-4 text-center nova-glass-tile">
                        <span class="badge badge-light-warning mb-2">ADMIN</span>
                        <div class="fs-2 fw-bold">{{ $roleCounts['admin'] ?? 0 }}</div>
                        <div class="fs-9 text-muted" data-i18n="dashboard.role_admin_desc">Tata Kelola</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-3 rounded-4 text-center nova-glass-tile">
                        <span class="badge badge-light-success mb-2">MANAGER</span>
                        <div class="fs-2 fw-bold">{{ $roleCounts['manager'] ?? 0 }}</div>
                        <div class="fs-9 text-muted" data-i18n="dashboard.role_manager_desc">Pengawas Tim</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-3 rounded-4 text-center nova-glass-tile">
                        <span class="badge badge-light-primary mb-2">STAFF</span>
                        <div class="fs-2 fw-bold">{{ $roleCounts['staff'] ?? 0 }}</div>
                        <div class="fs-9 text-muted" data-i18n="dashboard.role_staff_desc">Pelaksana Tugas</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-3 mt-3 border-top d-flex align-items-center justify-content-between fs-8">
            <span class="text-muted"><span data-i18n="dashboard.total_system_mom">Total MoM Sistem:</span> <strong class="text-gray-900">{{ $totalMom }}</strong> &bull; <span data-i18n="dashboard.pending_tasks">Tugas Tertunda:</span> <strong class="text-gray-900">{{ $pendingTasks }}</strong></span>
            <span class="fw-semibold text-primary"><span data-i18n="dashboard.role_statistics">Statistik Role</span> &rsaquo;</span>
        </div>
    </div>
</div>
