@extends('layouts.app')

@section('action')
    <span class="badge badge-light-primary px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2">
        <i class="ki-outline ki-lock fs-5" aria-hidden="true"></i>
        <span data-i18n="activity_log.append_only_badge">Append-only</span>
    </span>
@endsection

@section('content')
    @php
        $userOptions = $users->map(function ($u) {
            return [
                'value' => (string) $u->id,
                'label' => $u->name . ' (' . ucfirst((string) $u->role) . ')',
            ];
        })->values()->all();

        $moduleOptions = collect($modules)->map(function ($mod) {
            return [
                'value' => $mod,
                'label' => ucfirst($mod),
                'i18n' => 'activity_log.module_' . $mod,
            ];
        })->values()->all();

        $actionFallbackLabels = [
            'create' => 'Buat',
            'update' => 'Ubah',
            'delete' => 'Hapus',
            'upload' => 'Unggah File',
            'replace_file' => 'Ganti File',
            'delete_file' => 'Hapus File',
            'login' => 'Login',
            'logout' => 'Logout',
            'setting_change' => 'Ubah Pengaturan',
        ];

        $actionOptions = collect($actions)->map(function ($act) use ($actionFallbackLabels) {
            return [
                'value' => $act,
                'label' => $actionFallbackLabels[$act] ?? ucfirst($act),
                'i18n' => 'activity_log.action_' . $act,
            ];
        })->values()->all();

        $activityFilters = [
            [
                'type' => 'select',
                'id' => 'filterActivityUser',
                'name' => 'user_id',
                'placeholder' => 'Semua Pengguna',
                'placeholderI18n' => 'activity_log.all_users',
                'searchPlaceholder' => 'Cari pengguna...',
                'searchPlaceholderI18n' => 'activity_log.search_user',
                'value' => request('user_id', ''),
                'options' => $userOptions,
            ],
            [
                'type' => 'select',
                'id' => 'filterActivityModule',
                'name' => 'module',
                'placeholder' => 'Semua Modul',
                'placeholderI18n' => 'activity_log.all_modules',
                'searchPlaceholder' => 'Cari modul...',
                'searchPlaceholderI18n' => 'activity_log.search_module',
                'value' => request('module', ''),
                'options' => $moduleOptions,
            ],
            [
                'type' => 'select',
                'id' => 'filterActivityAction',
                'name' => 'action',
                'placeholder' => 'Semua Aksi',
                'placeholderI18n' => 'activity_log.all_actions',
                'searchPlaceholder' => 'Cari aksi...',
                'searchPlaceholderI18n' => 'activity_log.search_action',
                'value' => request('action', ''),
                'options' => $actionOptions,
            ],
            [
                'type' => 'date-range',
                'id' => 'filterActivityDateRange',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal...',
                'placeholderI18n' => 'common.date_range_placeholder',
                'value' => request('date_range', ''),
            ],
        ];
    @endphp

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
                :search-value="request('search', '')"
                search-placeholder="Cari pelaku, objek, keterangan, atau IP..."
                search-placeholder-i18n="activity_log.search_placeholder"
                sort-id="activityLogSortBtn"
                :sort-dir="request('sort', 'desc')"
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
                                            <th style="width: 24%;" data-i18n="activity_log.diff_field">Field</th>
                                            <th style="width: 38%;" data-i18n="activity_log.diff_old">Nilai Lama</th>
                                            <th style="width: 38%;" data-i18n="activity_log.diff_new">Nilai Baru</th>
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
    <div class="d-none" data-nova-page="activity-log-index"></div>
    <script>
        window.__novaPageHandlers = window.__novaPageHandlers || {};
        window.__novaPageHandlers['activity-log-index'] = function() {
            if (!window.NovaUI || !window.NovaI18n || !window.jQuery) {
                console.warn('NovaUI dependencies not ready');
                return;
            }

            const tableEl = document.getElementById('activityLogTable');
            if (!tableEl || tableEl.dataset.novaPageInit === 'true') return;
            tableEl.dataset.novaPageInit = 'true';

            const t = (key, params) => (window.NovaI18n ? window.NovaI18n.t(key, params) : key);

            function formatWibIso(isoString, fallback = '-') {
                if (!isoString) return fallback;
                const date = new Date(isoString);
                if (Number.isNaN(date.getTime())) return fallback;

                const lang = window.NovaI18n ? window.NovaI18n.getLang() : 'id';
                if (lang === 'ja') {
                    const parts = new Intl.DateTimeFormat('ja-JP', {
                        timeZone: 'Asia/Jakarta',
                        year: 'numeric',
                        month: 'numeric',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false,
                    }).formatToParts(date);
                    const map = Object.fromEntries(parts.map((p) => [p.type, p.value]));
                    return `${map.year}年${map.month}月${map.day}日 ${map.hour}:${map.minute}:${map.second} WIB`;
                }

                const formatted = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta',
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false,
                }).format(date);

                return `${formatted.replace(/\./g, ':')} WIB`;
            }

            function refreshVisibleTimestamps(root = document) {
                root.querySelectorAll('.nova-activity-time[data-iso], #detailCreatedAtWib[data-iso]').forEach((el) => {
                    const iso = el.getAttribute('data-iso');
                    if (iso) {
                        el.textContent = formatWibIso(iso, el.textContent);
                    }
                });
            }

            const state = {
                search: NovaUI.queryParams.get('search', $('#activityLogSearch').val() || ''),
                user_id: NovaUI.queryParams.get('user_id', $('#filterActivityUser').val() || ''),
                module: NovaUI.queryParams.get('module', $('#filterActivityModule').val() || ''),
                action: NovaUI.queryParams.get('action', $('#filterActivityAction').val() || ''),
                date_range: NovaUI.queryParams.get('date_range', $('#filterActivityDateRange').val() || ''),
                sort: NovaUI.queryParams.get('sort', 'desc') === 'asc' ? 'asc' : 'desc',
            };

            $('#activityLogSearch').val(state.search);
            $('#filterActivityUser').val(state.user_id).trigger('change');
            $('#filterActivityModule').val(state.module).trigger('change');
            $('#filterActivityAction').val(state.action).trigger('change');
            if (state.date_range) {
                $('#filterActivityDateRange').val(state.date_range);
                NovaUI.initDatePicker(document.getElementById('filterActivityDateRange'));
            }

            const table = $('#activityLogTable').DataTable({
                bDestroy: true,
                processing: true,
                serverSide: true,
                responsive: true,
                searching: false,
                lengthChange: false,
                order: [],
                language: NovaUI.datatableLanguage(
                    t('activity_log.empty_title'),
                    t('activity_log.empty_desc')
                ),
                ajax: {
                    url: "{{ route('activity-logs.datatable') }}",
                    type: "GET",
                    data: function(d) {
                        d.search_query = state.search;
                        d.user_id = state.user_id;
                        d.module = state.module;
                        d.action = state.action;
                        d.date_range = state.date_range;
                        d.sort_dir = state.sort;
                    },
                    error: function(xhr) {
                        const toastMsg = NovaUI.extractErrorMessage(xhr, t('common.load_failed'));
                        const detailMsg = NovaUI.extractErrorMessage(xhr, t('common.load_failed_desc'));
                        NovaUI.renderDataTableError(tableEl, {
                            message: detailMsg,
                            onRetry: function() {
                                $('#activityLogTable').DataTable().ajax.reload();
                            }
                        });
                        window.mandalaToast(toastMsg, 'error');
                    }
                },
                columns: [
                    { data: 'waktu', orderable: false, searchable: false },
                    { data: 'pengguna', orderable: false, searchable: false },
                    { data: 'aksi', orderable: false, searchable: false },
                    { data: 'objek', orderable: false, searchable: false },
                    { data: 'keterangan', orderable: false, searchable: false },
                    { data: 'action', orderable: false, searchable: false, className: 'text-center' }
                ],
                drawCallback: function() {
                    if (window.NovaI18n) window.NovaI18n.apply(tableEl);
                    refreshVisibleTimestamps(tableEl);
                }
            });

            $(tableEl).off('preXhr.activityError').on('preXhr.activityError', function() {
                tableEl.querySelectorAll('tbody .nova-dt-error-row').forEach((row) => row.remove());
            });

            function syncAndReload() {
                NovaUI.queryParams.set({
                    search: state.search,
                    user_id: state.user_id,
                    module: state.module,
                    action: state.action,
                    date_range: state.date_range,
                    sort: state.sort === 'desc' ? '' : state.sort,
                });
                table.ajax.reload();
            }

            NovaUI.bindSearchInput('#activityLogSearch', function(val) {
                state.search = val;
                syncAndReload();
            }, 300);

            const sortCtrl = NovaUI.bindSortButton('#activityLogSortBtn', state.sort, function(nextDir) {
                state.sort = nextDir;
                table.order([]);
                syncAndReload();
            });

            $('#filterActivityUser').on('change', function() {
                state.user_id = $(this).val();
                syncAndReload();
            });

            $('#filterActivityModule').on('change', function() {
                state.module = $(this).val();
                syncAndReload();
            });

            $('#filterActivityAction').on('change', function() {
                state.action = $(this).val();
                syncAndReload();
            });

            $('#filterActivityDateRange').on('change', function() {
                state.date_range = $(this).val();
                syncAndReload();
            });

            $('#activityLogResetBtn').on('click', function() {
                state.search = '';
                state.user_id = '';
                state.module = '';
                state.action = '';
                state.date_range = '';
                state.sort = 'desc';

                $('#activityLogSearch').val('');
                document.querySelector('#activityLogSearch')?.closest('.nova-search-box')?.querySelector('.nova-search-box__clear')?.classList.add('d-none');
                $('#filterActivityUser').val('').trigger('change');
                $('#filterActivityModule').val('').trigger('change');
                $('#filterActivityAction').val('').trigger('change');

                const dateEl = document.getElementById('filterActivityDateRange');
                if (dateEl) {
                    dateEl.value = '';
                    NovaUI.initDatePicker(dateEl);
                }

                sortCtrl?.setDir('desc');
                syncAndReload();
            });

            if (window.__novaActivityLangHandler) {
                window.removeEventListener('nova:lang-change', window.__novaActivityLangHandler);
            }
            window.__novaActivityLangHandler = function() {
                refreshVisibleTimestamps(document);
            };
            window.addEventListener('nova:lang-change', window.__novaActivityLangHandler);

            function actionBadgeClass(action) {
                if (['create', 'upload', 'login'].includes(action)) return 'badge-light-success';
                if (['update', 'replace_file', 'setting_change'].includes(action)) return 'badge-light-info';
                if (['delete', 'delete_file'].includes(action)) return 'badge-light-danger';
                if (action === 'logout') return 'badge-light-warning';
                return 'badge-light';
            }

            function roleBadgeClass(role) {
                if (role === 'admin') return 'badge-light-danger';
                if (role === 'manager') return 'badge-light-info';
                if (role === 'staff') return 'badge-light-primary';
                return 'badge-light';
            }

            function formatDiffValue(val) {
                if (val === null || val === undefined || val === '') {
                    return null;
                }
                if (typeof val === 'object') {
                    return JSON.stringify(val, null, 2);
                }
                if (typeof val === 'boolean') {
                    return val ? 'true' : 'false';
                }
                return String(val);
            }

            function renderValueCell(td, rawVal, variantClass) {
                const formatted = formatDiffValue(rawVal);
                if (formatted === null) {
                    const emptySpan = document.createElement('span');
                    emptySpan.className = 'nova-activity-diff-val--empty';
                    emptySpan.textContent = '-';
                    td.appendChild(emptySpan);
                    return;
                }
                const chip = document.createElement('span');
                chip.className = `nova-activity-diff-val ${variantClass}`;
                chip.textContent = formatted;
                td.appendChild(chip);
            }

            function renderDiffTable(oldValues, newValues) {
                const oldObj = oldValues && typeof oldValues === 'object' ? oldValues : {};
                const newObj = newValues && typeof newValues === 'object' ? newValues : {};
                const keys = Array.from(new Set([...Object.keys(oldObj), ...Object.keys(newObj)]));

                const emptyEl = document.getElementById('detailDiffEmpty');
                const wrapperEl = document.getElementById('detailDiffWrapper');
                const tbodyEl = document.getElementById('detailDiffBody');
                tbodyEl.innerHTML = '';

                if (keys.length === 0) {
                    emptyEl.classList.remove('d-none');
                    wrapperEl.classList.add('d-none');
                    return;
                }

                emptyEl.classList.add('d-none');
                wrapperEl.classList.remove('d-none');

                keys.forEach((key) => {
                    const oldVal = oldObj[key];
                    const newVal = newObj[key];
                    const changed = JSON.stringify(oldVal) !== JSON.stringify(newVal);

                    const tr = document.createElement('tr');
                    tr.className = changed ? 'nova-activity-diff-row is-changed' : 'nova-activity-diff-row';

                    const tdField = document.createElement('td');
                    tdField.textContent = key;

                    const tdOld = document.createElement('td');
                    renderValueCell(tdOld, oldVal, 'nova-activity-diff-val--old');

                    const tdNew = document.createElement('td');
                    renderValueCell(tdNew, newVal, 'nova-activity-diff-val--new');

                    tr.appendChild(tdField);
                    tr.appendChild(tdOld);
                    tr.appendChild(tdNew);
                    tbodyEl.appendChild(tr);
                });
            }

            const detailModalEl = document.getElementById('modalActivityLogDetail');
            const detailModal = detailModalEl ? bootstrap.Modal.getOrCreateInstance(detailModalEl) : null;
            const detailLoadingEl = document.getElementById('activityDetailLoading');
            const detailBodyEl = document.getElementById('activityDetailBody');

            $(document).off('click.activityLogDetail').on('click.activityLogDetail', '.btn-show-activity-log', function() {
                const id = $(this).data('id');
                if (!id || !detailModal) return;

                detailLoadingEl.classList.remove('d-none');
                detailBodyEl.classList.add('d-none');
                detailModal.show();

                $.ajax({
                    url: `{{ url('activity-logs') }}/${id}`,
                    type: 'GET',
                    success: function(res) {
                        const d = res?.data;
                        if (!d) return;

                        document.getElementById('detailActorPhoto').src = d.actor_photo || "{{ asset('media/avatars/blank.png') }}";
                        document.getElementById('detailActorPhoto').alt = d.actor_name || '';
                        document.getElementById('detailActorName').textContent = d.actor_name || '-';

                        const roleEl = document.getElementById('detailActorRole');
                        const role = (d.actor_role || 'system').toLowerCase();
                        roleEl.className = `badge ${roleBadgeClass(role)} text-capitalize nova-activity-actor__role`;
                        roleEl.textContent = role;

                        const timeEl = document.getElementById('detailCreatedAtWib');
                        timeEl.setAttribute('data-iso', d.created_at_iso || '');
                        timeEl.textContent = d.created_at_iso
                            ? formatWibIso(d.created_at_iso, d.created_at_wib || '-')
                            : (d.created_at_wib || '-');

                        const actionBadgeEl = document.getElementById('detailActionBadge');
                        actionBadgeEl.className = `badge ${actionBadgeClass(d.action)}`;
                        actionBadgeEl.setAttribute('data-i18n', `activity_log.action_${d.action}`);
                        actionBadgeEl.textContent = t(`activity_log.action_${d.action}`);

                        const moduleBadgeEl = document.getElementById('detailModuleBadge');
                        moduleBadgeEl.setAttribute('data-i18n', `activity_log.module_${d.module}`);
                        moduleBadgeEl.textContent = t(`activity_log.module_${d.module}`);

                        document.getElementById('detailSubjectLabel').textContent = d.subject_label || '-';
                        document.getElementById('detailDescription').textContent = d.description || '-';
                        document.getElementById('detailIp').textContent = d.ip || '-';
                        document.getElementById('detailDeviceSummary').textContent = d.device_summary || '-';
                        document.getElementById('detailUserAgent').textContent = d.user_agent || '-';

                        renderDiffTable(d.old_values, d.new_values);

                        detailLoadingEl.classList.add('d-none');
                        detailBodyEl.classList.remove('d-none');
                    },
                    error: function(xhr) {
                        detailModal.hide();
                        window.mandalaToast(NovaUI.extractErrorMessage(xhr, t('common.load_failed')), 'error');
                    }
                });
            });
        };
    </script>
@endpush
