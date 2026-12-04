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

    <form id="formMoM" method="POST" action="{{ route('minutes-of-meeting.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5" data-i18n="mom.info_section">Informasi Meeting</h3>

                <div class="row g-5">
                    <div class="col-md-4">
                        <label class="required form-label">Hari / Tanggal</label>
                        <x-ui.date-picker
                            name="meeting_datetime"
                            :enable-time="true"
                            :value="old('meeting_datetime', '')"
                            placeholder="Pilih tanggal & waktu meeting..."
                            required
                        />
                        @error('meeting_datetime')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="required form-label">Tempat</label>
                        <input type="text" name="location" class="form-control form-control-solid" placeholder="Tentukan tempat..." value="{{ old('location') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="required form-label">Topik Pembahasan</label>
                        <input type="text" name="topic" class="form-control form-control-solid" placeholder="Masukan Topik Pembahasan..." value="{{ old('topic') }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="required form-label">Pekerjaan</label>
                        <select name="project_id" data-nova-select data-placeholder="-- Pilih Project --" data-search-placeholder="Cari project..."
                            class="form-select form-select-solid @error('project_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Project --</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}"
                                    {{ old('project_id', $mom->project_id ?? '') == $project->id ? 'selected' : '' }}>
                                    {{ $project->project_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('project_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" data-i18n="mom.category">Kategori</label>
                        <select name="category" data-nova-select data-allow-clear="false" class="form-select form-select-solid">
                            <option value="notulensi" {{ old('category', 'notulensi') === 'notulensi' ? 'selected' : '' }}>Notulensi Rapat</option>
                            <option value="berita_acara" {{ old('category') === 'berita_acara' ? 'selected' : '' }}>Berita Acara</option>
                            <option value="surat" {{ old('category') === 'surat' ? 'selected' : '' }}>Surat</option>
                            <option value="lainnya" {{ old('category') === 'lainnya' ? 'selected' : '' }}>Dokumen Lain</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5" data-i18n="mom.field_participants">Peserta</h3>
                <textarea name="participants" id="participants" class="my-editor">{{ old('participants') }}</textarea>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5" data-i18n="mom.field_result">Hasil Pembahasan</h3>
                <textarea name="discussion_result" id="discussion_result" class="my-editor">{{ old('discussion_result') }}</textarea>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5" data-i18n="mom.attachments_section">Lampiran Meeting</h3>
                <textarea name="attachments_note" class="my-editor">{{ old('attachments_note') }}</textarea>
                <input type="file" name="attachments[]" multiple class="form-control form-control-solid mt-3">
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5" data-i18n="mom.field_client_tasks">Hal yang Harus Ditindaklanjuti Klien</h3>

                <div id="repeater_client" data-nova-repeater>
                    <div data-repeater-list="client_tasks">
                        <div data-repeater-item class="row g-3 align-items-center mb-3">
                            <div class="col-md-8">
                                <input type="text" name="task" class="form-control form-control-solid" placeholder="Rincian Pekerjaan">
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="deadline" data-nova-datepicker data-placeholder="Pilih deadline..." class="form-control form-control-solid">
                            </div>
                            <div class="col-md-1">
                                <button data-repeater-delete type="button" class="btn btn-light-danger btn-icon d-none" aria-label="Hapus baris">
                                    <i class="ki-solid ki-trash fs-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button data-repeater-create type="button" class="btn btn-light-primary mt-3">
                        <i class="ki-solid ki-plus fs-4 me-1"></i> Tambah
                    </button>
                </div>
            </div>
        </div>

        <div class="card mb-5">
            <div class="card-body">
                <h3 class="mb-5" data-i18n="mom.field_dev_tasks">Hal yang Harus Ditindaklanjuti Konsultan / Developer</h3>

                <div id="repeater_consultant" data-nova-repeater>
                    <div data-repeater-list="developer_tasks">
                        <div data-repeater-item class="row g-3 align-items-center mb-3">
                            <div class="col-md-6">
                                <input type="text" name="task" class="form-control form-control-solid" placeholder="Rincian Pekerjaan">
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="deadline" data-nova-datepicker data-placeholder="Pilih deadline..." class="form-control form-control-solid">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="case_code" class="form-control form-control-solid" placeholder="Kode Perkara">
                            </div>
                            <div class="col-md-1">
                                <button data-repeater-delete type="button" class="btn btn-light-danger btn-icon d-none" aria-label="Hapus baris">
                                    <i class="ki-solid ki-trash fs-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button data-repeater-create type="button" class="btn btn-light-primary mt-3">
                        <i class="ki-solid ki-plus fs-4 me-1"></i> Tambah
                    </button>
                </div>
            </div>
        </div>

        <div class="text-end">
            <a href="{{ route('minutes-of-meeting.index') }}" class="btn btn-light" data-nova-cancel>Cancel</a>
            <button type="submit" id="btnSubmitMom" class="btn btn-primary">
                <span class="indicator-label"><i class="ki-duotone ki-save"></i> Simpan MoM</span>
                <span class="indicator-progress d-none">Menyimpan... <span class="spinner-border spinner-border-sm ms-2"></span></span>
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<div class="d-none" data-nova-page="mom-create"></div>
@if ($errors->any())
    <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ $errors->first() }}"></div>
@endif
<script>
    window.__novaPageHandlers = window.__novaPageHandlers || {};
    window.__novaPageHandlers['mom-create'] = function() {
        const formEl = document.getElementById('formMoM');
        if (!formEl || formEl.dataset.novaPageInit === 'true') return;
        formEl.dataset.novaPageInit = 'true';

        const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);
        const ckEditors = [];
        const guard = NovaUI.initDirtyFormGuard('#formMoM', {
            cancelSelector: '[data-nova-cancel]',
            confirmSave: true,
            saveTitleKey: 'mom.save_title',
            saveDescriptionKey: 'mom.save_desc',
            saveConfirmTextKey: 'common.confirm_save',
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
                            ckEditors.push(editor);
                            NovaUI.registerCKEditor(editor);
                            editor.editing.view.change(writer => {
                                writer.setStyle('min-height', '200px', editor.editing.view.document.getRoot());
                            });
                            editor.model.document.on('change:data', () => {
                                try { editor.updateSourceElement(); } catch (_) {}
                                guard?.markDirty();
                            });
                        })
                        .catch(error => {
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

<style>
    .ck-editor__editable {
        min-height: 200px !important;
    }
    .ck-rounded-corners .ck.ck-editor__main>.ck-editor__editable,
    .ck.ck-editor__main>.ck-editor__editable.ck-rounded-corners {
        background-color: #ffffff;
    }
    [data-theme="dark"] .ck.ck-editor__main>.ck-editor__editable {
        background-color: var(--nova-surface-muted) !important;
        color: var(--nova-text-primary) !important;
        border-color: var(--nova-border-subtle) !important;
    }
    [data-theme="dark"] .ck.ck-toolbar {
        background-color: var(--nova-surface-white) !important;
        border-color: var(--nova-border-subtle) !important;
        color: var(--nova-text-primary) !important;
    }
</style>
@endpush
