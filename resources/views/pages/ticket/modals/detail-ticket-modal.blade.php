<div class="modal fade" id="modalTicketDetail" tabindex="-1" aria-labelledby="modalTicketDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalTicketDetailTitle" data-i18n="ticket.detail_title">Detail Tiket</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light ms-2" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <div class="modal-body">
                <div id="ticketDetailLoading" class="d-none py-8 text-center">
                    <span class="spinner-border spinner-border-sm text-primary me-2" aria-hidden="true"></span>
                    <span class="text-muted fw-semibold" data-i18n="common.loading">Memuat data...</span>
                </div>

                <div id="ticketDetailBody" class="nova-detail-stack d-none">
                    <section class="nova-detail-section">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <span class="badge badge-light-dark" id="ticketDetailCode">-</span>
                            <span class="badge badge-light" id="ticketDetailType">-</span>
                            <span class="badge badge-light" id="ticketDetailPriority">-</span>
                            <span class="badge badge-light" id="ticketDetailStatus">-</span>
                        </div>
                        <h4 class="fw-bold mb-2" id="ticketDetailTitleText">-</h4>
                        <div class="nova-detail-rich" id="ticketDetailDescription">-</div>
                    </section>

                    <section class="nova-detail-section">
                        <h6 class="nova-detail-section__title" data-i18n="ticket.section_info">Informasi Tiket</h6>
                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="ticket.col_creator">Pembuat</span>
                                    <span class="nova-detail-field__value" id="ticketDetailCreator">-</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="ticket.field_project">Project</span>
                                    <span class="nova-detail-field__value" id="ticketDetailProject">-</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="ticket.field_assignee">Penanggung Jawab</span>
                                    <span class="nova-detail-field__value" id="ticketDetailAssignee">-</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="ticket.field_created_at">Dibuat Pada</span>
                                    <span class="nova-detail-field__value" id="ticketDetailCreatedAt">-</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="ticket.field_resolved_at">Diselesaikan Pada</span>
                                    <span class="nova-detail-field__value" id="ticketDetailResolvedAt">-</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="ticket.field_customer_email">Email Pembuat</span>
                                    <span class="nova-detail-field__value" id="ticketDetailCreatorEmail">-</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="nova-detail-section d-none" id="ticketResolutionSection">
                        <h6 class="nova-detail-section__title" data-i18n="ticket.section_resolution">Catatan Penyelesaian</h6>
                        <div class="nova-detail-rich" id="ticketDetailResolution">-</div>
                    </section>

                    @can('manage-tickets')
                    <section class="nova-detail-section" id="ticketHandlerSection">
                        <h6 class="nova-detail-section__title" data-i18n="ticket.section_handle">Tindak Lanjut Manager</h6>
                        <form id="formHandleTicket" novalidate>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="ticketHandleStatus" data-i18n="ticket.field_status">Status</label>
                                    <select id="ticketHandleStatus" name="status" class="form-select form-select-solid">
                                        <option value="open" data-i18n="ticket.status_open">Terbuka</option>
                                        <option value="in_progress" data-i18n="ticket.status_in_progress">Diproses</option>
                                        <option value="resolved" data-i18n="ticket.status_resolved">Selesai</option>
                                        <option value="closed" data-i18n="ticket.status_closed">Ditutup</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="ticketHandleAssignee" data-i18n="ticket.field_assignee">Penanggung Jawab</label>
                                    <select id="ticketHandleAssignee" name="assigned_to" class="form-select form-select-solid">
                                        <option value="" data-i18n="ticket.unassigned">Belum ditugaskan</option>
                                        @foreach ($handlers as $handler)
                                            <option value="{{ $handler->id }}">{{ $handler->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold" for="ticketHandleResolution" data-i18n="ticket.field_resolution">Catatan Penyelesaian</label>
                                    <textarea id="ticketHandleResolution" name="resolution_note" rows="3" class="form-control form-control-solid" placeholder="Tulis tindakan yang sudah dilakukan..."></textarea>
                                </div>
                                <div class="col-12 d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary fw-semibold" id="btnSaveTicketHandler" data-i18n="ticket.save_handle">Simpan Perubahan</button>
                                </div>
                            </div>
                        </form>
                    </section>
                    @endcan
                </div>
            </div>

            <div class="modal-footer border-0 justify-content-between">
                <button type="button" class="btn btn-light-danger fw-semibold d-none" id="btnDeleteTicketDetail" data-i18n="common.delete">Hapus</button>
                <button type="button" class="btn btn-light fw-semibold ms-auto" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
            </div>
        </div>
    </div>
</div>
