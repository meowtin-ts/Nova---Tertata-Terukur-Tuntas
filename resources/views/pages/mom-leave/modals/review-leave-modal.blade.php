<div class="modal fade" id="modalReviewLeave" tabindex="-1" aria-labelledby="modalReviewLeaveTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalReviewLeaveTitle" data-i18n="mom_leave.detail_title">Detail Pengajuan Izin</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light ms-2" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <div class="modal-body">
                <div id="leaveDetailLoading" class="d-none py-8 text-center">
                    <span class="spinner-border spinner-border-sm text-primary me-2" aria-hidden="true"></span>
                    <span class="text-muted fw-semibold" data-i18n="common.loading">Memuat data...</span>
                </div>

                <div id="leaveDetailBody" class="nova-detail-stack d-none">
                    <section class="nova-detail-section">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <span class="badge badge-light" id="leaveDetailStatus">-</span>
                        </div>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="mom_leave.col_requester">Pemohon</span>
                                    <span class="nova-detail-field__value" id="leaveDetailRequester">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="mom_leave.col_date">Tanggal Meeting</span>
                                    <span class="nova-detail-field__value" id="leaveDetailDate">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="mom_leave.field_mom">Meeting</span>
                                    <span class="nova-detail-field__value" id="leaveDetailMeeting">-</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="mom_leave.field_project">Project</span>
                                    <span class="nova-detail-field__value" id="leaveDetailProject">-</span>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="mom_leave.field_reason">Alasan</span>
                                    <div class="nova-detail-rich" id="leaveDetailReason">-</div>
                                </div>
                            </div>
                            <div class="col-12 d-none" id="leaveReviewResult">
                                <div class="nova-detail-field">
                                    <span class="nova-detail-field__label" data-i18n="mom_leave.field_review">Hasil Peninjauan</span>
                                    <div class="nova-detail-rich" id="leaveDetailReviewNote">-</div>
                                </div>
                            </div>
                        </div>
                    </section>

                    @can('manage-mom-leave')
                    <section class="nova-detail-section d-none" id="leaveReviewFormSection">
                        <h6 class="nova-detail-section__title" data-i18n="mom_leave.review_section">Tinjau Pengajuan</h6>
                        <form id="formReviewLeave" novalidate>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold" for="leaveReviewStatus" data-i18n="mom_leave.field_decision">Keputusan</label>
                                    <select id="leaveReviewStatus" name="status" class="form-select form-select-solid">
                                        <option value="approved" data-i18n="mom_leave.approve">Setujui</option>
                                        <option value="rejected" data-i18n="mom_leave.reject">Tolak</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold" for="leaveReviewNote" data-i18n="mom_leave.field_review_note">Catatan (opsional)</label>
                                    <textarea id="leaveReviewNote" name="review_note" rows="3" class="form-control form-control-solid" maxlength="1000" placeholder="Tulis catatan untuk pemohon..."></textarea>
                                </div>
                                <div class="col-12 d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary fw-semibold" id="btnSubmitLeaveReview" data-i18n="mom_leave.review">Simpan Keputusan</button>
                                </div>
                            </div>
                        </form>
                    </section>
                    @endcan
                </div>
            </div>

            <div class="modal-footer border-0 justify-content-between">
                <button type="button" class="btn btn-light-danger fw-semibold d-none" id="btnDeleteLeaveDetail" data-i18n="common.delete">Hapus</button>
                <button type="button" class="btn btn-light fw-semibold ms-auto" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
            </div>
        </div>
    </div>
</div>
