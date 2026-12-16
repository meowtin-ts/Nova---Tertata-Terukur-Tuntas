<<<<<<<< HEAD:resources/views/pages/activity-log/scripts/script.blade.php
<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['activity-log-index'] = function (pageEl) {
========
import { readPageConfig } from '../../modules/state.js';

export function initActivityLogPage(pageEl) {
>>>>>>>> origin/main:resources/js/pages/activity-log/index.js
    if (!window.NovaUI || !window.NovaI18n || !window.jQuery) {
        console.warn('NovaUI dependencies not ready');
        return;
    }

    const tableEl = document.getElementById('activityLogTable');
    if (!tableEl || tableEl.dataset.novaPageInit === 'true') return;
    tableEl.dataset.novaPageInit = 'true';

    let config = {};
    try {
        config = JSON.parse(pageEl?.dataset?.novaConfig || '{}');
    } catch {
        config = {};
    }
    const datatableUrl = config.datatableUrl || '/activity-logs/datatable';
    const baseUrl = config.baseUrl || '/activity-logs';
    const defaultAvatarUrl = config.defaultAvatarUrl || '/media/avatars/blank.png';
    const $ = window.jQuery;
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
            url: datatableUrl,
            type: 'GET',
            data: (d) => {
                d.search_query = state.search;
                d.user_id = state.user_id;
                d.module = state.module;
                d.action = state.action;
                d.date_range = state.date_range;
                d.sort_dir = state.sort;
            },
            error: (xhr) => {
                const toastMsg = NovaUI.extractErrorMessage(xhr, t('common.load_failed'));
                const detailMsg = NovaUI.extractErrorMessage(xhr, t('common.load_failed_desc'));
                NovaUI.renderDataTableError(tableEl, {
                    message: detailMsg,
                    onRetry: () => {
                        $('#activityLogTable').DataTable().ajax.reload();
                    },
                });
                window.mandalaToast(toastMsg, 'error');
            },
        },
        columns: [
            { data: 'waktu', orderable: false, searchable: false },
            { data: 'pengguna', orderable: false, searchable: false },
            { data: 'aksi', orderable: false, searchable: false },
            { data: 'objek', orderable: false, searchable: false },
            { data: 'keterangan', orderable: false, searchable: false },
            { data: 'action', orderable: false, searchable: false, className: 'text-center' },
        ],
        drawCallback: () => {
            if (window.NovaI18n) window.NovaI18n.apply(tableEl);
            refreshVisibleTimestamps(tableEl);
        },
    });

    $(tableEl).off('preXhr.activityError').on('preXhr.activityError', () => {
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

    NovaUI.bindSearchInput('#activityLogSearch', (val) => {
        state.search = val;
        syncAndReload();
    }, 300);

    const sortCtrl = NovaUI.bindSortButton('#activityLogSortBtn', state.sort, (nextDir) => {
        state.sort = nextDir;
        table.order([]);
        syncAndReload();
    });

    $('#filterActivityUser').on('change', function () {
        state.user_id = $(this).val();
        syncAndReload();
    });

    $('#filterActivityModule').on('change', function () {
        state.module = $(this).val();
        syncAndReload();
    });

    $('#filterActivityAction').on('change', function () {
        state.action = $(this).val();
        syncAndReload();
    });

    $('#filterActivityDateRange').on('change', function () {
        state.date_range = $(this).val();
        syncAndReload();
    });

    $('#activityLogResetBtn').on('click', () => {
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
    window.__novaActivityLangHandler = () => {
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
    const detailModal = detailModalEl ? window.bootstrap.Modal.getOrCreateInstance(detailModalEl) : null;
    const detailLoadingEl = document.getElementById('activityDetailLoading');
    const detailBodyEl = document.getElementById('activityDetailBody');

    $(document).off('click.activityLogDetail').on('click.activityLogDetail', '.btn-show-activity-log', function () {
        const id = $(this).data('id');
        if (!id || !detailModal) return;

        detailLoadingEl.classList.remove('d-none');
        detailBodyEl.classList.add('d-none');
        detailModal.show();

        $.ajax({
            url: `${baseUrl}/${id}`,
            type: 'GET',
            success: (res) => {
                const d = res?.data;
                if (!d) return;

                document.getElementById('detailActorPhoto').src = d.actor_photo || defaultAvatarUrl;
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
            error: (xhr) => {
                detailModal.hide();
                window.mandalaToast(NovaUI.extractErrorMessage(xhr, t('common.load_failed')), 'error');
            },
        });
    });
};
</script>
