<div class="modal fade" id="modalEditClient" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form id="formEditClient" class="modal-content">
            @csrf
            @method('PUT')

            <div class="modal-header">
                <h5 class="modal-title" data-i18n="client.edit">Edit Client</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <div class="modal-body">
                <input type="hidden" id="edit_id" name="id">

                <div class="row g-5">
                    <div class="col-md-6">
                        <label class="required fw-semibold" for="edit_client_name" data-i18n="client.field_name">Nama Client</label>
                        <input id="edit_client_name" name="client_name" class="form-control form-control-solid" required>
                    </div>

                    <div class="col-md-6">
                        <label class="fw-semibold" for="edit_client_type" data-i18n="client.field_type">Tipe Client</label>
                        <select id="edit_client_type" name="client_type" data-nova-select data-placeholder="-- Pilih --" data-search-placeholder="Cari tipe..." class="form-select form-select-solid">
                            <option value="" data-i18n="common.select_placeholder">-- Pilih --</option>
                            <option value="Pemerintah" data-i18n="client.type_gov">Pemerintah</option>
                            <option value="Swasta" data-i18n="client.type_private">Swasta</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="fw-semibold" for="edit_pic_name" data-i18n="client.field_pic">Nama PIC</label>
                        <input id="edit_pic_name" name="pic_name" class="form-control form-control-solid">
                    </div>

                    <div class="col-md-6">
                        <label class="fw-semibold" for="edit_phone" data-i18n="client.field_phone">Telepon</label>
                        <input id="edit_phone" name="phone" class="form-control form-control-solid">
                    </div>

                    <div class="col-md-6">
                        <label class="fw-semibold" for="edit_address" data-i18n="client.field_address">Alamat</label>
                        <input id="edit_address" name="address" class="form-control form-control-solid">
                    </div>

                    <div class="col-md-6">
                        <label class="fw-semibold" for="edit_email" data-i18n="client.field_email">Email</label>
                        <input id="edit_email" name="email" class="form-control form-control-solid">
                    </div>

                    <div class="col-md-6">
                        <label class="fw-semibold" for="edit_status" data-i18n="client.col_status">Status</label>
                        <select id="edit_status" name="status" data-nova-select data-allow-clear="false" class="form-select form-select-solid">
                            <option value="active" data-i18n="common.active">Aktif</option>
                            <option value="inactive" data-i18n="common.inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <span class="indicator-label" data-i18n="common.update">Perbarui</span>
                    <span class="indicator-progress d-none">
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        <span data-i18n="common.processing">Memproses...</span>
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>