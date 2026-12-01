@extends('base')

@section('action')
    <a href="{{ route('project.index') }}" class="btn btn-light-primary h-40px fs-7 fw-bold">
        <i class="ki-duotone ki-arrow-left fs-4 me-1"></i>
        Back
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title fw-bold">Edit Project</h3>
            <div class="text-muted fs-7">
                {{ $project->project_code }}
            </div>
        </div>

        <form method="POST" action="{{ route('project.update', $project->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="card-body">
                <div class="row g-5">

                    <!-- Project Name -->
                    <div class="col-md-6">
                        <label class="required form-label">Project Name</label>
                        <input type="text" name="project_name"
                            class="form-control form-control-solid @error('project_name') is-invalid @enderror"
                            value="{{ old('project_name', $project->project_name) }}" required>
                        @error('project_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Client -->
                    <div class="col-md-6">
                        <label class="required form-label">Client</label>
                        <select name="client_id"
                            class="form-select form-select-solid @error('client_id') is-invalid @enderror" required>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}"
                                    {{ old('client_id', $project->client_id) == $client->id ? 'selected' : '' }}>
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
                            value="{{ old('project_type', $project->project_type) }}">
                    </div>

                    <!-- Priority -->
                    <div class="col-md-4">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select form-select-solid">
                            <option value="low" {{ old('priority', $project->priority) == 'low' ? 'selected' : '' }}>Low
                            </option>
                            <option value="medium" {{ old('priority', $project->priority) == 'medium' ? 'selected' : '' }}>
                                Medium
                            </option>
                            <option value="high" {{ old('priority', $project->priority) == 'high' ? 'selected' : '' }}>
                                High
                            </option>
                        </select>
                    </div>

                    <!-- Status -->
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select form-select-solid">
                            <option value="planning" {{ $project->status == 'planning' ? 'selected' : '' }}>Planning
                            </option>
                            <option value="running" {{ $project->status == 'running' ? 'selected' : '' }}>Running</option>
                            <option value="completed" {{ $project->status == 'completed' ? 'selected' : '' }}>Completed
                            </option>
                            <option value="cancelled" {{ $project->status == 'cancelled' ? 'selected' : '' }}>Cancelled
                            </option>
                        </select>
                    </div>

                    <!-- Phase -->
                    <div class="col-md-4">
                        <label class="form-label">Phase</label>
                        <select name="phase" class="form-select form-select-solid">
                            <option value="pra" {{ $project->phase == 'pra' ? 'selected' : '' }}>Pra Project</option>
                            <option value="pelaksanaan" {{ $project->phase == 'pelaksanaan' ? 'selected' : '' }}>
                                Pelaksanaan
                            </option>
                            <option value="pasca" {{ $project->phase == 'pasca' ? 'selected' : '' }}>Pasca Project
                            </option>
                        </select>
                    </div>

                    <!-- Start Date -->
                    <div class="col-md-4">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control form-control-solid"
                            value="{{ old('start_date', optional($project->start_date)->format('Y-m-d')) }}">
                    </div>

                    <!-- End Date -->
                    <div class="col-md-4">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control form-control-solid"
                            value="{{ old('end_date', optional($project->end_date)->format('Y-m-d')) }}">
                    </div>

                    <!-- Description -->
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" rows="4" class="form-control form-control-solid">{{ old('description', $project->description) }}</textarea>
                    </div>

                    <div id="repeater_document">
                        <div data-repeater-list="client_document">

                            @foreach ($documents as $doc)
                                <div data-repeater-item class="card border border-secondary shadow-sm mb-5">
                                    <input type="hidden" name="id" value="{{ $doc->id }}">
                                    <div class="card-header min-h-50px">
                                        <div class="card-title"><span class="badge badge-light-primary">Document Sedia
                                                Ada</span></div>
                                        <div class="card-toolbar">
                                            <button data-repeater-delete type="button"
                                                class="btn btn-sm btn-icon btn-light-danger">
                                                <i class="ki-solid ki-trash fs-3"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body py-4">
                                        <div class="row g-5">
                                            <div class="col-md-5">
                                                <label class="form-label fw-bold">Document Name</label>
                                                <div class="position-relative">
                                                    <div class="position-absolute top-50 translate-middle-y ms-4">
                                                        <i class="ki-solid ki-file fs-4 text-primary"></i>
                                                    </div>

                                                    <input type="text" name="document_name"
                                                        class="form-control form-control-solid bg-light ps-12 text-truncate"
                                                        value="{{ $doc->name }}" placeholder="Nama dokumen..." />
                                                </div>
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label fw-bold">Ganti File (Opsional)</label>
                                                <input type="file" name="project_file"
                                                    class="form-control form-control-solid">
                                            </div>
                                        </div>
                                        <label class="form-label fw-bold mt-3">Deskripsi</label>
                                        <textarea name="description_document" rows="2" class="form-control form-control-solid">{{ $doc->description }}</textarea>
                                    </div>
                                </div>
                            @endforeach

                            <div data-repeater-item class="card border border-secondary shadow-sm mb-5">
                                <input type="hidden" name="id" value="">
                                <div class="card-header min-h-50px">
                                    <div class="card-title"><span class="badge badge-light-primary">Document Baru</span>
                                    </div>
                                    <div class="card-toolbar">
                                        <button data-repeater-delete type="button"
                                            class="btn btn-sm btn-icon btn-light-danger">
                                            <i class="ki-solid ki-trash fs-3"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="card-body py-4">
                                    <div class="row g-5">
                                        <div class="col-md-5">
                                            <label class="form-label fw-bold">Document Name</label>
                                            <div class="position-relative">
                                                <div class="position-absolute top-50 translate-middle-y ms-4">
                                                    <i class="ki-solid ki-file fs-4 text-primary"></i>
                                                </div>

                                                <input type="text" name="document_name"
                                                    class="form-control form-control-solid bg-light ps-12 text-truncate"
                                                    placeholder="Nama dokumen..." />
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label fw-bold">Pilih File</label>
                                            <input type="file" name="project_file"
                                                class="form-control form-control-solid">
                                        </div>

                                        <div class="col-md-7">
                                            <label class="form-label fw-bold">Deskripsi</label>
                                            <textarea name="description_document" rows="2" class="form-control form-control-solid"
                                                placeholder="Keterangan dokumen..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mt-3 mb-5">
                            <button data-repeater-create type="button" class="btn btn-light-primary">
                                <i class="ki-solid ki-plus fs-3"></i> Tambah Document
                            </button>
                        </div>
                    </div>

                </div>

                <div id="repeater_task">
                    <div data-repeater-list="client_tasks">
                        @foreach ($tasks as $task)
                            <div data-repeater-item class="card border border-secondary shadow-sm mb-5">
                                <input type="hidden" name="id" value="{{ $task->id }}">
                                <div class="card-header min-h-50px">
                                    <div class="card-title"><span class="badge badge-light-primary">Tugas Sedia
                                            Ada</span></div>
                                    <div class="card-toolbar">
                                        <button data-repeater-delete type="button"
                                            class="btn btn-sm btn-icon btn-light-danger">
                                            <i class="ki-solid ki-trash fs-3"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body py-4">
                                    <div class="row g-5">
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Nama Tugas</label>
                                            <input type="text" name="nama" class="form-control form-control-solid"
                                                value="{{ $task->nama }}">
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label fw-bold">Rincian Pekerjaan</label>
                                            <input type="text" name="note" class="form-control form-control-solid"
                                                value="{{ $task->note }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Deadline</label>
                                            <input type="date" name="deadline" class="form-control form-control-solid"
                                                value="{{ $task->deadline }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Status (tidak bisa diedit)</label>
                                            <input type="text" disabled name="status" class="form-control form-control-solid"
                                                value="{{ $task->status }}" >
                                                
                                        </div>
                                        <div class="col-md-6">
                                            <label class="required form-label">Assign Staff</label>
                                            <select name="user_id" class="form-select form-select-solid" required>
                                                <option value="">-- Pilih staff --</option>
                                                @foreach ($staffs as $staff)
                                                    <option value="{{ $staff->id }}"
                                                        {{ old('user_id', $task->user_id) == $staff->id ? 'selected' : '' }}>
                                                        {{ $staff->name }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            @error('user_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        @if ($tasks->isEmpty())
                            <div data-repeater-item class="card border border-secondary shadow-sm mb-5">
                                <div class="card-header min-h-50px">
                                    <div class="card-title"><span class="badge badge-light-primary">Tugas Baru</span>
                                    </div>
                                    <div class="card-toolbar">
                                        <button data-repeater-delete type="button"
                                            class="btn btn-sm btn-icon btn-light-danger">
                                            <i class="ki-solid ki-trash fs-3"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body py-4">
                                    <div class="row g-5">
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Nama Tugas</label>
                                            <input type="text" name="nama" class="form-control form-control-solid">
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label fw-bold">Rincian Pekerjaan</label>
                                            <input type="text" name="note" class="form-control form-control-solid"
                                                placeholder="Apa yang harus dikerjakan?">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Deadline</label>
                                            <input type="date" name="deadline"
                                                class="form-control form-control-solid">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="required form-label">Assign Staff</label>
                                            <select name="user_id" class="form-select form-select-solid" required>
                                                <option value="">-- Pilih staff --</option>
                                                @foreach ($staffs as $staff)
                                                    <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="form-group mt-3">
                        <button data-repeater-create type="button" class="btn btn-light-primary">
                            <i class="ki-solid ki-plus fs-3"></i> Tambah Tugas
                        </button>
                    </div>
                </div>

            </div>

    </div>
    <div class="card-footer d-flex justify-content-end gap-2">
        <a href="{{ route('project.index') }}" class="btn btn-light">Cancel</a>
        <button type="submit" class="btn btn-primary">
            <i class="ki-duotone ki-save fs-4 me-1"></i>
            Update Project
        </button>
    </div>
    </div>

    </form>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('plugins/custom/formrepeater/formrepeater.bundle.js') }}"></script>
    <script>
        window.mandalaToast = function(message, type = 'success') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type,
                title: message,
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                customClass: {
                    popup: 'swal2-toast'
                }
            });
        };

        @if (session('success'))
            mandalaToast("{{ session('success') }}", 'success');
        @endif

        @if (session('error'))
            mandalaToast("{{ session('error') }}", 'error');
        @endif

        $(document).ready(function() {
            $('#repeater_task').repeater({
                initEmpty: false,
                show: function() {
                    $(this).slideDown();
                    // Pastikan ID dikosongkan untuk item baru agar tidak menimpa data lama
                    $(this).find('input[name*="[id]"]').val('');
                    // Kosongkan input lainnya
                    $(this).find('input[type="text"], input[type="date"]').val('');
                    // Set default staff ke kosong
                    $(this).find('select').val('');

                },
                hide: function(deleteElement) {
                    const row = $(this);
                    const id = row.find('input[name*="[id]"]').val();

                    if (id) {
                        Swal.fire({
                            title: 'Hapus Tugas?',
                            text: 'Tugas ini akan langsung dihapus dari database.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, hapus',
                            cancelButtonText: 'Batal',
                            confirmButtonColor: '#f1416c'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $.ajax({
                                    url: "{{ url('/project/task/delete/') }}/" + id,
                                    type: 'DELETE',
                                    data: {
                                        _token: '{{ csrf_token() }}'
                                    },
                                    success: function(res) {
                                        row.slideUp(deleteElement);
                                        mandalaToast(res.message ??
                                            'Tugas berhasil dihapus');
                                    },
                                    error: function() {
                                        mandalaToast('Gagal menghapus tugas',
                                            'error');
                                    }
                                });
                            }
                        });
                    } else {
                        row.slideUp(deleteElement);
                    }
                },
                isFirstItemUndeletable: false
            });

            $('#repeater_document').repeater({
                initEmpty: false,
                show: function() {
                    $(this).slideDown();
                    $(this).find('input[type="text"], input[type="file"], textarea').val('');
                    $(this).find('input[type="hidden"]').val('');
                    $(this).find('.form-control-solid.bg-light').remove();
                    $(this).find('input[type="file"]').show();
                },
                hide: function(deleteElement) {
                    const row = $(this);
                    const id = row.find('input[name*="[id]"]').val();

                    if (id) {
                        Swal.fire({
                            title: 'Hapus Document?',
                            text: 'Document ini akan langsung dihapus dari database.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, hapus',
                            cancelButtonText: 'Batal',
                            confirmButtonColor: '#f1416c'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $.ajax({
                                    url: "{{ url('project/file/') }}/" + id,
                                    type: 'DELETE',
                                    data: {
                                        _token: '{{ csrf_token() }}'
                                    },
                                    success: function(res) {
                                        row.slideUp(deleteElement);
                                        mandalaToast(res.message ??
                                            'Document berhasil dihapus');
                                    },
                                    error: function() {
                                        mandalaToast('Gagal menghapus document',
                                            'error');
                                    }
                                });
                            }
                        });
                    } else {
                        row.slideUp(deleteElement);
                    }
                },
                isFirstItemUndeletable: false
            });

        });
    </script>
@endpush
