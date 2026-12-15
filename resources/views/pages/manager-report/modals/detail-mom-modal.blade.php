<div class="modal fade" id="modalDetailMom" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fs-3 fw-bold" data-i18n="mom.detail">Detail Minutes of Meeting</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <div class="modal-body py-6">
                @include('pages.minutes-of-meeting.partials.detail-content')
            </div>

            <div class="modal-footer border-0 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" data-i18n="common.back">Kembali</button>
                <a href="#" id="reportMomModalEditBtn" class="btn btn-primary fw-semibold d-inline-flex align-items-center gap-2">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    <span data-i18n="common.edit">Edit</span>
                </a>
            </div>
        </div>
    </div>
</div>
