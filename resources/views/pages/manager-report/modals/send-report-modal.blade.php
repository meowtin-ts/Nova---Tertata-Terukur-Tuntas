@can('send-manager-report')
    <div class="modal fade" id="modalSendReportToAdmin" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="formSendReportToAdmin" action="{{ route('manager-report.send') }}" method="POST">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold" data-i18n="report.send_to_admin">Kirim Laporan ke Admin</h5>
                        <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
                    </div>
                    <div class="modal-body d-flex flex-column gap-4">
                        <div class="p-3 rounded-3 border fs-8 nova-report-note-box">
                            <div class="fw-semibold mb-1" data-i18n="report.summary_label">Ringkasan laporan saat ini</div>
                            <div class="text-muted" data-i18n="report.summary_text" data-i18n-params='{{ json_encode(["total" => $stats['total'], "running" => $stats['running'], "completed" => $stats['completed'], "mom" => $stats['total_mom']]) }}'>Total {{ $stats['total'] }} proyek: {{ $stats['running'] }} berjalan, {{ $stats['completed'] }} selesai, dan {{ $stats['total_mom'] }} MoM bulan ini.</div>
                        </div>

                        <div>
                            <label class="form-label fw-semibold required" for="reportTargetAdmin" data-i18n="report.target_admin">Kirim ke Admin</label>
                            <select id="reportTargetAdmin" name="admin_id" data-nova-select data-allow-clear="false" class="form-select form-select-solid" required>
                                <option value="all" data-i18n="report.all_admin">Semua Admin</option>
                                @foreach ($admins as $adm)
                                    <option value="{{ $adm->id }}">{{ $adm->name }} ({{ $adm->email }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="form-label fw-semibold" for="reportSendNote" data-i18n="report.send_note">Catatan tambahan</label>
                            <textarea id="reportSendNote" name="note" rows="3" maxlength="500" class="form-control form-control-solid" placeholder="Tulis catatan atau progres penting untuk Admin..." data-i18n-placeholder="report.send_note_placeholder"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                        <button type="submit" class="btn btn-primary" data-i18n="report.send_btn">Kirim Laporan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan
