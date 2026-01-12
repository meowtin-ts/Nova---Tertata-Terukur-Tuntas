@extends('base')

@section('action')
    <a href="{{ route('project.index') }}" class="btn btn-light-primary h-40px fs-7 fw-bold">
        <i class="ki-solid ki-arrow-left fs-4 me-1"></i>
        Back
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title fw-bold">Create Project</h3>
        </div>

        <form id="projectForm" method="POST" action="{{ route('project.store') }}">

            @csrf

            <div class="card-body">
                <div class="row g-5">

                    <!-- Project Name -->
                    <div class="col-md-6">
                        <label class="required form-label">Project Name</label>
                        <input type="text" name="project_name"
                            class="form-control form-control-solid @error('project_name') is-invalid @enderror"
                            value="{{ old('project_name') }}" required>

                        @error('project_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Client -->
                    <div class="col-md-6">
                        <label class="required form-label">Client</label>
                        <select name="client_id"
                            class="form-select form-select-solid @error('client_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Client --</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" {{ old('client_id') == $client->id ? 'selected' : '' }}>
                                    {{ $client->client_name }}
                                </option>
                            @endforeach
                        </select>

                        @error('client_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Project Type -->
                    <div class="col-md-4">
                        <label class="form-label">Project Type</label>
                        <input type="text" name="project_type" class="form-control form-control-solid"
                            value="{{ old('project_type') }}">
                    </div>

                    <!-- Priority -->
                    <div class="col-md-4">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select form-select-solid">
                            <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>Low</option>
                            <option value="medium" {{ old('priority', 'medium') == 'medium' ? 'selected' : '' }}>Medium</option>
                            <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>High</option>
                        </select>
                    </div>

                    <!-- Status -->
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <input type="text" class="form-control form-control-solid" value="Planning" readonly>
                    </div>

                    <!-- Start Date -->
                    <div class="col-md-6">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control form-control-solid"
                            value="{{ old('start_date') }}">
                    </div>

                    <!-- End Date -->
                    <div class="col-md-6">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control form-control-solid"
                            value="{{ old('end_date') }}">
                    </div>

                    <!-- Description -->
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" rows="4" class="form-control form-control-solid">{{ old('description') }}</textarea>
                    </div>

                </div>
            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('project.index') }}" class="btn btn-light">Cancel</a>
                <button type="submit" id="btnSubmit" class="btn btn-primary">
                    <span class="indicator-label">
                        <i class="ki-solid ki-check fs-4 me-1"></i>
                        Save Project
                    </span>
                    <span class="indicator-progress d-none">
                        Saving...
                        <span class="spinner-border spinner-border-sm ms-2"></span>
                    </span>
                </button>


            </div>
        </form>
    </div>
@endsection


@section('script')
<script>
$('#projectForm').on('submit', function () {
    const btn = $('#btnSubmit');

    // disable tombol
    btn.prop('disabled', true);

    // tampilkan loading
    btn.find('.indicator-label').addClass('d-none');
    btn.find('.indicator-progress').removeClass('d-none');
});
</script>
@endsection