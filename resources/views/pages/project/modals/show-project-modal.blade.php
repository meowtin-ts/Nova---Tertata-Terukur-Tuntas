<div class="modal fade" id="modalShowProject" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fs-3 fw-bold" data-i18n="project.detail">Detail Project</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <div class="modal-body py-6">
                <div class="nova-detail-stack">
                    {{-- 1. INFORMASI PROJECT --}}
                    <section class="nova-detail-section">
                        <h6 class="nova-detail-section__title" data-i18n="project.info_section">Informasi Project</h6>
                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="project.field_code">Kode Project</span>
                                    <span class="nova-detail-field__value" id="show_project_code">-</span>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="project.field_name">Nama Project</span>
                                    <span class="nova-detail-field__value" id="show_project_name">-</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="project.field_client">Client</span>
                                    <span class="nova-detail-field__value" id="show_client_name">-</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="project.field_status">Status</span>
                                    <div><span class="badge badge-light-primary" id="show_status">-</span></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="project.field_phase">Phase</span>
                                    <div><span class="badge badge-light-dark" id="show_phase">-</span></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="project.field_priority">Prioritas</span>
                                    <span class="nova-detail-field__value text-capitalize" id="show_priority">-</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="project.start_date">Tanggal Mulai</span>
                                    <span class="nova-detail-field__value" id="show_start_date">-</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="project.end_date">Tanggal Selesai</span>
                                    <span class="nova-detail-field__value" id="show_end_date">-</span>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="nova-detail-field">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span class="nova-detail-field__label" data-i18n="report.col_progress">Progres</span>
                                        <span class="fs-8 fw-bold text-primary" id="show_progress_text">0%</span>
                                    </div>
                                    <div class="progress h-10px mt-1">
                                        <div id="show_progress_bar" class="progress-bar bg-primary" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- 2. DESKRIPSI --}}
                    <section class="nova-detail-section">
                        <h6 class="nova-detail-section__title" data-i18n="project.field_description">Deskripsi</h6>
                        <div class="nova-detail-rich" id="show_description">
                            <span class="text-muted">-</span>
                        </div>
                    </section>

                    {{-- 3. DOKUMEN PROJECT --}}
                    <section class="nova-detail-section">
                        <h6 class="nova-detail-section__title" data-i18n="project.field_documents">Dokumen Project</h6>
                        <div id="show_document_list">
                            <span class="text-muted">-</span>
                        </div>
                    </section>

                    {{-- 4. DAFTAR TUGAS --}}
                    <section class="nova-detail-section">
                        <h6 class="nova-detail-section__title" data-i18n="project.field_tasks">Daftar Tugas</h6>
                        <div id="show_task_list">
                            <span class="text-muted">-</span>
                        </div>
                    </section>
                </div>
            </div>

            <div class="modal-footer border-0 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
                <a href="#" id="showProjectPageLink" class="btn btn-primary fw-semibold d-inline-flex align-items-center gap-2">
                    <span data-i18n="project.open_workspace">Buka Detail & Kanban</span>
                </a>
            </div>
        </div>
    </div>
</div>
