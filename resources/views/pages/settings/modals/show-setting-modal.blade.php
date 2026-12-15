<div class="modal fade" id="modalShowSetting" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fs-3 fw-bold" data-i18n="settings.detail">Detail Pengaturan</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup">✕</button>
            </div>
            <div class="modal-body py-6">
                <div class="nova-detail-stack">
                    <section class="nova-detail-section">
                        <h6 class="nova-detail-section__title" data-i18n="settings.info_section">Informasi Pengaturan</h6>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="settings.col_key">Key</span>
                                    <span class="nova-detail-field__value font-monospace" id="show_setting_key">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="settings.col_group">Grup</span>
                                    <div><span class="badge badge-light-primary text-capitalize" id="show_setting_group">-</span></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="settings.col_label">Label</span>
                                    <span class="nova-detail-field__value" id="show_setting_label">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="settings.col_value">Nilai</span>
                                    <span class="nova-detail-field__value" id="show_setting_value">-</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="nova-detail-section">
                        <h6 class="nova-detail-section__title" data-i18n="project.field_description">Deskripsi</h6>
                        <div class="nova-detail-rich" id="show_setting_desc">
                            <span class="text-muted">-</span>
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
