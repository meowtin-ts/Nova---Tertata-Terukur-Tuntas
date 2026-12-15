@extends('layouts.app')

@section('action')
    <span class="badge badge-light-primary px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2">
        <i class="ki-outline ki-lock fs-5" aria-hidden="true"></i>
        <span data-i18n="activity_log.append_only_badge">Append-only</span>
    </span>
@endsection

@section('content')
    <div class="card nova-datatable-card">
        <div class="card-header border-0 pt-6">
            <div class="card-title flex-column align-items-start gap-1">
                <h3 class="fw-bold" data-i18n="activity_log.title">Activity Log</h3>
                <p class="text-muted fs-8 mb-0" data-i18n="activity_log.subtitle">
                    Riwayat aktivitas sistem, perubahan data, penghapusan, dan file secara terpadu (WIB)
                </p>
            </div>
        </div>

        <div class="card-body pt-0">
            <x-ui.filter-bar
                search-id="activityLogSearch"
                :search-value="$searchValue"
                search-placeholder="Cari pelaku, objek, keterangan, atau IP..."
                search-placeholder-i18n="activity_log.search_placeholder"
                sort-id="activityLogSortBtn"
                :sort-dir="$sortDir"
                reset-id="activityLogResetBtn"
                :filters="$activityFilters"
            />

            <div class="table-responsive">
                <table id="activityLogTable" class="table align-middle table-row-dashed fs-6 gy-5">
                    <thead class="fw-bold text-muted">
                        <tr>
                            <th data-i18n="activity_log.col_time">Waktu</th>
                            <th data-i18n="activity_log.col_user">Pengguna</th>
                            <th data-i18n="activity_log.col_action">Aksi</th>
                            <th data-i18n="activity_log.col_subject">Objek</th>
                            <th data-i18n="activity_log.col_description">Keterangan</th>
                            <th class="text-center" data-i18n="common.actions">Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>

            <x-ui.floating-pagination table-id="activityLogTable" />
        </div>
    </div>
@endsection

@push('modals')
    <div class="modal fade" id="modalActivityLogDetail" tabindex="-1" aria-labelledby="modalActivityLogDetailTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalActivityLogDetailTitle" data-i18n="activity_log.detail_title">Detail Activity Log</h5>
                    <button type="button" class="btn btn-icon btn-sm btn-light ms-2" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">
                        ✕
                    </button>
                </div>

                <div class="modal-body">
                    <div id="activityDetailLoading" class="d-none py-8 text-center">
                        <span class="spinner-border spinner-border-sm text-primary me-2" aria-hidden="true"></span>
                        <span class="text-muted fw-semibold" data-i18n="common.loading">Memuat data...</span>
                    </div>

                    <div id="activityDetailBody" class="nova-detail-stack">
                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="activity_log.section_summary">Ringkasan Aktivitas</h6>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="activity_log.field_actor">Pelaku</span>
                                        <div class="d-flex align-items-center gap-3 mt-1">
                                            <span class="nova-activity-actor__avatar-frame">
                                                <img id="detailActorPhoto" src="{{ asset('media/avatars/blank.png') }}" alt="" class="nova-activity-actor__avatar">
                                            </span>
                                            <div class="d-flex flex-column align-items-start gap-1">
                                                <span class="nova-detail-field__value" id="detailActorName">-</span>
                                                <span class="badge badge-light text-capitalize nova-activity-actor__role" id="detailActorRole">-</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="activity_log.field_time">Waktu (WIB)</span>
                                        <span class="nova-detail-field__value" id="detailCreatedAtWib" data-iso="">-</span>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="activity_log.field_action">Jenis Aksi</span>
                                        <div class="mt-1">
                                            <span class="badge badge-light" id="detailActionBadge">-</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="activity_log.field_module">Modul</span>
                                        <div class="mt-1">
                                            <span class="badge badge-light nova-activity-subject__module" id="detailModuleBadge">-</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="activity_log.field_subject">Objek</span>
                                        <span class="nova-detail-field__value" id="detailSubjectLabel">-</span>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="activity_log.field_description">Keterangan</span>
                                        <div class="nova-detail-rich" id="detailDescription">-</div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="activity_log.section_device">Informasi Jaringan & Perangkat</h6>
                            <div class="row g-4">
                                <div class="col-md-5">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="activity_log.field_ip">Alamat IP</span>
                                        <span class="nova-detail-field__value" id="detailIp">-</span>
                                    </div>
                                </div>
                                <div class="col-md-7">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="activity_log.field_device">Perangkat / Browser</span>
                                        <span class="nova-detail-field__value" id="detailDeviceSummary">-</span>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="nova-detail-field">
                                        <span class="nova-detail-field__label" data-i18n="activity_log.field_user_agent">User Agent</span>
                                        <div class="nova-activity-ua" id="detailUserAgent">-</div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="nova-detail-section">
                            <h6 class="nova-detail-section__title" data-i18n="activity_log.section_changes">Perbandingan Nilai Lama & Baru</h6>
                            <div id="detailDiffEmpty" class="text-muted fs-8 d-none" data-i18n="activity_log.diff_empty">
                                Tidak ada rincian perubahan nilai yang tercatat.
                            </div>
                            <div id="detailDiffWrapper" class="table-responsive">
                                <table class="table table-sm nova-activity-diff-table">
                                    <thead>
                                        <tr>
                                            <th class="nova-col-w-24" data-i18n="activity_log.diff_field">Field</th>
                                            <th class="nova-col-w-38" data-i18n="activity_log.diff_old">Nilai Lama</th>
                                            <th class="nova-col-w-38" data-i18n="activity_log.diff_new">Nilai Baru</th>
                                        </tr>
                                    </thead>
                                    <tbody id="detailDiffBody"></tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </div>

                <div class="modal-footer border-0 d-flex justify-content-end">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
    <div
        class="d-none"
        data-nova-page="activity-log-index"
        data-nova-config="{{ json_encode([
            'datatableUrl' => route('activity-logs.datatable'),
            'baseUrl' => url('activity-logs'),
            'defaultAvatarUrl' => asset('media/avatars/blank.png'),
        ]) }}"
    ></div>
@endpush
