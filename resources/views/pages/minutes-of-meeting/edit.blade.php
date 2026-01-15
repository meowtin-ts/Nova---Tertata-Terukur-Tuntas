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
                        <input type="datetime-local" name="meeting_datetime" class="form-control form-control-solid" 
                            value="{{ old('meeting_datetime', $mom->meeting_datetime)}}">
                    </div>

                    <div class="col-md-4">
                        <label class="required form-label">Tempat</label>
                        <input type="text" name="location" class="form-control form-control-solid"
                            value="{{ old('location', $mom->location) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="required form-label">Topik Pembahasan</label>
                        <input type="text" name="topic" class="form-control form-control-solid" 
                            value="{{ old('topic', $mom->topic) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="required form-label">Pekerjaan</label>
                        <select name="project_id"
                            class="form-select form-select-solid @error('project_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Project --</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}"
                                    {{ old('project_id', $mom->project_id ?? '') == $project->id ? 'selected' : '' }}>
                                    {{ $project->project_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('developer_task')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                </div>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Peserta</h3>
                <textarea name="participants" class="my-editor">
                {{ old('participants', $mom->participants) }}
                </textarea>

            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Hasil Pembahasan dan Kesepakatan</h3>
                <textarea name="discussion_result" class="my-editor">
                {{ old('discussion_result', $mom->discussion_result) }}
                </textarea>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Lampiran Meeting</h3>

                <textarea name="attachments_note" class="my-editor"></textarea>

                <input type="file" name="attachments[]" multiple class="form-control form-control-solid mt-3" value="{{ old('attachments', $mom->attachments) }}">
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Hal yang Harus Ditindaklanjuti Klien</h3>

                <div id="repeater_client">
                    <div data-repeater-list="client_tasks">
                        <div data-repeater-item class="row mb-3">
                            <div class="col-md-8">
                                <input type="text" name="clien_task" class="form-control form-control-solid"
                                    placeholder="Rincian Pekerjaan" value="{{ old('client_task', $mom->client_task) }}">
                            </div>
                            <div class="col-md-3">
                                <input type="date" name="deadline" class="form-control form-control-solid">
                            </div>
                            <div class="col-md-1">
                                <button data-repeater-delete type="button" class="btn btn-light-danger btn-icon">
                                    <i class="ki-duotone ki-trash"></i>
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

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Hal yang Harus Ditindaklanjuti Konsultan / Developer</h3>

                <div id="repeater_consultant">
                    <div data-repeater-list="developer_tasks">
                        <div data-repeater-item class="row mb-3">
                            <div class="col-md-6">
                                <input type="text" name="task" class="form-control form-control-solid"
                                    placeholder="Rincian Pekerjaan" value="{{ $item['task'] ?? '' }}">
                            </div>
                            <div class="col-md-3">
                                <input type="date" name="deadline" class="form-control form-control-solid">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="case_code" class="form-control form-control-solid"
                                    placeholder="Kode Perkara" value="{{ $item['case_code'] ?? '' }}">
                            </div>
                            <div class="col-md-1">
                                <button data-repeater-delete type="button" class="btn btn-light-danger btn-icon">
                                    <i class="ki-duotone ki-trash"></i>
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

        <div class="text-end">
            <a href="{{ route('minutes-of-meeting.index') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <i class="ki-duotone ki-save"></i> Simpan MoM
            </button>
        </div>

    </form>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const initEditors = () => {
            const editors = document.querySelectorAll('.my-editor');
            editors.forEach(el => {
                if (!el.classList.contains('ck-initialized')) {
                    ClassicEditor
                        .create(el, {
                            toolbar: [
                                'heading', '|', 'bold', 'italic', 'link', 
                                'bulletedList', 'numberedList', 'blockQuote', '|', 
                                'undo', 'redo'
                            ]
                        })
                        .then(editor => {
                            el.classList.add('ck-initialized');
                            // Atur tinggi editor
                            editor.editing.view.change(writer => {
                                writer.setStyle('min-height', '200px', editor.editing.view.document.getRoot());
                            });
                        })
                        .catch(error => {
                            console.error('CKEditor error on element:', el, error);
                        });
                }
            });
        };

        initEditors();

        if (typeof $.fn.repeater !== 'undefined') {
            $('#repeater_consultant, #repeater_client').repeater({
                initEmpty: false,
                show: function() {
                    $(this).slideDown();
                },
                hide: function(deleteElement) {
                    if (confirm('Hapus baris ini?')) {
                        $(this).slideUp(deleteElement);
                    }
                }
            });
        }
    });
</script>

<style>
    .ck-editor__editable {
        min-height: 200px !important;
    }
    .ck-rounded-corners .ck.ck-editor__main>.ck-editor__editable, 
    .ck.ck-editor__main>.ck-editor__editable.ck-rounded-corners {
        background-color: #ffffff;
    }
</style>
@endpush
