@extends('base')

@section('content')
    <form id="formMoM" method="POST" action="{{ route('minutes-of-meeting.update', $mom->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Informasi Meeting</h3>
                <div class="row g-5">
                    <div class="col-md-4">
                        <label class="required form-label">Hari / Tanggal</label>
                        @php
                            // Menggabungkan date dan time untuk input datetime-local
                            $dt = $mom->meeting_date . ' ' . $mom->meeting_time;
                            $formattedDt = date('Y-m-d\TH:i', strtotime($dt));
                        @endphp
                        <input type="datetime-local" name="meeting_datetime" class="form-control form-control-solid @error('meeting_datetime') is-invalid @enderror" 
                            value="{{ old('meeting_datetime', $formattedDt) }}">
                        @error('meeting_datetime') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="required form-label">Tempat</label>
                        <input type="text" name="location" class="form-control form-control-solid @error('location') is-invalid @enderror"
                            value="{{ old('location', $mom->location) }}">
                        @error('location') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="required form-label">Topik Pembahasan</label>
                        <input type="text" name="topic" class="form-control form-control-solid @error('topic') is-invalid @enderror" 
                            value="{{ old('topic', $mom->topic) }}">
                        @error('topic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="required form-label">Project</label>
                        <select name="project_id" class="form-select form-select-solid @error('project_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Project --</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" {{ old('project_id', $mom->project_id) == $project->id ? 'selected' : '' }}>
                                    {{ $project->project_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('project_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Peserta</h3>
                <textarea name="participants" class="my-editor">{{ old('participants', $mom->participants) }}</textarea>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Hasil Pembahasan dan Kesepakatan</h3>
                <textarea name="discussion_result" class="my-editor">{{ old('discussion_result', $mom->discussion_result) }}</textarea>
            </div>
        </div>

        <div class="card mb-5">
    <div class="card-body">
        <h3 class="mb-5">Lampiran Meeting</h3>
        <label class="form-label">Catatan Lampiran</label>
        <textarea name="attachments_note" class="my-editor">{{ old('attachments_note', $mom->note) }}</textarea>

        <div class="mt-5">
            <label class="form-label">Unggah Lampiran (Hanya 1 File)</label>
            <input type="file" name="attachment" class="form-control form-control-solid @error('attachment') is-invalid @enderror">
            @error('attachment') <div class="invalid-feedback">{{ $message }}</div> @enderror
            
            @if($mom->attachments)
                @php
                    $files = json_decode($mom->attachments);
                    $existingFile = is_array($files) ? ($files[0] ?? null) : $files;
                @endphp
                
                @if($existingFile)
                <div class="mt-3 p-3 border border-dashed rounded">
                    <label class="form-label d-block text-muted">File saat ini:</label>
                    <div class="d-flex align-items-center">
                        <i class="ki-duotone ki-file fs-2x text-primary me-3"><span class="path1"></span><span class="path2"></span></i>
                        <a href="{{ asset('storage/minutes-of-meeting/'.$existingFile) }}" target="_blank" class="text-gray-800 text-hover-primary fw-bold">
                            {{ $existingFile }}
                        </a>
                    </div>
                    <small class="text-danger mt-2 d-block">* Mengunggah file baru akan menggantikan file lama.</small>
                </div>
                @endif
            @endif
        </div>
    </div>
</div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Hal yang Harus Ditindaklanjuti Klien</h3>
                <div id="repeater_client">
                    <div data-repeater-list="client_tasks">
                        @php $cTasks = is_array($mom->client_tasks) ? $mom->client_tasks : json_decode($mom->client_tasks, true) ?? []; @endphp
                        
                        @forelse ($cTasks as $task)
                        <div data-repeater-item class="row mb-3">
                            <div class="col-md-8">
                                <input type="text" name="task" class="form-control form-control-solid" placeholder="Rincian Pekerjaan" value="{{ $task['task'] ?? '' }}">
                            </div>
                            <div class="col-md-3">
                                <input type="date" name="deadline" class="form-control form-control-solid" value="{{ $task['deadline'] ?? '' }}">
                            </div>
                            <div class="col-md-1">
                                <button data-repeater-delete type="button" class="btn btn-light-danger btn-icon ki-solid ki-trash fs-4 me-2"><i class="ki-duotone ki-trash"></i></button>
                            </div>
                        </div>
                        @empty
                        <div data-repeater-item class="row mb-3">
                            <div class="col-md-8"><input type="text" name="task" class="form-control form-control-solid" placeholder="Rincian Pekerjaan"></div>
                            <div class="col-md-3"><input type="date" name="deadline" class="form-control form-control-solid"></div>
                            <div class="col-md-1"><button data-repeater-delete type="button" class="btn btn-light-danger btn-icon ki-solid ki-trash fs-4 me-2"><i class="ki-duotone ki-trash"></i></button></div>
                        </div>
                        @endforelse
                    </div>
                    <button data-repeater-create type="button" class="btn btn-light-primary mt-3"><i class="ki-duotone ki-plus"></i> Tambah</button>
                </div>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Hal yang Harus Ditindaklanjuti Konsultan / Developer</h3>
                <div id="repeater_consultant">
                    <div data-repeater-list="developer_tasks">
                        @php $dTasks = is_array($mom->developer_tasks) ? $mom->developer_tasks : json_decode($mom->developer_tasks, true) ?? []; @endphp
                        
                        @forelse ($dTasks as $item)
                        <div data-repeater-item class="row mb-3">
                            <div class="col-md-6">
                                <input type="text" name="task" class="form-control form-control-solid" placeholder="Rincian Pekerjaan" value="{{ $item['task'] ?? '' }}">
                            </div>
                            <div class="col-md-3">
                                <input type="date" name="deadline" class="form-control form-control-solid" value="{{ $item['deadline'] ?? '' }}">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="case_code" class="form-control form-control-solid" placeholder="Kode" value="{{ $item['case_code'] ?? '' }}">
                            </div>
                            <div class="col-md-1">
                                <button data-repeater-delete type="button" class="btn btn-light-danger btn-icon ki-solid ki-trash fs-4 me-2"><i class="ki-duotone ki-trash"></i></button>
                            </div>
                        </div>
                        @empty
                        <div data-repeater-item class="row mb-3">
                            <div class="col-md-6"><input type="text" name="task" class="form-control form-control-solid" placeholder="Rincian Pekerjaan"></div>
                            <div class="col-md-3"><input type="date" name="deadline" class="form-control form-control-solid"></div>
                            <div class="col-md-2"><input type="text" name="case_code" class="form-control form-control-solid" placeholder="Kode"></div>
                            <div class="col-md-1"><button data-repeater-delete type="button" class="btn btn-light-danger btn-icon ki-solid ki-trash fs-4 me-2"><i class="ki-duotone ki-trash"></i></button></div>
                        </div>
                        @endforelse
                    </div>
                    <button data-repeater-create type="button" class="btn btn-light-primary mt-3"><i class="ki-duotone ki-plus"></i> Tambah</button>
                </div>
            </div>
        </div>

        <div class="text-end mb-10">
            <a href="{{ route('minutes-of-meeting.index') }}" class="btn btn-light me-3">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <i class="ki-duotone ki-save-2 fs-2"></i> Update MoM
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Init CKEditor
        const editors = document.querySelectorAll('.my-editor');
        editors.forEach(el => {
            ClassicEditor.create(el, {
                toolbar: ['heading', '|', 'bold', 'italic', 'bulletedList', 'numberedList', 'undo', 'redo']
            }).then(editor => {
                editor.editing.view.change(writer => {
                    writer.setStyle('min-height', '200px', editor.editing.view.document.getRoot());
                });
            });
        });

        // Init Repeater
        $('#repeater_consultant, #repeater_client').repeater({
            initEmpty: false,
            show: function() {
                $(this).slideDown();
            },
            hide: function(deleteElement) {
                Swal.fire({
                    text: "Apakah Anda yakin ingin menghapus baris ini?",
                    icon: "warning",
                    showCancelButton: true,
                    buttonsStyling: false,
                    confirmButtonText: "Ya, hapus!",
                    cancelButtonText: "Tidak",
                    customClass: {
                        confirmButton: "btn btn-danger",
                        cancelButton: "btn btn-active-light"
                    }
                }).then(function(result) {
                    if (result.value) {
                        $(this).slideUp(deleteElement);
                    }
                }.bind(this));
            }
        });
    });
</script>
@endpush
