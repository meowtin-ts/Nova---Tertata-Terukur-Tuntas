<div class="modal fade" id="modalCreateLeave" tabindex="-1" aria-labelledby="modalCreateLeaveTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalCreateLeaveTitle" data-i18n="mom_leave.create_title">Ajukan Izin Tidak Mengikuti MoM</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light ms-2" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <form id="formCreateLeave" action="{{ route('mom-leave.store') }}" method="POST" novalidate>
                @csrf
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="leaveMomSelect" data-i18n="mom_leave.field_mom">Pilih MoM / Meeting</label>
                            <select id="leaveMomSelect" name="minutes_of_meeting_id" class="form-select form-select-solid">
                                <option value="" data-i18n="mom_leave.select_mom">— Pilih MoM (opsional) —</option>
                                @foreach ($momOptions as $mom)
                                    <option
                                        value="{{ $mom['id'] }}"
                                        data-project-id="{{ $mom['project_id'] ?? '' }}"
                                        data-date="{{ $mom['meeting_date'] }}"
                                    >{{ $mom['label'] }}</option>
                                @endforeach
                            </select>
                            <div class="form-text" data-i18n="mom_leave.field_mom_hint">Jika MoM belum ada, cukup isi project dan tanggal meeting di bawah.</div>
                            <div class="invalid-feedback" data-error-for="minutes_of_meeting_id"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="leaveProjectSelect" data-i18n="mom_leave.field_project">Project (opsional)</label>
                            <select id="leaveProjectSelect" name="project_id" class="form-select form-select-solid">
                                <option value="" data-i18n="mom_leave.select_project">— Pilih Project —</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error-for="project_id"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="leaveMeetingDate" data-i18n="mom_leave.field_date">Tanggal Meeting</label>
                            <input type="date" id="leaveMeetingDate" name="meeting_date" class="form-control form-control-solid">
                            <div class="invalid-feedback" data-error-for="meeting_date"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold" for="leaveReason" data-i18n="mom_leave.field_reason">Alasan Tidak Hadir</label>
                            <textarea id="leaveReason" name="reason" rows="4" class="form-control form-control-solid" maxlength="1000" required placeholder="Contoh: sakit, cuti, atau bentrok dengan jadwal lain..."></textarea>
                            <div class="invalid-feedback" data-error-for="reason"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold" id="btnSubmitLeave" data-i18n="mom_leave.submit">Kirim Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
</div>
