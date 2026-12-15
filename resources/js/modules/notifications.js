import { NovaI18n } from './i18n.js';
import { escapeHtml } from './mom-detail.js';

export const NovaBrowserNotifications = {
    isSupported() {
        return typeof window !== 'undefined' && 'Notification' in window;
    },

    getPermission() {
        if (!this.isSupported()) return 'unsupported';
        return window.Notification.permission || 'default';
    },

    syncControls() {
        const perm = this.getPermission();
        const statusTextMap = {
            granted: NovaI18n.t('notifications.browser_status_granted') || 'Notifikasi Browser Aktif',
            denied: NovaI18n.t('notifications.browser_status_denied') || 'Diblokir di Browser',
            default: NovaI18n.t('notifications.browser_status_default') || 'Notifikasi Browser Belum Aktif',
            unsupported: NovaI18n.t('notifications.browser_status_unsupported') || 'Browser Tidak Mendukung',
        };
        const badgeClassMap = {
            granted: 'badge-light-success',
            denied: 'badge-light-danger',
            default: 'badge-light-warning',
            unsupported: 'badge-light-dark',
        };

        document.querySelectorAll('[data-browser-notif-status]').forEach((el) => {
            el.textContent = statusTextMap[perm] || statusTextMap.default;
            if (el.classList.contains('badge')) {
                el.classList.remove('badge-light-success', 'badge-light-danger', 'badge-light-warning', 'badge-light-dark');
                el.classList.add(badgeClassMap[perm] || 'badge-light-warning');
            }
        });

        document.querySelectorAll('[data-browser-notif-enable]').forEach((btn) => {
            if (perm === 'granted' || perm === 'unsupported') {
                btn.classList.add('d-none');
            } else {
                btn.classList.remove('d-none');
            }
        });
    },

    async requestPermission() {
        if (!this.isSupported()) {
            window.mandalaToast?.(NovaI18n.t('notifications.browser_unsupported_toast') || 'Browser Anda tidak mendukung Web Notifications.', 'error');
            return 'unsupported';
        }
        if (window.Notification.permission === 'denied') {
            window.mandalaToast?.(NovaI18n.t('notifications.browser_denied_toast') || 'Izin notifikasi diblokir. Aktifkan melalui ikon gembok di address bar browser.', 'warning');
            this.syncControls();
            return 'denied';
        }
        try {
            const result = await window.Notification.requestPermission();
            this.syncControls();
            if (result === 'granted') {
                window.mandalaToast?.(NovaI18n.t('notifications.browser_enabled_toast') || 'Notifikasi browser berhasil diaktifkan!', 'success');
            } else if (result === 'denied') {
                window.mandalaToast?.(NovaI18n.t('notifications.browser_denied_toast') || 'Izin notifikasi browser ditolak.', 'warning');
            }
            return result;
        } catch (_) {
            return this.getPermission();
        }
    },

    show(title, options = {}) {
        if (!this.isSupported() || window.Notification.permission !== 'granted') return null;
        try {
            const notif = new window.Notification(title || 'Nova Notification', {
                body: options.body || '',
                icon: options.icon || '/media/icon.png',
                tag: options.tag || undefined,
            });
            notif.onclick = () => {
                try {
                    window.focus();
                    if (options.url && options.url !== '#') {
                        if (window.Turbo && typeof window.Turbo.visit === 'function') {
                            window.Turbo.visit(options.url);
                        } else {
                            window.location.href = options.url;
                        }
                    }
                    notif.close();
                } catch (_) {}
            };
            return notif;
        } catch (_) {
            return null;
        }
    },

    async sendTest(custom = {}) {
        let perm = this.getPermission();
        if (perm === 'default') {
            perm = await this.requestPermission();
        }

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        try {
            const res = await fetch('/notifications/test-browser', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(custom),
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.status) {
                const n = data.notification || {};
                if (perm === 'granted') {
                    this.show(n.title || 'Tes Notifikasi Browser Nova', {
                        body: n.body || '',
                        url: n.url || '/notifications',
                        tag: n.id ? `nova-notif-${n.id}` : undefined,
                    });
                    window.mandalaToast?.(NovaI18n.t('notifications.browser_test_sent') || 'Notifikasi browser & lonceng berhasil dikirim!', 'success');
                } else {
                    window.mandalaToast?.(NovaI18n.t('notifications.browser_test_inapp_only') || 'Notifikasi dikirim ke lonceng kanan atas (aktifkan izin browser untuk popup desktop).', 'info');
                }
                window.NovaNotifications?.refresh?.();
                return data;
            }
            window.mandalaToast?.(data.message || 'Gagal mengirim notifikasi tes.', 'error');
        } catch (_) {
            window.mandalaToast?.('Gagal mengirim notifikasi tes.', 'error');
        }
        return null;
    },
};

let notificationCheckInterval = null;
export function initNotifications() {
    const toggle = document.getElementById('novaNotificationToggle');
    const listContainer = document.getElementById('novaNotificationList');
    const badge = toggle?.querySelector('[data-notification-count]');
    const markAllBtn = document.getElementById('novaMarkAllRead');

    NovaBrowserNotifications.syncControls();

    document.querySelectorAll('[data-browser-notif-enable]').forEach((btn) => {
        if (btn.dataset.novaBrowserNotifBound === 'true') return;
        btn.dataset.novaBrowserNotifBound = 'true';
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            NovaBrowserNotifications.requestPermission();
        });
    });

    document.querySelectorAll('[data-browser-notif-test]').forEach((btn) => {
        if (btn.dataset.novaBrowserTestBound === 'true') return;
        btn.dataset.novaBrowserTestBound = 'true';
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            NovaBrowserNotifications.sendTest();
        });
    });

    if (!toggle || !listContainer) return;

    const currentUserId = document.querySelector('meta[name="user-id"]')?.content || 'guest';
    const seenStorageKey = `nova_last_notified_id_${currentUserId}`;

    const resolveActorPhoto = (photo) => {
        if (!photo) return '/media/avatars/blank.png';
        const raw = String(photo);
        if (raw.startsWith('http://') || raw.startsWith('https://') || raw.startsWith('/')) {
            return raw;
        }
        return `/user-photo/${encodeURIComponent(raw.split('/').pop())}`;
    };

    const formatTimeAgo = (dateStr) => {
        const date = new Date(dateStr);
        const diffSec = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));
        if (diffSec < 60) return NovaI18n.t('time.just_now') || 'Baru saja';
        if (diffSec < 3600) return NovaI18n.t('time.minutes_ago', { count: Math.floor(diffSec / 60) });
        if (diffSec < 86400) return NovaI18n.t('time.hours_ago', { count: Math.floor(diffSec / 3600) });
        return NovaI18n.t('time.days_ago', { count: Math.floor(diffSec / 86400) });
    };

    const updateBadgeCount = (count) => {
        if (!badge) return;
        const nextCount = Math.max(0, Number(count) || 0);
        badge.textContent = nextCount > 99 ? '99+' : String(nextCount);
        badge.style.display = nextCount > 0 ? 'flex' : 'none';
    };

    const dispatchNewBrowserNotifications = (notifications, enabled) => {
        if (!enabled || !Array.isArray(notifications) || notifications.length === 0) return;

        const maxId = notifications.reduce((acc, n) => Math.max(acc, Number(n.id) || 0), 0);
        const storedRaw = localStorage.getItem(seenStorageKey);
        if (storedRaw === null) {
            localStorage.setItem(seenStorageKey, String(maxId));
            return;
        }

        const lastSeenId = parseInt(storedRaw, 10) || 0;
        if (maxId <= lastSeenId) return;

        const freshUnread = notifications
            .filter((n) => !n.read_at && Number(n.id) > lastSeenId)
            .sort((a, b) => Number(a.id) - Number(b.id));

        localStorage.setItem(seenStorageKey, String(maxId));

        if (NovaBrowserNotifications.getPermission() === 'granted') {
            freshUnread.slice(-3).forEach((n) => {
                NovaBrowserNotifications.show(n.title, {
                    body: n.body || '',
                    url: n.url || '/',
                    tag: `nova-notif-${n.id}`,
                });
            });
        }
    };

    const updateNotificationUI = (notifications, unreadCount) => {
        updateBadgeCount(unreadCount);
        if (!Array.isArray(notifications) || notifications.length === 0) {
            listContainer.innerHTML = `<div class="text-center py-5 text-muted">${NovaI18n.t('notifications.empty') || 'Tidak ada notifikasi'}</div>`;
            return;
        }
        const deleteLabel = NovaI18n.t('notifications.delete_item') || 'Hapus notifikasi';
        listContainer.innerHTML = notifications.map((n) => {
            const actorName = escapeHtml(n.actor?.name || 'System');
            const avatarSrc = escapeHtml(resolveActorPhoto(n.actor?.photo));
            const timeAgo = formatTimeAgo(n.created_at);
            const unreadClass = n.read_at ? '' : 'unread';
            const href = n.url ? escapeHtml(n.url) : '#';
            const hasTarget = n.has_target ? 'true' : 'false';
            const targetAvailable = n.target_available ? 'true' : 'false';
            return `<div class="nova-notification-item ${unreadClass}" data-notification-id="${n.id}" data-has-target="${hasTarget}" data-target-available="${targetAvailable}">
                <a href="${href}" class="nova-notification-item__link">
                    <img src="${avatarSrc}" onerror="this.onerror=null;this.src='/media/avatars/blank.png';" alt="${actorName}" class="nova-notification-item__avatar">
                    <div class="nova-notification-item__content">
                        <div class="nova-notification-item__title">${escapeHtml(n.title)}</div>
                        ${n.body ? `<div class="nova-notification-item__body">${escapeHtml(n.body)}</div>` : ''}
                        <div class="nova-notification-item__time">${timeAgo}</div>
                    </div>
                </a>
                <button type="button" class="nova-notification-item__delete" data-notification-delete="${n.id}" aria-label="${escapeHtml(deleteLabel)}" title="${escapeHtml(deleteLabel)}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>`;
        }).join('');

        listContainer.querySelectorAll('.nova-notification-item__link').forEach((link) => {
            link.addEventListener('click', async (e) => {
                e.preventDefault();
                const item = link.closest('.nova-notification-item');
                const id = item?.dataset.notificationId;
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                let targetUrl = link.getAttribute('href');
                if (targetUrl === '#') targetUrl = null;
                let hasTarget = item?.dataset.hasTarget === 'true';
                let targetAvailable = item?.dataset.targetAvailable === 'true';

                if (id) {
                    try {
                        const res = await fetch(`/notifications/${id}/read`, {
                            method: 'PUT',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                        });
                        if (res.ok) {
                            const data = await res.json().catch(() => ({}));
                            item.classList.remove('unread');
                            if (typeof data.unread_count === 'number') {
                                updateBadgeCount(data.unread_count);
                            }
                            if (typeof data.has_target === 'boolean') {
                                hasTarget = data.has_target;
                            }
                            if (typeof data.target_available === 'boolean') {
                                targetAvailable = data.target_available;
                            }
                            targetUrl = data.url || null;
                        }
                    } catch (_) {}
                }

                if (hasTarget && !targetAvailable) {
                    window.mandalaToast?.(NovaI18n.t('notifications.target_unavailable') || 'Data sudah tidak tersedia', 'warning');
                    return;
                }

                if (targetUrl) {
                    if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                        bootstrap.Dropdown.getInstance(toggle)?.hide();
                    }
                    if (window.Turbo?.visit) {
                        window.Turbo.visit(targetUrl);
                    } else {
                        window.location.href = targetUrl;
                    }
                }
            });
        });

        listContainer.querySelectorAll('.nova-notification-item__delete').forEach((delBtn) => {
            delBtn.addEventListener('click', async (e) => {
                e.preventDefault();
                e.stopPropagation();
                const id = delBtn.dataset.notificationDelete;
                const item = delBtn.closest('.nova-notification-item');
                if (!id || !item || delBtn.disabled) return;
                delBtn.disabled = true;

                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), 15000);
                try {
                    const res = await fetch(`/notifications/${id}`, {
                        method: 'DELETE',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        signal: controller.signal,
                    });
                    if (!res.ok) {
                        delBtn.disabled = false;
                        window.mandalaToast?.(NovaI18n.t('notifications.delete_failed') || 'Gagal menghapus notifikasi', 'error');
                        return;
                    }
                    const data = await res.json().catch(() => ({}));
                    item.remove();
                    if (typeof data.unread_count === 'number') {
                        updateBadgeCount(data.unread_count);
                    }
                    if (!listContainer.querySelector('.nova-notification-item')) {
                        listContainer.innerHTML = `<div class="text-center py-5 text-muted">${NovaI18n.t('notifications.empty') || 'Tidak ada notifikasi'}</div>`;
                    }
                    window.mandalaToast?.(NovaI18n.t('notifications.deleted_toast') || 'Notifikasi dihapus', 'success');
                } catch (_) {
                    delBtn.disabled = false;
                    window.mandalaToast?.(NovaI18n.t('notifications.delete_failed') || 'Gagal menghapus notifikasi', 'error');
                } finally {
                    clearTimeout(timer);
                }
            });
        });
    };

    const fetchNotifications = async () => {
        try {
            const res = await fetch('/notifications/unread', {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            const list = data.notifications || [];
            const unreadCount = Number(data.unread_count) || 0;
            updateNotificationUI(list, unreadCount);
            dispatchNewBrowserNotifications(list, data.notifications_enabled !== false);
        } catch (_) {}
    };

    window.NovaNotifications = {
        refresh: fetchNotifications,
        browser: NovaBrowserNotifications,
    };

    if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
        try {
            bootstrap.Dropdown.getOrCreateInstance(toggle);
        } catch (_) {}
    }

    if (toggle.dataset.novaNotifBound !== 'true') {
        toggle.dataset.novaNotifBound = 'true';
        toggle.addEventListener('show.bs.dropdown', fetchNotifications);
        toggle.addEventListener('click', () => {
            if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                try {
                    bootstrap.Dropdown.getOrCreateInstance(toggle);
                } catch (_) {}
            }
            fetchNotifications();
        });
    }

    if (markAllBtn && markAllBtn.dataset.novaMarkAllBound !== 'true') {
        markAllBtn.dataset.novaMarkAllBound = 'true';
        markAllBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            e.stopPropagation();
            try {
                await fetch('/notifications/read-all', {
                    method: 'PUT',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                });
                fetchNotifications();
            } catch (_) {}
        });
    }

    fetchNotifications();
    if (notificationCheckInterval) clearInterval(notificationCheckInterval);
    notificationCheckInterval = setInterval(fetchNotifications, 20000);
}

