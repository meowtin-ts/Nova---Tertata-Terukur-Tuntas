@if ($canManageMembers)
<div class="modal fade" id="modalEditMember" tabindex="-1" aria-labelledby="modalEditMemberTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalEditMemberTitle" data-i18n="project.member_edit_title">Edit Role Anggota</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light ms-2" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <form id="formEditMember" action="#" method="POST" novalidate>
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-12">
                            <div class="nova-detail-field">
                                <span class="nova-detail-field__label" data-i18n="project.member_name">Nama Anggota</span>
                                <span class="nova-detail-field__value" id="editMemberName">-</span>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="editMemberRole" data-i18n="project.member_role">Role di Project</label>
                            <select id="editMemberRole" name="role" class="form-select form-select-solid" required>
                                @foreach ($memberRoleOptions as $roleKey => $roleLabel)
                                    <option value="{{ $roleKey }}">{{ $roleLabel }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error-for="role"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold" id="btnSubmitEditMember" data-i18n="common.save">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
