{{-- MODAL ADD CLIENT --}}
<div class="modal fade" id="modalAddClient" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form id="formAddClient" method="POST" action="{{ route('client.store') }}" class="modal-content">
            @csrf

            <div class="modal-header">
                <h5 class="modal-title" data-i18n="client.add">Tambah Client</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light ms-2" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">
                    ✕
                </button>
            </div>

            <div class="modal-body">
                <div class="row g-5">
                    <div class="col-md-6">
                        <label class="required fw-semibold" for="add_client_name" data-i18n="client.field_name">Nama Client</label>
                        <input id="add_client_name" name="client_name" class="form-control form-control-solid" required>
                    </div>

                    <div class="col-md-6">
                        <label class="fw-semibold" for="add_client_type" data-i18n="client.field_type">Tipe Client</label>
                        <select id="add_client_type" name="client_type" data-nova-select data-placeholder="-- Pilih --" data-search-placeholder="Cari tipe..." class="form-select form-select-solid">
                            <option value="" data-i18n="common.select_placeholder">-- Pilih --</option>
                            <option value="Pemerintah" data-i18n="client.type_gov">Pemerintah</option>
                            <option value="Swasta" data-i18n="client.type_private">Swasta</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="fw-semibold" for="add_pic_name" data-i18n="client.field_pic">Nama PIC</label>
                        <input id="add_pic_name" name="pic_name" class="form-control form-control-solid">
                    </div>

                    <div class="col-md-6">
                        <label class="fw-semibold" for="add_email" data-i18n="client.field_email">Email</label>
                        <input id="add_email" type="email" name="email" class="form-control form-control-solid">
                    </div>

                    <div class="col-md-6">
                        <label class="fw-semibold" for="add_address" data-i18n="client.field_address">Alamat</label>
                        <input id="add_address" type="text" name="address" class="form-control form-control-solid">
                    </div>

                    <div class="col-md-6">
                        <label class="fw-semibold" for="add_phone" data-i18n="client.field_phone">Telepon</label>
                        <input id="add_phone" name="phone" class="form-control form-control-solid">
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.cancel">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary">
                    <span class="indicator-label" data-i18n="common.save">Simpan</span>
                    <span class="indicator-progress d-none">
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        <span data-i18n="common.saving">Menyimpan...</span>
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>