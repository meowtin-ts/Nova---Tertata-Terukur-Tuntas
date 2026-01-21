    <div class="card">
        <form id="userForm" method="POST" action="{{ route('user-management.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                <div class="row g-5">

                    <!-- Project Name -->
                    <div class="col-md-6">
                        <label class="required form-label"> User Name</label>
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
                        <label class="required form-label"> Email</label>
                        <input type="email" name="email"
                            class="form-control form-control-solid @error('email') is-invalid @enderror"
                            value="{{ old('email') }}" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @if (Auth::user()->role === 'admin')
                        <div class="col-md-6">
                            <label class="required form-label">Role</label>
                            <select name="role" id="roleSelect" class="form-select form-select-solid"
                                data-control="select2" required>
                                <option value="staff" {{ old('role') == 'staff' ? 'selected' : '' }}>Staff</option>
                                <option value="manager" {{ old('role') == 'manager' ? 'selected' : '' }}>Manager
                                </option>
                                <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                            </select>
                        </div>

                        <div class="col-md-6" id="managerWrapper">
                            <label class="form-label">Assign to Manager</label>
                            <select name="manager_id" class="form-select form-select-solid" data-control="select2">
                                <option value="">-- Tanpa Manager (Top Level) --</option>
                                @foreach ($managers as $m)
                                    <option value="{{ $m->id }}"
                                        {{ old('manager_id') == $m->id ? 'selected' : '' }}>{{ $m->name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="text-muted fs-7 mt-2">Pilih manager jika role yang dibuat adalah Staff.</div>
                        </div>
                    @endif

                    <div class="col-md-6">
                        <label class="form-label">Photo</label>
                        <input type="file" name="photo" class="form-control form-control-solid">
                    </div>


                </div>
            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('user-management') }}" class="btn btn-light">Cancel</a>
                <button type="submit" id="btnSubmit" class="btn btn-primary">
                    <span class="indicator-label">
                        <i class="ki-solid ki-check fs-4 me-1"></i>
                        Save User
                    </span>
                    <span class="indicator-progress">
                        Saving...
                        <span class="spinner-border spinner-border-sm ms-2"></span>
                    </span>
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            $(document).ready(function() {
                $('#btnSubmit').prop('disabled', false);
                $('#btnSubmit .indicator-label').removeClass('d-none');
                $('#btnSubmit .indicator-progress').addClass('d-none');
            });

            $(document).on('submit', '#userForm', function() {
                const btn = $('#btnSubmit');
                btn.prop('disabled', true);
                btn.find('.indicator-label').addClass('d-none');
                btn.find('.indicator-progress').removeClass('d-none');
            });
            
            $(document).ready(function() {
                // Fungsi untuk toggle manager_id berdasarkan role yang dipilih
                function toggleManagerInput() {
                    const selectedRole = $('#roleSelect').val();
                    if (selectedRole === 'staff') {
                        $('#managerWrapper').slideDown();
                    } else {
                        $('#managerWrapper').slideUp();
                        // Reset nilai manager_id jika bukan staff
                        $('[name="manager_id"]').val('').trigger('change');
                    }
                }

                // Jalankan saat role diubah
                $('#roleSelect').on('change', function() {
                    toggleManagerInput();
                });

                // Jalankan saat halaman pertama kali dimuat (untuk old input)
                toggleManagerInput();
            });
        </script>
    @endpush
