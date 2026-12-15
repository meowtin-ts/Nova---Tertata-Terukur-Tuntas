<div class="modal fade" id="novaNotificationModal" tabindex="-1" aria-labelledby="novaNotificationModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header border-0 pb-2">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="modal-title fw-bold mb-0" id="novaNotificationModalTitle" data-i18n="notifications.title">Notifikasi</h5>
                    <span class="badge badge-light-danger d-none" id="novaModalUnreadBadge">0</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-light btn-sm" id="novaModalMarkAllRead" data-i18n="notifications.mark_all_read">
                        Tandai semua dibaca
                    </button>
                    <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                </div>
            </div>

            <div class="px-6 pb-3 d-flex align-items-center gap-2 border-bottom">
                <div class="nova-segmented" role="group" aria-label="Filter notifikasi">
                    <button type="button" class="nova-segmented__btn is-active" data-notif-filter="all" data-i18n="notifications.filter_all">Semua</button>
                    <button type="button" class="nova-segmented__btn" data-notif-filter="unread" data-i18n="notifications.filter_unread">Belum Dibaca</button>
                </div>
            </div>

            <div class="modal-body p-0">
                <div id="novaModalNotificationList" class="overflow-auto nova-notification-modal__list">
                    <div class="text-center py-6 text-muted" data-i18n="notifications.empty">Tidak ada notifikasi</div>
                </div>
            </div>
        </div>
    </div>
</div>
