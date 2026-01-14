@extends('layouts.app')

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
                            <option value="medium" {{ old('priority', 'medium') == 'medium' ? 'selected' : '' }}>Medium
                            </option>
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


                    <div class="card mb-5">
                        <div class="card-body">
                            <h3 class="mb-5">Tugas dalam Project</h3>
                            <div id="repeater_task">
                                <div data-repeater-list="client_tasks">
                                    <div data-repeater-item class="row mb-3">
                                        <div class="col-md-8">
                                            <label for="form-task-project">Rincian Pekerjaan</label>
                                            <input type="text" name="task" class="form-control form-control-solid"
                                                placeholder="Tugas">
                                        </div>
                                        <div class="col-md-3">
                                            <label for="form-deadline-task-project">Deadline</label>
                                            <input type="date" name="deadline" class="form-control form-control-solid">
                                        </div>
                                        <div class="col-md-1">
                                            <button data-repeater-delete type="button"
                                                class="btn btn-light-danger btn-icon mt-5">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                                    fill="currentColor" class="bi bi-trash" viewBox="0 0 16 16">
                                                    <path
                                                        d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z" />
                                                    <path
                                                        d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <button data-repeater-create type="button" class="btn btn-light-primary mt-3">
                                    <i class="ki-duotone ki-plus"></i> Tambah
                                </button>
                            </div>
                        </div>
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
        $('#projectForm').on('submit', function() {
            const btn = $('#btnSubmit');

            // disable tombol
            btn.prop('disabled', true);

            // tampilkan loading
            btn.find('.indicator-label').addClass('d-none');
            btn.find('.indicator-progress').removeClass('d-none');
        });

        // Repeater consultant
        $('#repeater_task').repeater({
            initEmpty: false,
            show: function() {
                $(this).slideDown();
            },
            hide: function(deleteElement) {
                $(this).slideUp(deleteElement);
            }
        });
    </script>
@endsection
