@extends('layouts.app')

@section('action')
    <a href="{{ route('project.index') }}" class="btn btn-light-primary h-40px fs-7 fw-bold" data-nova-cancel>
        <i class="ki-solid ki-arrow-left fs-4 me-1"></i>
        Back
    </a>
@endsection

@section('content')
    <div class="card">
        @if ($errors->any())
            <div class="alert alert-danger m-5 mb-0">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="card-header">
            <h3 class="card-title fw-bold">Create Project</h3>
        </div>

        <form id="projectForm" method="POST" action="{{ route('project.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="card-body">
                <div class="row g-5">
                    <div class="col-md-6">
                        <label class="required form-label">Project Name</label>
                        <input type="text" name="project_name"
                            class="form-control form-control-solid @error('project_name') is-invalid @enderror"
                            value="{{ old('project_name') }}" required>
                        @error('project_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="required form-label">Client</label>
                        <select name="client_id" data-nova-select data-placeholder="-- Pilih Client --" data-search-placeholder="Cari client..."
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

                    <div class="col-md-4">
                        <label class="form-label">Project Type</label>
                        <input type="text" name="project_type" class="form-control form-control-solid"
                            value="{{ old('project_type') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Priority</label>
                        <select name="priority" data-nova-select data-allow-clear="false" data-placeholder="Pilih priority..." data-search-placeholder="Cari priority..." class="form-select form-select-solid">
                            <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>Low</option>
                            <option value="medium" {{ old('priority', 'medium') == 'medium' ? 'selected' : '' }}>Medium</option>
                            <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>High</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <input type="text" class="form-control form-control-solid view-field" value="Planning" readonly>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Start Date</label>
                        <x-ui.date-picker name="start_date" :value="old('start_date', '')" placeholder="Pilih tanggal mulai..." />
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">End Date</label>
                        <x-ui.date-picker name="end_date" :value="old('end_date', '')" placeholder="Pilih tanggal selesai..." />
                    </div>

                    <div class="col-12 mb-10">
                        <label class="form-label">Project Description</label>
                        <textarea name="description" rows="4" class="form-control form-control-solid">{{ old('description') }}</textarea>
                    </div>

                    <div class="col-12 mb-10">
                        <label class="form-label">Document (PDF/Docs)</label>
                        <div id="repeater_document" data-nova-repeater class="mb-5">
                            <div data-repeater-list="client_documents">
                                <div data-repeater-item class="card border border-secondary shadow-sm mb-5">
                                    <div class="card-header min-h-50px">
                                        <div class="card-title"><span class="badge badge-light-primary">Document Baru</span></div>
                                        <div class="card-toolbar">
                                            <button data-repeater-delete type="button"
                                                class="btn btn-sm btn-icon btn-light-danger d-none" aria-label="Hapus dokumen">
                                                <i class="ki-solid ki-trash fs-3"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="card-body py-4">
                                        <div class="row g-5">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Document name</label>
                                                <input type="text" name="document_name" class="form-control form-control-solid">
                                                @error('document_name')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Rincian Document</label>
                                                <input type="file" name="project_file" class="form-control form-control-solid">
                                                @if ($errors->has('client_documents.*.project_file'))
                                                    <div class="text-danger fs-7 mt-2">Cek kembali format atau ukuran file Anda.</div>
                                                @endif
                                            </div>

                                            <div class="col-12">
                                                <label class="form-label fw-bold">Document description</label>
                                                <textarea name="document_description" rows="2" class="form-control form-control-solid"
                                                    placeholder="Keterangan dokumen..."></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group mt-3">
                                <button data-repeater-create type="button" class="btn btn-light-primary">
                                    <i class="ki-solid ki-plus fs-3"></i> Tambah Document
                                </button>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h4 class="mb-5">Daftar Tugas (Tasks)</h4>

                    <div id="repeater_task" data-nova-repeater>
                        <div data-repeater-list="client_tasks">
                            <div data-repeater-item class="card border border-secondary shadow-sm mb-5">
                                <div class="card-header min-h-50px">
                                    <div class="card-title"><span class="badge badge-light-primary">Tugas Baru</span></div>
                                    <div class="card-toolbar">
                                        <button data-repeater-delete type="button"
                                            class="btn btn-sm btn-icon btn-light-danger d-none" aria-label="Hapus tugas">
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
                                            <label class="form-label fw-bold">Rincian Pekerjaan (Note)</label>
                                            <input type="text" name="note" class="form-control form-control-solid"
                                                placeholder="Apa yang harus dikerjakan?">
                                        </div>

                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Deadline Tugas</label>
                                            <input type="text" name="deadline" data-nova-datepicker data-placeholder="Pilih deadline..."
                                                class="form-control form-control-solid">
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label">Assign Staff</label>
                                            <select name="user_id" data-nova-select data-placeholder="-- Pilih staff --" data-search-placeholder="Cari staff..."
                                                class="form-select form-select-solid @error('user_id') is-invalid @enderror">
                                                <option value="">-- Pilih staff --</option>
                                                @foreach ($staffs as $staff)
                                                    <option value="{{ $staff->id }}"
                                                        {{ old('user_id') == $staff->id ? 'selected' : '' }}>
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
                <a href="{{ route('project.index') }}" class="btn btn-light" data-nova-cancel>Cancel</a>
                <button type="submit" id="btnSubmit" class="btn btn-primary">
                    <span class="indicator-label"><i class="ki-solid ki-check fs-4 me-1"></i> Save Project</span>
                    <span class="indicator-progress d-none">Saving... <span
                            class="spinner-border spinner-border-sm ms-2"></span></span>
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <div class="d-none" data-nova-page="project-create"></div>
    @if ($errors->any())
        <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ $errors->first() }}"></div>
    @endif
    <script>
        window.__novaPageHandlers = window.__novaPageHandlers || {};
        window.__novaPageHandlers['project-create'] = function() {
            const formEl = document.getElementById('projectForm');
            if (!formEl || formEl.dataset.novaPageInit === 'true') return;
            formEl.dataset.novaPageInit = 'true';

            const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);

            $('#repeater_task').repeater({
                initEmpty: false,
                show: function() {
                    $(this).slideDown();
                    $(this).find('input[type="text"]').val('');
                    $(this).find('select').val('');
                    NovaUI.initAll(this);
                    NovaUI.syncRepeaterDeleteButtons(document.getElementById('repeater_task'));
                },
                hide: function(deleteElement) {
                    const row = $(this);
                    NovaUI.confirm({
                        title: t('project.delete_task_title'),
                        description: t('project.delete_task_row_desc'),
                        confirmText: t('common.confirm_delete'),
                        cancelText: t('common.cancel'),
                        variant: 'danger'
                    }).then((ok) => {
                        if (ok) {
                            row.slideUp(deleteElement);
                        }
                    });
                }
            });

            $('#repeater_document').repeater({
                initEmpty: false,
                show: function() {
                    $(this).slideDown();
                    $(this).find('input[type="text"], input[type="file"], textarea').val('');
                    NovaUI.initAll(this);
                    NovaUI.syncRepeaterDeleteButtons(document.getElementById('repeater_document'));
                },
                hide: function(deleteElement) {
                    const row = $(this);
                    NovaUI.confirm({
                        title: t('project.delete_doc_title'),
                        description: t('project.delete_doc_row_desc'),
                        confirmText: t('common.confirm_delete'),
                        cancelText: t('common.cancel'),
                        variant: 'danger'
                    }).then((ok) => {
                        if (ok) {
                            row.slideUp(deleteElement);
                        }
                    });
                }
            });

            NovaUI.initDirtyFormGuard('#projectForm', {
                cancelSelector: '[data-nova-cancel]',
                confirmSave: true,
                saveTitleKey: 'project.save_title',
                saveDescriptionKey: 'project.save_desc',
                saveConfirmTextKey: 'common.confirm_save'
            });
        };
    </script>
@endpush
