<div class="modal fade" id="modalAddSetting" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form id="formAddSetting" method="POST" action="{{ route('settings.app.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" data-i18n="settings.add">Tambah Pengaturan</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup">✕</button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="required fw-semibold" for="add_setting_key" data-i18n="settings.col_key">Key</label>
                        <input id="add_setting_key" name="setting_key" class="form-control form-control-solid" placeholder="contoh: max_upload_mb" required>
                    </div>
                    <div class="col-md-6">
                        <label class="required fw-semibold" for="add_setting_group" data-i18n="settings.col_group">Grup</label>
                        <select id="add_setting_group" name="setting_group" data-nova-select data-allow-clear="false" class="form-select form-select-solid" required>
                            <option value="general">General</option>
                            <option value="project">Project</option>
                            <option value="notification">Notification</option>
                            <option value="supabase">Supabase</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="required fw-semibold" for="add_setting_label" data-i18n="settings.col_label">Label</label>
                        <input id="add_setting_label" name="setting_label" class="form-control form-control-solid" required>
                    </div>
                    <div class="col-md-6">
                        <label class="fw-semibold" for="add_setting_value" data-i18n="settings.col_value">Nilai</label>
                        <input id="add_setting_value" name="setting_value" class="form-control form-control-solid">
                    </div>
                    <div class="col-12">
                        <label class="fw-semibold" for="add_setting_desc" data-i18n="project.field_description">Deskripsi</label>
                        <textarea id="add_setting_desc" name="description" rows="3" class="form-control form-control-solid"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                <button type="submit" class="btn btn-primary" data-i18n="common.save">Simpan</button>
            </div>
        </form>
    </div>
</div>
