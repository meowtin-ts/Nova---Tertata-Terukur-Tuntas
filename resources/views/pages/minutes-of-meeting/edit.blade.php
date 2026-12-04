@extends('layouts.app')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger mb-5">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="formMoM" method="POST" action="{{ route('minutes-of-meeting.update', $mom->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5" data-i18n="mom.info_section">Informasi Meeting</h3>
                <div class="row g-5">
                    <div class="col-md-4">
                        <label class="required form-label">Hari / Tanggal</label>
                        @php
                            $dt = trim(($mom->meeting_date ? \Carbon\Carbon::parse($mom->meeting_date)->format('Y-m-d') : '') . ' ' . ($mom->meeting_time ?? '09:00'));
                            $formattedDt = $dt ? date('Y-m-d\TH:i', strtotime($dt)) : '';
                        @endphp
                        <x-ui.date-picker
                            name="meeting_datetime"
                            :enable-time="true"
                            :value="old('meeting_datetime', $formattedDt)"
                            placeholder="Pilih tanggal & waktu meeting..."
                            required
                        />
                        @error('meeting_datetime') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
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
                            value="{{ old('topic', $mom->topic) }}" required>
                        @error('topic') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="required form-label">Project</label>
                        <select name="project_id" data-nova-select data-placeholder="-- Pilih Project --" data-search-placeholder="Cari project..."
                            class="form-select form-select-solid @error('project_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Project --</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" {{ old('project_id', $mom->project_id) == $project->id ? 'selected' : '' }}>
                                    {{ $project->project_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('project_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" data-i18n="mom.category">Kategori</label>
                        <select name="category" data-nova-select data-allow-clear="false" class="form-select form-select-solid">
                            <option value="notulensi" {{ old('category', $mom->category ?? 'notulensi') === 'notulensi' ? 'selected' : '' }}>Notulensi Rapat</option>
                            <option value="berita_acara" {{ old('category', $mom->category ?? 'notulensi') === 'berita_acara' ? 'selected' : '' }}>Berita Acara</option>
                            <option value="surat" {{ old('category', $mom->category ?? 'notulensi') === 'surat' ? 'selected' : '' }}>Surat</option>
                            <option value="lainnya" {{ old('category', $mom->category ?? 'notulensi') === 'lainnya' ? 'selected' : '' }}>Dokumen Lain</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5" data-i18n="mom.field_participants">Peserta</h3>
                @php
                    $rawParticipants = $mom->participants ?? $mom->getRawOriginal('participants');
                    $participantsValue = is_array($rawParticipants) ? implode(', ', $rawParticipants) : ($rawParticipants ?? '');
                @endphp
                <textarea name="participants" class="my-editor">{{ old('participants', $participantsValue) }}</textarea>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5" data-i18n="mom.field_result">Hasil Pembahasan dan Kesepakatan</h3>
                <textarea name="discussion_result" class="my-editor">{{ old('discussion_result', $mom->discussion_result) }}</textarea>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5" data-i18n="mom.attachments_section">Lampiran Meeting</h3>
                <label class="form-label">Catatan Lampiran</label>
                <textarea name="attachments_note" class="my-editor">{{ old('attachments_note', $mom->note) }}</textarea>

                <div class="mt-5">
                    <label class="form-label">Unggah Lampiran (Hanya 1 File)</label>
                    <input type="file" name="attachment" class="form-control form-control-solid @error('attachment') is-invalid @enderror">
                    @error('attachment') <div class="invalid-feedback">{{ $message }}</div> @enderror

                    @if($mom->attachments)
                        @php
                            $files = is_array($mom->attachments) ? $mom->attachments : json_decode($mom->attachments, true);
                            $existingFile = is_array($files) ? ($files[0] ?? null) : $files;
                        @endphp

                        @if($existingFile)
                        <div class="mt-3 p-3 border border-dashed rounded">
                            <label class="form-label d-block text-muted">File saat ini:</label>
                            <div class="d-flex align-items-center">
                                <i class="ki-duotone ki-file fs-2x text-primary me-3"><span class="path1"></span><span class="path2"></span></i>
                                <a href="{{ route('minutes-of-meeting.file', basename($existingFile)) }}" target="_blank" rel="noopener" data-turbo="false" class="text-gray-800 text-hover-primary fw-bold">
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
                <h3 class="mb-5" data-i18n="mom.field_client_tasks">Hal yang Harus Ditindaklanjuti Klien</h3>
                <div id="repeater_client" data-nova-repeater>
                    <div data-repeater-list="client_tasks">
                        @php $cTasks = is_array($mom->client_tasks) ? $mom->client_tasks : json_decode($mom->client_tasks, true) ?? []; @endphp

                        @forelse ($cTasks as $task)
                        <div data-repeater-item class="row g-3 align-items-center mb-3">
                            <div class="col-md-8">
                                <input type="text" name="task" class="form-control form-control-solid" placeholder="Rincian Pekerjaan" value="{{ $task['task'] ?? '' }}">
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="deadline" data-nova-datepicker data-placeholder="Pilih deadline..." class="form-control form-control-solid" value="{{ $task['deadline'] ?? '' }}">
                            </div>
                            <div class="col-md-1">
                                <button data-repeater-delete type="button" class="btn btn-light-danger btn-icon" aria-label="Hapus baris"><i class="ki-solid ki-trash fs-4"></i></button>
                            </div>
                        </div>
                        @empty
                        <div data-repeater-item class="row g-3 align-items-center mb-3">
                            <div class="col-md-8"><input type="text" name="task" class="form-control form-control-solid" placeholder="Rincian Pekerjaan"></div>
                            <div class="col-md-3"><input type="text" name="deadline" data-nova-datepicker data-placeholder="Pilih deadline..." class="form-control form-control-solid"></div>
                            <div class="col-md-1"><button data-repeater-delete type="button" class="btn btn-light-danger btn-icon d-none" aria-label="Hapus baris"><i class="ki-solid ki-trash fs-4"></i></button></div>
                        </div>
                        @endforelse
                    </div>
                    <button data-repeater-create type="button" class="btn btn-light-primary mt-3"><i class="ki-solid ki-plus fs-4 me-1"></i> Tambah</button>
                </div>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5" data-i18n="mom.field_dev_tasks">Hal yang Harus Ditindaklanjuti Konsultan / Developer</h3>
                <div id="repeater_consultant" data-nova-repeater>
                    <div data-repeater-list="developer_tasks">
                        @php $dTasks = is_array($mom->developer_tasks) ? $mom->developer_tasks : json_decode($mom->developer_tasks, true) ?? []; @endphp

                        @forelse ($dTasks as $item)
                        <div data-repeater-item class="row g-3 align-items-center mb-3">
                            <div class="col-md-6">
                                <input type="text" name="task" class="form-control form-control-solid" placeholder="Rincian Pekerjaan" value="{{ $item['task'] ?? '' }}">
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="deadline" data-nova-datepicker data-placeholder="Pilih deadline..." class="form-control form-control-solid" value="{{ $item['deadline'] ?? '' }}">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="case_code" class="form-control form-control-solid" placeholder="Kode" value="{{ $item['case_code'] ?? '' }}">
                            </div>
                            <div class="col-md-1">
                                <button data-repeater-delete type="button" class="btn btn-light-danger btn-icon" aria-label="Hapus baris"><i class="ki-solid ki-trash fs-4"></i></button>
                            </div>
                        </div>
                        @empty
                        <div data-repeater-item class="row g-3 align-items-center mb-3">
                            <div class="col-md-6"><input type="text" name="task" class="form-control form-control-solid" placeholder="Rincian Pekerjaan"></div>
                            <div class="col-md-3"><input type="text" name="deadline" data-nova-datepicker data-placeholder="Pilih deadline..." class="form-control form-control-solid"></div>
                            <div class="col-md-2"><input type="text" name="case_code" class="form-control form-control-solid" placeholder="Kode"></div>
                            <div class="col-md-1"><button data-repeater-delete type="button" class="btn btn-light-danger btn-icon d-none" aria-label="Hapus baris"><i class="ki-solid ki-trash fs-4"></i></button></div>
                        </div>
                        @endforelse
                    </div>
                    <button data-repeater-create type="button" class="btn btn-light-primary mt-3"><i class="ki-solid ki-plus fs-4 me-1"></i> Tambah</button>
                </div>
            </div>
        </div>

        <div class="text-end mb-10">
            <a href="{{ route('minutes-of-meeting.index') }}" class="btn btn-light me-3" data-nova-cancel>Cancel</a>
            <button type="submit" id="btnSubmitMom" class="btn btn-primary">
                <span class="indicator-label"><i class="ki-duotone ki-save-2 fs-2"></i> Update MoM</span>
                <span class="indicator-progress d-none">Updating... <span class="spinner-border spinner-border-sm ms-2"></span></span>
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<div class="d-none" data-nova-page="mom-edit"></div>
@if ($errors->any())
    <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ $errors->first() }}"></div>
@endif
<script>
    window.__novaPageHandlers = window.__novaPageHandlers || {};
    window.__novaPageHandlers['mom-edit'] = function() {
        const formEl = document.getElementById('formMoM');
        if (!formEl || formEl.dataset.novaPageInit === 'true') return;
        formEl.dataset.novaPageInit = 'true';

        const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);
        const ckEditors = [];
        const guard = NovaUI.initDirtyFormGuard('#formMoM', {
            cancelSelector: '[data-nova-cancel]',
            confirmSave: true,
            saveTitleKey: 'mom.update_title',
            saveDescriptionKey: 'mom.update_desc',
            saveConfirmTextKey: 'common.confirm_update',
            beforeConfirm: function() {
                ckEditors.forEach((editor) => {
                    try { editor.updateSourceElement(); } catch (_) {}
                });
            }
        });

        NovaUI.loadCKEditor().then((ClassicEditor) => {
            if (!document.body.contains(formEl) || typeof ClassicEditor === 'undefined') return;
            formEl.querySelectorAll('.my-editor').forEach((el) => {
                if (!el.classList.contains('ck-initialized')) {
                    ClassicEditor.create(el, {
                        toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote', '|', 'undo', 'redo']
                    }).then(editor => {
                        el.classList.add('ck-initialized');
                        ckEditors.push(editor);
                        NovaUI.registerCKEditor(editor);
                        editor.editing.view.change(writer => {
                            writer.setStyle('min-height', '200px', editor.editing.view.document.getRoot());
                        });
                        editor.model.document.on('change:data', () => {
                            try { editor.updateSourceElement(); } catch (_) {}
                            guard?.markDirty();
                        });
                    }).catch(error => {
                        console.error('CKEditor error on element:', el, error);
                    });
                }
            });
        }).catch((err) => {
            console.error('Failed to load CKEditor:', err);
        });

        if (typeof $.fn.repeater !== 'undefined') {
            $('#repeater_consultant, #repeater_client').repeater({
                initEmpty: false,
                show: function() {
                    $(this).slideDown();
                    $(this).find('input').val('');
                    NovaUI.initAll(this);
                    NovaUI.syncRepeaterDeleteButtons($(this).closest('[data-nova-repeater]')[0]);
                },
                hide: async function(deleteElement) {
                    const row = $(this);
                    const ok = await NovaUI.confirm({
                        title: t('common.remove_row_title'),
                        description: t('common.remove_row_desc'),
                        confirmText: t('common.confirm_delete'),
                        cancelText: t('common.cancel'),
                        variant: 'danger'
                    });
                    if (ok) {
                        row.slideUp(deleteElement);
                    }
                }
            });
        }
    };
</script>
@endpush
