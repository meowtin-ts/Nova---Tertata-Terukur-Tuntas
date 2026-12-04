<form id="editUserForm" action="{{ url('user-management/' . $user->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="row g-5">
        <div class="col-md-6 mb-3">
            <label class="required form-label">Name</label>
            <input type="text" name="name" value="{{ $user->name }}" class="form-control form-control-solid" required>
        </div>

        <div class="col-md-6 mb-3">
            <label class="required form-label">Email</label>
            <input type="email" name="email" value="{{ $user->email }}" class="form-control form-control-solid" required>
        </div>

        <div class="col-md-6 mb-3">
            <label class="required form-label">Pic User</label>
            <input type="text" name="pic_user" value="{{ $user->pic_user }}" class="form-control form-control-solid" required>
        </div>

        {{-- BAGIAN DINAMIS: MANAGER HANYA BISA UBAH MANAGER JIKA ROLENYA STAFF --}}
        @if (auth()->user()->role === 'manager' && $user->role === 'staff')
            <div class="col-md-6 mb-3" id="managerWrapperEdit">
                <label class="form-label">Manager</label>
                <select name="manager_id" class="form-select form-select-solid" data-nova-select data-placeholder="-- Tanpa Manager --" data-search-placeholder="Cari manager...">
                    <option value="">-- Tanpa Manager --</option>
                    @foreach ($managers as $m)
                        <option value="{{ $m->id }}" {{ $user->manager_id == $m->id ? 'selected' : '' }}>
                            {{ $m->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        {{-- BAGIAN DINAMIS: HANYA ADMIN YANG BOLEH UBAH ROLE & MANAGER --}}
        @if (auth()->user()->role === 'admin')
            <div class="col-md-6 mb-3">
                <label class="required form-label">Role</label>
                <select name="role" id="roleSelectEdit" class="form-select form-select-solid"
                    data-nova-select data-placeholder="Pilih role..." data-search-placeholder="Cari role..." data-allow-clear="false" required>
                    <option value="staff" {{ $user->role == 'staff' ? 'selected' : '' }}>Staff</option>
                    <option value="manager" {{ $user->role == 'manager' ? 'selected' : '' }}>Manager</option>
                    <option value="admin" {{ $user->role == 'admin' ? 'selected' : '' }}>Admin</option>
                </select>
            </div>

            <div class="col-md-6 mb-3" id="managerWrapperEdit">
                <label class="form-label">Manager</label>
                <select name="manager_id" class="form-select form-select-solid" data-nova-select data-placeholder="-- Tanpa Manager --" data-search-placeholder="Cari manager...">
                    <option value="">-- Tanpa Manager --</option>
                    @foreach ($managers as $m)
                        <option value="{{ $m->id }}" {{ $user->manager_id == $m->id ? 'selected' : '' }}>
                            {{ $m->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @else
            {{-- Jika Manager yang login, role dikunci (tetap staff) --}}
            <input type="hidden" name="role" value="staff">
            <input type="hidden" name="manager_id" value="{{ auth()->id() }}">
        @endif

        <div class="col-md-6 mb-3">
            <label class="form-label">Password Baru (Opsional)</label>
            <input type="password" name="password" class="form-control form-control-solid" placeholder="Kosongkan jika tidak diubah">
        </div>

        <div class="col-md-6 mb-3">
            <label class="form-label">Photo (Biarkan kosong jika tidak diganti)</label>
            <input type="file" name="photo" class="form-control form-control-solid">
        </div>
    </div>

    <div class="text-end mt-5">
        <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" id="btnUpdateUser">
            <span class="indicator-label">Update User</span>
            <span class="indicator-progress d-none">Updating... <span class="spinner-border spinner-border-sm ms-2"></span></span>
        </button>
    </div>
</form>
