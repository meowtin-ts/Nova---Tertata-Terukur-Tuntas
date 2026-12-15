@can('manage-users')
<div class="modal fade" id="kt_modal_create_user" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold mb-0" data-i18n="users.create">Buat User</h2>
                <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <div class="modal-body">
                @include('pages.user-management.components.form')
            </div>
        </div>
    </div>
</div>
@endcan
