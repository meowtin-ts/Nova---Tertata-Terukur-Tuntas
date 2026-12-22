<div class="card border-0 shadow-none">
    <form id="userForm" method="POST" action="{{ route('user-management.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="card-body px-0">
            <div class="row g-5">
                <div class="col-md-6">
                    <label class="required form-label">User Name</label>
                    <input type="text" name="name"
                        class="form-control form-control-solid @error('name') is-invalid @enderror"
                        value="{{ old('name') }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="required form-label">Pic User</label>
                    <input type="text" name="pic_user"
                        class="form-control form-control-solid @error('pic_user') is-invalid @enderror"
                        value="{{ old('pic_user') }}" required>
                    @error('pic_user')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="required form-label">Password</label>
                    <input type="password" name="password"
                        class="form-control form-control-solid @error('password') is-invalid @enderror" required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="required form-label">Email</label>
                    <input type="email" name="email"
                        class="form-control form-control-solid @error('email') is-invalid @enderror"
                        value="{{ old('email') }}" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                @can('manage-users')
                    <div class="col-md-6">
                        <label class="required form-label">Role</label>
                        <select name="role" id="roleSelect" class="form-select form-select-solid"
                            data-nova-select data-placeholder="Pilih role..." data-search-placeholder="Cari role..." data-allow-clear="false" required>
                            <option value="staff" {{ old('role', 'staff') == 'staff' ? 'selected' : '' }}>Staff</option>
                            <option value="manager" {{ old('role') == 'manager' ? 'selected' : '' }}>Manager</option>
                        </select>
                    </div>

                    <div class="col-md-6" id="managerWrapper">
                        <label class="form-label">Assign to Manager</label>
                        <select name="manager_id" id="managerSelectCreate" class="form-select form-select-solid"
                            data-nova-select data-placeholder="-- Tanpa Manager (Top Level) --" data-search-placeholder="Cari manager...">
                            <option value="">-- Tanpa Manager (Top Level) --</option>
                            @foreach ($managers as $m)
                                <option value="{{ $m->id }}" {{ old('manager_id') == $m->id ? 'selected' : '' }}>
                                    {{ $m->name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="text-muted fs-7 mt-2">Pilih manager jika role yang dibuat adalah Staff.</div>
                    </div>

                    <div class="col-md-6" id="categoryWrapper">
                        <label class="form-label">Kategori Staff</label>
                        <select name="category" id="categorySelectCreate" class="form-select form-select-solid"
                            data-nova-select data-placeholder="-- Pilih Kategori --" data-search-placeholder="Cari kategori..." data-allow-clear="true">
                            <option value="">-- Pilih Kategori --</option>
                            <option value="frontend" {{ old('category') == 'frontend' ? 'selected' : '' }}>Frontend</option>
                            <option value="backend" {{ old('category') == 'backend' ? 'selected' : '' }}>Backend</option>
                            <option value="fullstack" {{ old('category') == 'fullstack' ? 'selected' : '' }}>Fullstack</option>
                        </select>
                        <div class="text-muted fs-7 mt-2">Kategori pekerjaan untuk role Staff.</div>
                    </div>
                @endcan

                <div class="col-md-6">
                    <label class="form-label">Photo</label>
                    <input type="file" name="photo" class="form-control form-control-solid">
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2 px-0 pb-0">
            @if (!empty($cancelUrl))
                <a href="{{ $cancelUrl }}" class="btn btn-light" data-nova-cancel data-i18n="common.cancel">Batal</a>
            @else
                <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
            @endif
            <button type="submit" id="btnSubmit" class="btn btn-primary">
                <span class="indicator-label">
                    <i class="ki-solid ki-check fs-4 me-1"></i>
                    Save User
                </span>
                <span class="indicator-progress d-none">
                    Saving...
                    <span class="spinner-border spinner-border-sm ms-2"></span>
                </span>
            </button>
        </div>
    </form>
</div>
