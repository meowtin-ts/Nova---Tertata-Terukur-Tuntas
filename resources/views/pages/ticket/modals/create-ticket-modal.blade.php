<div class="modal fade" id="modalCreateTicket" tabindex="-1" aria-labelledby="modalCreateTicketTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalCreateTicketTitle" data-i18n="ticket.create_title">Buat Tiket Baru</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light ms-2" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <form id="formCreateTicket" action="{{ route('ticket.store') }}" method="POST" novalidate>
                @csrf
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="ticketTitle" data-i18n="ticket.field_title">Judul Tiket</label>
                            <input type="text" id="ticketTitle" name="title" class="form-control form-control-solid" maxlength="160" required placeholder="Contoh: Halaman laporan error saat dibuka">
                            <div class="invalid-feedback" data-error-for="title"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="ticketType" data-i18n="ticket.field_type">Tipe</label>
                            <select id="ticketType" name="type" class="form-select form-select-solid" required>
                                <option value="issue" data-i18n="ticket.type_issue">Masalah</option>
                                <option value="request" data-i18n="ticket.type_request">Permintaan</option>
                            </select>
                            <div class="invalid-feedback" data-error-for="type"></div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="ticketPriority" data-i18n="ticket.field_priority">Prioritas</label>
                            <select id="ticketPriority" name="priority" class="form-select form-select-solid" required>
                                <option value="low" data-i18n="ticket.priority_low">Rendah</option>
                                <option value="medium" selected data-i18n="ticket.priority_medium">Sedang</option>
                                <option value="high" data-i18n="ticket.priority_high">Tinggi</option>
                                <option value="urgent" data-i18n="ticket.priority_urgent">Mendesak</option>
                            </select>
                            <div class="invalid-feedback" data-error-for="priority"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold" for="ticketProject" data-i18n="ticket.field_project">Project Terkait (opsional)</label>
                            <select id="ticketProject" name="project_id" class="form-select form-select-solid">
                                <option value="" data-i18n="ticket.no_project">Tidak terkait project</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error-for="project_id"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold" for="ticketDescription" data-i18n="ticket.field_description">Deskripsi</label>
                            <textarea id="ticketDescription" name="description" rows="4" class="form-control form-control-solid" maxlength="4000" required placeholder="Jelaskan masalah atau permintaan Anda secara rinci..."></textarea>
                            <div class="invalid-feedback" data-error-for="description"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold" id="btnSubmitTicket" data-i18n="ticket.submit">Kirim Tiket</button>
                </div>
            </form>
        </div>
    </div>
</div>
