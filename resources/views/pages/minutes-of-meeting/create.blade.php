@extends('base')

@section('content')
    <form id="formMoM" method="POST" action="{{ route('minutes-of-meeting.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Informasi Meeting</h3>

                <div class="row g-5">
                    <div class="col-md-4">
                        <label class="required form-label">Hari / Tanggal</label>
                        <input type="datetime-local" name="meeting_datetime" class="form-control form-control-solid">
                    </div>

                    <div class="col-md-4">
                        <label class="required form-label">Tempat</label>
                        <input type="text" name="location" class="form-control form-control-solid">
                    </div>

                    <div class="col-md-4">
                        <label class="required form-label">Topik Pembahasan</label>
                        <input type="text" name="topic" class="form-control form-control-solid">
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
                <textarea name="participants" class="ckeditor"></textarea>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Hasil Pembahasan dan Kesepakatan</h3>
                <textarea name="discussion_result" class="ckeditor"></textarea>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Lampiran Meeting</h3>

                <textarea name="attachments_note" class="ckeditor"></textarea>

                <input type="file" name="attachments[]" multiple class="form-control form-control-solid mt-3">
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5">Hal yang Harus Ditindaklanjuti Klien</h3>

                <div id="repeater_client">
                    <div data-repeater-list="client_tasks">
                        <div data-repeater-item class="row mb-3">
                            <div class="col-md-8">
                                <input type="text" name="task" class="form-control form-control-solid"
                                    placeholder="Rincian Pekerjaan">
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
                                    placeholder="Rincian Pekerjaan">
                            </div>
                            <div class="col-md-3">
                                <input type="date" name="deadline" class="form-control form-control-solid">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="case_code" class="form-control form-control-solid"
                                    placeholder="Kode Perkara">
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

@section('script')
    <script>
        ['participants', 'discussion_result', 'attachments_note'].forEach(id => {
            ClassicEditor.create(document.querySelector('#' + id))
                .catch(error => console.error(error));
        });

        document.addEventListener("DOMContentLoaded", function() {
            document.querySelectorAll('.ckeditor').forEach((el) => {
                ClassicEditor.create(el, {
                    toolbar: [
                        'heading',
                        '|',
                        'bold',
                        'italic',
                        'underline',
                        'link',
                        'bulletedList',
                        'numberedList',
                        '|',
                        'blockQuote',
                        'undo',
                        'redo'
                    ]
                }).catch(error => console.error(error));
            });

            // Repeater consultant
            $('#repeater_consultant').repeater({
                initEmpty: false,
                show: function() {
                    $(this).slideDown();
                },
                hide: function(deleteElement) {
                    $(this).slideUp(deleteElement);
                }
            });

            // Repeater client
            $('#repeater_client').repeater({
                initEmpty: false,
                show: function() {
                    $(this).slideDown();
                },
                hide: function(deleteElement) {
                    $(this).slideUp(deleteElement);
                }
            });
            F
        });
    </script>
@endsection
