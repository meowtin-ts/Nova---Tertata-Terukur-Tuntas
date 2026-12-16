{{-- MODAL 1: STATISTIK KINERJA SELURUH ROLE (DARI KARTU PROGRES MINGGUAN) --}}
<div class="modal fade" id="modalWeeklyPerformance" tabindex="-1" aria-labelledby="modalWeeklyPerformanceLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="fw-bold mb-1 fs-4" id="modalWeeklyPerformanceLabel" data-i18n="dashboard.weekly_modal_title">Statistik Kinerja Mingguan Seluruh Role</h2>
                    <div class="text-muted fs-8" data-i18n="dashboard.weekly_modal_desc">Pantau produktivitas proyek, MoM, dan penyelesaian tugas berdasarkan kategori role</div>
                </div>
                <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <div class="modal-body">
                {{-- Filter Kategori Role --}}
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 p-3 rounded-4 nova-glass-tile">
                    <div class="fw-semibold fs-7 text-gray-900" data-i18n="dashboard.role_filter_label">Filter Kategori Role:</div>
                    <div class="d-flex flex-wrap gap-2" id="novaRoleFilterGroup" role="group" aria-label="Filter kategori role" data-i18n-aria="dashboard.role_filter_aria">
                        <button type="button" class="nova-role-pill-btn is-active" data-role-filter="all" data-i18n="dashboard.role_filter_all">Semua</button>
                        <button type="button" class="nova-role-pill-btn" data-role-filter="admin">Admin</button>
                        <button type="button" class="nova-role-pill-btn" data-role-filter="manager">Manager</button>
                        <button type="button" class="nova-role-pill-btn" data-role-filter="staff">Staff</button>
                        <button type="button" class="nova-role-pill-btn" data-role-filter="except_admin" data-i18n="dashboard.role_filter_except_admin">Semua Role Kecuali Admin</button>
                    </div>
                </div>

                {{-- KPI Ringkasan Dinamis --}}
                <div class="row g-3 mb-4" id="novaRoleStatsSummary">
                    <div class="col-md-3 col-6">
                        <div class="p-3 rounded-4 nova-glass-tile">
                            <div class="fs-8 text-muted" data-i18n="dashboard.kpi_personnel">Jumlah Personel</div>
                            <div class="fs-2 fw-bold" id="statRoleUsers">0</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="p-3 rounded-4 nova-glass-tile">
                            <div class="fs-8 text-muted" data-i18n="dashboard.kpi_projects">Proyek Dikelola</div>
                            <div class="fs-2 fw-bold" id="statRoleProjects">0</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="p-3 rounded-4 nova-glass-tile">
                            <div class="fs-8 text-muted" data-i18n="dashboard.kpi_moms">Total MoM Dicatat</div>
                            <div class="fs-2 fw-bold" id="statRoleMoms">0</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="p-3 rounded-4 nova-glass-tile">
                            <div class="fs-8 text-muted" data-i18n="dashboard.kpi_completion">Penyelesaian Tugas</div>
                            <div class="fs-2 fw-bold text-primary" id="statRoleRate">0%</div>
                        </div>
                    </div>
                </div>

                {{-- Grafik Kinerja Mingguan per Akun (ApexCharts) --}}
                <div class="nova-weekly-chart-shell">
                    <div id="novaRolePerformanceChart" class="nova-role-chart-stage"></div>
                    <div id="novaRolePerformanceEmpty" class="text-center text-muted py-5 d-none" data-i18n="dashboard.chart_empty">
                        Tidak ada data akun pada kategori role ini.
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
            </div>
        </div>
    </div>
</div>
