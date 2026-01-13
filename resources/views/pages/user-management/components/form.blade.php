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
                        <label class="required form-label">Password</label>
                        <input type="password" name="password"
                            class="form-control form-control-solid @error('password') is-invalid @enderror" required>

                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div class="col-md-6">
                        <label class="required form-label"> Email</label>
                        <input type="email" name="email"
                            class="form-control form-control-solid @error('email') is-invalid @enderror"
                            value="{{ old('email') }}" required>

                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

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
        </script>
    @endpush
