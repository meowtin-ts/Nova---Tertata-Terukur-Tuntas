<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['dashboard-index'] = function (pageEl) {
    const readPageConfig = (el) => {
        const raw = el?.dataset?.novaConfig;
        if (!raw) return {};
        try { return JSON.parse(raw); } catch (_) { return {}; }
    };
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    if (!pageEl || pageEl.dataset.novaPageInit === 'true') return;
    pageEl.dataset.novaPageInit = 'true';

    const config = readPageConfig(pageEl);
    const csrf = getCsrfToken();
    const toggleUrlBase = config.toggleUrlBase || '/dashboard/targets';
    const t = (key, params = {}) => (window.NovaI18n ? window.NovaI18n.t(key, params) : key);
    const getLang = () => (window.NovaI18n ? window.NovaI18n.getLang() : 'id');
    const formatCurrentLanguageDate = (year, month, options = { day: 'numeric', month: 'long', year: 'numeric' }) => {
        const locale = getLang() === 'ja' ? 'ja-JP' : 'id-ID';
        return new Intl.DateTimeFormat(locale, options).format(new Date(year, month - 1, 1));
    };
    const formatDayLabel = (circle) => {
        const rawDate = circle.dataset.dayDate || '';
        if (!rawDate) return circle.dataset.dayLabel || '';
        const parts = rawDate.split('-').map(Number);
        if (parts.length !== 3 || parts.some((n) => !Number.isFinite(n))) return circle.dataset.dayLabel || '';
        const locale = getLang() === 'ja' ? 'ja-JP' : 'id-ID';
        return new Intl.DateTimeFormat(locale, { weekday: 'short', day: 'numeric', month: 'short' }).format(new Date(parts[0], parts[1] - 1, parts[2]));
    };
    const syncMonthSubtitle = () => {
        document.querySelectorAll('.js-month-subtitle').forEach((el) => {
            const year = parseInt(el.dataset.year || '0', 10);
            const month = parseInt(el.dataset.month || '0', 10);
            if (!year || !month) return;
            const formatted = formatCurrentLanguageDate(year, month, { month: 'long', year: 'numeric' });
            el.textContent = getLang() === 'ja' ? formatted : `pada ${formatted}`;
        });
    };
    syncMonthSubtitle();
    window.addEventListener('nova:lang-change', syncMonthSubtitle);

    // 1. Weekly SVG Chart Hover Tooltips
    const tooltip = document.getElementById('novaWeeklyChartTooltip');
    const wrap = document.getElementById('novaWeeklyChartWrap');
    if (tooltip && wrap) {
        const defaultLeft = tooltip.style.left;
        const defaultTop = tooltip.style.top;
        const defaultTooltipText = () => {
            const pct = tooltip.dataset.pct || '0';
            const translated = t('dashboard.active_pct', { pct });
            return translated && translated !== 'dashboard.active_pct' ? translated : `${pct}% active`;
        };

        wrap.querySelectorAll('.nova-weekly-hit').forEach((circle) => {
            circle.addEventListener('mouseenter', () => {
                const label = formatDayLabel(circle);
                const projects = circle.dataset.projects || '0';
                const moms = circle.dataset.moms || '0';
                const translated = t('dashboard.chart_tooltip_day', { label, projects, moms });
                tooltip.textContent = translated && translated !== 'dashboard.chart_tooltip_day'
                    ? translated
                    : `${label}: ${projects}P • ${moms} MoM`;
                tooltip.style.left = `${circle.dataset.xPct || 50}%`;
                tooltip.style.top = `${circle.dataset.topPx || 10}px`;
            });
        });

        wrap.addEventListener('mouseleave', () => {
            tooltip.textContent = defaultTooltipText();
            tooltip.style.left = defaultLeft;
            tooltip.style.top = defaultTop;
        });

        window.addEventListener('nova:lang-change', () => {
            if (tooltip.textContent.includes('%') || tooltip.textContent.includes('稼働')) {
                tooltip.textContent = defaultTooltipText();
            }
        });
    }

    // 2. Role Performance Modal Filtering + ApexCharts
    const roleStats = Array.isArray(config.roleStats) ? config.roleStats : [];
    let activeRoleFilter = 'all';
    let rolePerformanceChart = null;
    const weeklyModalEl = document.getElementById('modalWeeklyPerformance');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function destroyRoleChart() {
        if (rolePerformanceChart) {
            try {
                rolePerformanceChart.destroy();
            } catch (_) {}
            rolePerformanceChart = null;
        }
    }

    function renderRoleStats(filterKey) {
        activeRoleFilter = filterKey || 'all';
        const filtered = roleStats.filter((item) => {
            if (activeRoleFilter === 'all') return true;
            if (activeRoleFilter === 'except_admin') return item.role !== 'admin';
            return item.role === activeRoleFilter;
        });

        const totalProjects = filtered.reduce((acc, r) => acc + (r.projects_count || 0), 0);
        const totalMoms = filtered.reduce((acc, r) => acc + (r.moms_count || 0), 0);
        const totalTasks = filtered.reduce((acc, r) => acc + (r.total_tasks || 0), 0);
        const completedTasks = filtered.reduce((acc, r) => acc + (r.completed_tasks || 0), 0);
        const avgRate = totalTasks > 0 ? Math.round((completedTasks / totalTasks) * 100) : 0;

        const usersEl = document.getElementById('statRoleUsers');
        const projEl = document.getElementById('statRoleProjects');
        const momsEl = document.getElementById('statRoleMoms');
        const rateEl = document.getElementById('statRoleRate');
        if (usersEl) usersEl.textContent = String(filtered.length);
        if (projEl) projEl.textContent = String(totalProjects);
        if (momsEl) momsEl.textContent = String(totalMoms);
        if (rateEl) rateEl.textContent = `${avgRate}%`;

        const chartEl = document.getElementById('novaRolePerformanceChart');
        const emptyEl = document.getElementById('novaRolePerformanceEmpty');
        if (!chartEl) return;

        destroyRoleChart();

        if (filtered.length === 0) {
            chartEl.classList.add('d-none');
            emptyEl?.classList.remove('d-none');
            return;
        }

        chartEl.classList.remove('d-none');
        emptyEl?.classList.add('d-none');

        if (typeof window.ApexCharts === 'undefined' || !weeklyModalEl?.classList.contains('show')) return;

        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const foreColor = isDark ? '#c2d7f0' : '#2b4a70';
        const gridColor = isDark ? 'rgba(73, 136, 196, 0.22)' : 'rgba(28, 77, 141, 0.14)';
        const seriesColors = isDark
            ? ['#4988C4', '#79afe3', '#a6c8eb', '#3ec97d']
            : ['#0f2854', '#1C4D8D', '#4988C4', '#1f8b4c'];

        const categories = filtered.map((u) => `${u.name} (${String(u.role || '').toUpperCase()})`);
        const options = {
            chart: {
                type: 'line',
                height: 350,
                background: 'transparent',
                foreColor,
                toolbar: { show: false },
                zoom: { enabled: false },
                animations: { enabled: true, speed: 350 },
                fontFamily: 'Inter, system-ui, sans-serif',
            },
            theme: { mode: isDark ? 'dark' : 'light' },
            colors: seriesColors,
            series: [
                { name: t('dashboard.chart_series_projects'), data: filtered.map((u) => u.projects_count || 0) },
                { name: t('dashboard.mom_label'), data: filtered.map((u) => u.moms_count || 0) },
                { name: t('dashboard.chart_series_completed_tasks'), data: filtered.map((u) => u.completed_tasks || 0) },
                { name: t('dashboard.chart_series_weekly_completed'), data: filtered.map((u) => u.weekly_completed || 0) },
            ],
            dataLabels: { enabled: false },
            stroke: {
                curve: 'smooth',
                width: 3,
            },
            markers: {
                size: 5,
                strokeWidth: 2,
                hover: { size: 7 },
            },
            xaxis: {
                type: 'category',
                categories,
                axisBorder: { color: gridColor },
                axisTicks: { color: gridColor },
                labels: {
                    trim: true,
                    maxHeight: 90,
                    style: { fontSize: '12px', fontWeight: 600 },
                },
            },
            yaxis: {
                min: 0,
                forceNiceScale: true,
                labels: {
                    formatter: (val) => String(Math.round(val)),
                },
            },
            grid: {
                borderColor: gridColor,
                strokeDashArray: 4,
            },
            legend: {
                position: 'top',
                horizontalAlign: 'left',
                fontWeight: 600,
                markers: { size: 6, shape: 'circle' },
            },
            tooltip: {
                theme: isDark ? 'dark' : 'light',
                shared: true,
                intersect: false,
                custom: ({ dataPointIndex }) => {
                    const u = filtered[dataPointIndex];
                    if (!u) return '';
                    return `
                        <div class="p-3 fs-8 nova-chart-tooltip">
                            <div class="fw-bold mb-1">${escapeHtml(u.name)}</div>
                            <div class="text-muted mb-2">${escapeHtml(u.email)} &bull; ${escapeHtml(String(u.role || '').toUpperCase())}</div>
                            <div class="d-flex justify-content-between gap-3"><span>${escapeHtml(t('dashboard.chart_tooltip_projects'))}</span><strong>${u.projects_count || 0}</strong></div>
                            <div class="d-flex justify-content-between gap-3"><span>${escapeHtml(t('dashboard.mom_label'))}:</span><strong>${u.moms_count || 0}</strong></div>
                            <div class="d-flex justify-content-between gap-3"><span>${escapeHtml(t('dashboard.chart_tooltip_completed_tasks'))}</span><strong>${u.completed_tasks || 0}/${u.total_tasks || 0}</strong></div>
                            <div class="d-flex justify-content-between gap-3"><span>${escapeHtml(t('dashboard.chart_tooltip_weekly'))}</span><strong>+${u.weekly_completed || 0}</strong></div>
                            <div class="d-flex justify-content-between gap-3 mt-1 pt-1 nova-chart-tooltip__footer"><span>${escapeHtml(t('dashboard.chart_tooltip_rate'))}</span><strong>${u.completion_rate || 0}%</strong></div>
                        </div>
                    `;
                },
            },
        };

        rolePerformanceChart = new window.ApexCharts(chartEl, options);
        rolePerformanceChart.render();
    }

    const filterGroup = document.getElementById('novaRoleFilterGroup');
    if (filterGroup) {
        renderRoleStats('all');
        filterGroup.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-role-filter]');
            if (!btn) return;
            filterGroup.querySelectorAll('[data-role-filter]').forEach((b) => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            renderRoleStats(btn.dataset.roleFilter || 'all');
        });
    }

    weeklyModalEl?.addEventListener('shown.bs.modal', () => {
        renderRoleStats(activeRoleFilter);
    });

    const onThemeChange = () => {
        if (weeklyModalEl?.classList.contains('show')) {
            renderRoleStats(activeRoleFilter);
        }
    };
    window.addEventListener('nova:theme-change', onThemeChange);
    document.addEventListener('turbo:before-cache', () => {
        destroyRoleChart();
        window.removeEventListener('nova:theme-change', onThemeChange);
    }, { once: true });

    // 3. Target Proyek Direct Checklist
    const previewContainer = document.getElementById('novaTargetCardPreview');
    const cardCounter = document.getElementById('novaTargetCardCounter');
    const checkIconSvg = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';

    function syncTargetCardOrderAndCounter() {
        if (!previewContainer) return;
        const items = Array.from(previewContainer.querySelectorAll('.nova-goal-item'));
        const activeItems = items.filter((el) => el.dataset.taskStatus !== 'completed');
        const completedItems = items.filter((el) => el.dataset.taskStatus === 'completed');

        previewContainer.innerHTML = '';
        activeItems.forEach((el) => previewContainer.appendChild(el));
        completedItems.forEach((el) => previewContainer.appendChild(el));

        if (cardCounter) {
            cardCounter.textContent = `${completedItems.length}/${items.length}`;
        }
    }

    function applyGoalItemState(row, nextStatus) {
        const isCompleted = nextStatus === 'completed';
        row.dataset.taskStatus = nextStatus;
        row.classList.toggle('is-completed', isCompleted);
        row.classList.toggle('is-pending', !isCompleted);

        const btn = row.querySelector('.js-preview-toggle-task');
        if (btn) {
            btn.setAttribute('aria-pressed', isCompleted ? 'true' : 'false');
            const box = btn.querySelector('.nova-goal-check');
            if (box) {
                box.classList.toggle('is-done', isCompleted);
                box.innerHTML = isCompleted ? checkIconSvg : '';
            }
        }
    }

    function syncProjectTileProgress(projectId, progress, projectStatus) {
        if (!projectId) return;
        const tile = document.querySelector(`.nova-project-tile[data-project-id="${CSS.escape(String(projectId))}"]`);
        if (!tile) return;

        const pct = Math.max(0, Math.min(100, parseInt(progress ?? 0, 10) || 0));
        const pctEl = tile.querySelector('.js-tile-progress-text');
        if (pctEl) pctEl.textContent = `• ${pct}%`;

        const ringCircle = tile.querySelector('.js-tile-ring-circle');
        if (ringCircle) {
            const circ = 2 * 3.14159 * 14;
            const dash = circ * (pct / 100);
            ringCircle.setAttribute('stroke-dasharray', `${dash.toFixed(2)} ${circ.toFixed(2)}`);
        }

        if (projectStatus) {
            const dot = tile.querySelector('.js-tile-status-dot');
            const label = tile.querySelector('.js-tile-status-label');
            if (dot) {
                dot.style.background = projectStatus === 'completed'
                    ? '#34d399'
                    : (projectStatus === 'running' ? '#60a5fa' : '#fbbf24');
            }
            if (label) {
                label.setAttribute('data-i18n', `project.status_${projectStatus}`);
                label.textContent = window.NovaI18n?.t(`project.status_${projectStatus}`) || projectStatus;
            }
        }
    }

    async function showTargetVerificationPopup(message) {
        if (window.NovaUI?.alert) {
            await window.NovaUI.alert({
                title: t('dashboard.target_verify_title'),
                description: message,
                confirmText: t('common.understood'),
                variant: 'warning',
            });
        } else if (typeof window.mandalaToast === 'function') {
            window.mandalaToast(message, 'warning');
        }
    }

    async function toggleTargetTask(taskId) {
        if (!previewContainer || !taskId) return;
        const row = previewContainer.querySelector(`.nova-goal-item[data-task-id="${CSS.escape(String(taskId))}"]`);
        if (!row || row.dataset.busy === 'true') return;

        const prevStatus = row.dataset.taskStatus || 'running';
        const wasCompleted = prevStatus === 'completed';
        const nextCompleted = !wasCompleted;
        const projectProgress = Math.max(0, Math.min(100, parseInt(row.dataset.projectProgress ?? '0', 10) || 0));

        if (!wasCompleted && projectProgress < 100) {
            await showTargetVerificationPopup(t('dashboard.target_progress_locked', { progress: projectProgress }));
            return;
        }

        if (!wasCompleted && (prevStatus === 'planning' || prevStatus === 'running')) {
            row.dataset.prevStatus = prevStatus;
        }
        const restoreCandidate = (row.dataset.prevStatus === 'planning' || row.dataset.prevStatus === 'running')
            ? row.dataset.prevStatus
            : 'running';
        const optimisticStatus = nextCompleted ? 'completed' : restoreCandidate;

        row.dataset.busy = 'true';
        const btn = row.querySelector('.js-preview-toggle-task');
        if (btn) btn.disabled = true;

        applyGoalItemState(row, optimisticStatus);
        syncTargetCardOrderAndCounter();

        try {
            const res = await fetch(`${toggleUrlBase}/${taskId}/toggle`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ completed: nextCompleted, target_type: row.dataset.targetType || 'task' }),
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.status) {
                if (data.requires_verification || res.status === 422) {
                    applyGoalItemState(row, prevStatus);
                    syncTargetCardOrderAndCounter();
                    const serverProgress = Number.isFinite(Number(data.project_progress))
                        ? Number(data.project_progress)
                        : projectProgress;
                    await showTargetVerificationPopup(t('dashboard.target_progress_locked', { progress: serverProgress }));
                    return;
                }
                throw new Error(t('dashboard.target_error_toast'));
            }

            const serverStatus = data.task_status || optimisticStatus;
            if (serverStatus === 'planning' || serverStatus === 'running') {
                row.dataset.prevStatus = serverStatus;
            }
            applyGoalItemState(row, serverStatus);
            syncTargetCardOrderAndCounter();
            if (data.project_progress !== undefined) {
                row.dataset.projectProgress = String(Math.max(0, Math.min(100, parseInt(data.project_progress, 10) || 0)));
            }
            if (data.project_status) {
                row.dataset.projectStatus = data.project_status;
            }
            syncProjectTileProgress(data.project_id, data.project_progress, data.project_status);
            if (nextCompleted && Number(data.project_progress) === 100 && typeof window.mandalaToast === 'function') {
                window.mandalaToast(t('dashboard.target_completed_toast'), 'success');
            }
        } catch (error) {
            applyGoalItemState(row, prevStatus);
            syncTargetCardOrderAndCounter();
            if (typeof window.mandalaToast === 'function') {
                window.mandalaToast(t('dashboard.target_error_toast'), 'error');
            }
        } finally {
            row.dataset.busy = 'false';
            if (btn) btn.disabled = false;
        }
    }

    previewContainer?.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-preview-toggle-task');
        if (!btn) return;
        e.preventDefault();
        toggleTargetTask(btn.dataset.taskId);
    });

    previewContainer?.addEventListener('keydown', (e) => {
        const btn = e.target.closest('.js-preview-toggle-task');
        if (!btn) return;
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            toggleTargetTask(btn.dataset.taskId);
        }
    });

    document.querySelectorAll('.nova-card-interactive[role="button"]').forEach((card) => {
        card.addEventListener('keydown', (e) => {
            if (e.target.closest('button, a, input, select, textarea, .js-preview-toggle-task')) return;
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                card.click();
            }
        });
    });
}
</script>
