<div class="modal fade" id="modalShowClient" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div id="formShowClient" class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fs-3 fw-bold" data-i18n="client.detail">Detail Client</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <div class="modal-body py-6">
                <input type="hidden" id="show_id" name="id">

                <div class="nova-detail-stack">
                    <section class="nova-detail-section">
                        <h6 class="nova-detail-section__title" data-i18n="client.info_section">Informasi Client</h6>
                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="client.col_code">Kode</span>
                                    <span class="nova-detail-field__value" id="show_client_code">-</span>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="client.field_name">Nama Client</span>
                                    <span class="nova-detail-field__value" id="show_client_name">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="client.field_type">Tipe Client</span>
                                    <span class="nova-detail-field__value text-capitalize" id="show_client_type">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="client.col_status">Status</span>
                                    <div><span class="badge badge-light-primary text-capitalize" id="show_status">-</span></div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="nova-detail-section">
                        <h6 class="nova-detail-section__title" data-i18n="client.contact_section">Kontak & PIC</h6>
                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="client.field_pic">Nama PIC</span>
                                    <span class="nova-detail-field__value" id="show_pic_name">-</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="client.field_email">Email</span>
                                    <span class="nova-detail-field__value" id="show_email">-</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="client.field_phone">Telepon</span>
                                    <span class="nova-detail-field__value" id="show_phone">-</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="nova-detail-section">
                        <h6 class="nova-detail-section__title" data-i18n="client.field_address">Alamat</h6>
                        <div class="nova-detail-rich" id="show_address">
                            <span class="text-muted">-</span>
                        </div>
                    </section>

                    <section class="nova-detail-section">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="nova-detail-section__title mb-0" data-i18n="client.projects_section">Daftar Project</h6>
                            <span class="badge badge-light-primary" id="show_client_projects_count">0</span>
                        </div>
                        <div id="show_client_projects_list">
                            <span class="text-muted">-</span>
                        </div>
                        <div id="show_client_projects_extra" class="d-none mt-3"></div>
                        <div class="mt-3">
                            <button type="button" class="btn btn-sm btn-light fw-semibold d-none" id="show_client_projects_toggle" aria-expanded="false">
                                <span id="show_client_projects_toggle_label" data-i18n="client.show_all_projects">Lihat Semua</span>
                            </button>
                        </div>
                        <div id="show_client_projects_dropdown_wrap" class="d-none mt-3">
                            <select id="show_client_projects_select" class="form-select form-select-solid" data-placeholder="Pilih project..." data-search-placeholder="Cari project..."></select>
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