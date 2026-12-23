@if ($canManageMembers)
<div class="modal fade" id="modalAddMember" tabindex="-1" aria-labelledby="modalAddMemberTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalAddMemberTitle" data-i18n="project.members_add_title">Tambah Anggota Project</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light ms-2" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <form id="formAddMember" action="{{ route('project.members.store', $project->id) }}" method="POST" novalidate>
                @csrf
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="memberUserId" data-i18n="project.member_user">Pilih User</label>
                            <select id="memberUserId" name="user_id" class="form-select form-select-solid" required>
                                <option value="" data-i18n="project.member_select_user">— Pilih User —</option>
                                @foreach ($memberUserOptions as $userOption)
                                    <option value="{{ $userOption->id }}">
                                        {{ $userOption->name }} ({{ ucfirst((string) $userOption->role) }}{{ $userOption->category ? ' · ' . $userOption->category_label : '' }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error-for="user_id"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="memberRole" data-i18n="project.member_role">Role di Project</label>
                            <select id="memberRole" name="role" class="form-select form-select-solid" required>
                                @foreach ($memberRoleOptions as $roleKey => $roleLabel)
                                    <option value="{{ $roleKey }}" {{ $roleKey === 'developer' ? 'selected' : '' }}>{{ $roleLabel }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error-for="role"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold" id="btnSubmitAddMember" data-i18n="common.save">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
