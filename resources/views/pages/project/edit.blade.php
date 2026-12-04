@extends('layouts.app')

@section('action')
    <a href="{{ route('project.index') }}" class="btn btn-light-primary h-40px fs-7 fw-bold" data-nova-cancel>
        <i class="ki-duotone ki-arrow-left fs-4 me-1"></i>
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
            <h3 class="card-title fw-bold">Edit Project</h3>
            <div class="text-muted fs-7">
                {{ $project->project_code }}
            </div>
        </div>

        <form id="projectEditForm" method="POST" action="{{ route('project.update', $project->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="card-body">
                <div class="row g-5">
                    <div class="col-md-6">
                        <label class="required form-label">Project Name</label>
                        <input type="text" name="project_name"
                            class="form-control form-control-solid @error('project_name') is-invalid @enderror"
                            value="{{ old('project_name', $project->project_name) }}" required>
                        @error('project_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="required form-label">Client</label>
                        <select name="client_id" data-nova-select data-placeholder="-- Pilih Client --" data-search-placeholder="Cari client..."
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

                    <div class="col-md-4">
                        <label class="form-label">Project Type</label>
                        <input type="text" name="project_type" class="form-control form-control-solid"
                            value="{{ old('project_type', $project->project_type) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Priority</label>
                        <select name="priority" data-nova-select data-allow-clear="false" data-placeholder="Pilih priority..." data-search-placeholder="Cari priority..." class="form-select form-select-solid">
                            <option value="low" {{ old('priority', $project->priority) == 'low' ? 'selected' : '' }}>Low</option>
                            <option value="medium" {{ old('priority', $project->priority) == 'medium' ? 'selected' : '' }}>Medium</option>
                            <option value="high" {{ old('priority', $project->priority) == 'high' ? 'selected' : '' }}>High</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" data-nova-select data-placeholder="Pilih status..." data-search-placeholder="Cari status..." class="form-select form-select-solid">
                            <option value="planning" {{ old('status', $project->status) == 'planning' ? 'selected' : '' }}>Planning</option>
                            <option value="running" {{ old('status', $project->status) == 'running' ? 'selected' : '' }}>Running</option>
                            <option value="completed" {{ old('status', $project->status) == 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ old('status', $project->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Phase</label>
                        <select name="phase" data-nova-select data-placeholder="Pilih phase..." data-search-placeholder="Cari phase..." class="form-select form-select-solid">
                            <option value="pra" {{ old('phase', $project->phase) == 'pra' ? 'selected' : '' }}>Pra Project</option>
                            <option value="pelaksanaan" {{ old('phase', $project->phase) == 'pelaksanaan' ? 'selected' : '' }}>Pelaksanaan</option>
                            <option value="pasca" {{ old('phase', $project->phase) == 'pasca' ? 'selected' : '' }}>Pasca Project</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Start Date</label>
                        <x-ui.date-picker name="start_date" :value="old('start_date', optional($project->start_date)->format('Y-m-d'))" placeholder="Pilih tanggal mulai..." />
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">End Date</label>
                        <x-ui.date-picker name="end_date" :value="old('end_date', optional($project->end_date)->format('Y-m-d'))" placeholder="Pilih tanggal selesai..." />
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="edit_project_progress">Progress (%)</label>
                        <input type="number" id="edit_project_progress" name="progress" min="0" max="100"
                            class="form-control form-control-solid @error('progress') is-invalid @enderror"
                            value="{{ old('progress', $project->progress ?? 0) }}">
                        @error('progress')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" rows="4" class="form-control form-control-solid">{{ old('description', $project->description) }}</textarea>
                    </div>

                    <div class="col-12 mt-5">
                        <label class="form-label fw-bold">Document (PDF/Docs)</label>
                        <div id="repeater_document" data-nova-repeater>
                            <div data-repeater-list="client_document">
                                @foreach ($documents as $doc)
                                    <div data-repeater-item class="card border border-secondary shadow-sm mb-5">
                                        <input type="hidden" name="id" value="{{ $doc->id }}">
                                        <div class="card-header min-h-50px">
                                            <div class="card-title"><span class="badge badge-light-primary">Document Sedia Ada</span></div>
                                            <div class="card-toolbar">
                                                <button data-repeater-delete type="button" class="btn btn-sm btn-icon btn-light-danger" aria-label="Hapus dokumen">
                                                    <i class="ki-solid ki-trash fs-3"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="card-body py-4">
                                            <div class="row g-5">
                                                <div class="col-md-6">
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
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold">Ganti File (Opsional)</label>
                                                    <input type="file" name="project_file" class="form-control form-control-solid">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-bold">Deskripsi</label>
                                                    <textarea name="description_document" rows="2" class="form-control form-control-solid">{{ $doc->description }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach

                                <div data-repeater-item class="card border border-secondary shadow-sm mb-5">
                                    <input type="hidden" name="id" value="">
                                    <div class="card-header min-h-50px">
                                        <div class="card-title"><span class="badge badge-light-primary">Document Baru</span></div>
                                        <div class="card-toolbar">
                                            <button data-repeater-delete type="button" class="btn btn-sm btn-icon btn-light-danger" aria-label="Hapus dokumen">
                                                <i class="ki-solid ki-trash fs-3"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="card-body py-4">
                                        <div class="row g-5">
                                            <div class="col-md-6">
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
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Pilih File</label>
                                                <input type="file" name="project_file" class="form-control form-control-solid">
                                            </div>

                                            <div class="col-12">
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

                    <div class="col-12">
                        <hr>
                        <h4 class="mb-5">Daftar Tugas (Tasks)</h4>

                        <div id="repeater_task" data-nova-repeater>
                            <div data-repeater-list="client_tasks">
                                @foreach ($tasks as $task)
                                    <div data-repeater-item class="card border border-secondary shadow-sm mb-5">
                                        <input type="hidden" name="id" value="{{ $task->id }}">
                                        <div class="card-header min-h-50px">
                                            <div class="card-title"><span class="badge badge-light-primary">Tugas Sedia Ada</span></div>
                                            <div class="card-toolbar">
                                                <button data-repeater-delete type="button" class="btn btn-sm btn-icon btn-light-danger" aria-label="Hapus tugas">
                                                    <i class="ki-solid ki-trash fs-3"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="card-body py-4">
                                            <div class="row g-5">
                                                <div class="col-md-4">
                                                    <label class="form-label fw-bold">Nama Tugas</label>
                                                    <input type="text" name="nama" class="form-control form-control-solid" value="{{ $task->nama }}">
                                                </div>
                                                <div class="col-md-8">
                                                    <label class="form-label fw-bold">Rincian Pekerjaan</label>
                                                    <input type="text" name="note" class="form-control form-control-solid" value="{{ $task->note }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-bold">Deadline</label>
                                                    @php
                                                        $taskDeadline = $task->deadline ? \Carbon\Carbon::parse($task->deadline)->format('Y-m-d') : '';
                                                    @endphp
                                                    <input type="text" name="deadline" value="{{ $taskDeadline }}" data-nova-datepicker data-placeholder="Pilih deadline..."
                                                        class="form-control form-control-solid">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-bold">Status (tidak bisa diedit)</label>
                                                    <input type="text" readonly class="form-control form-control-solid view-field" value="{{ $task->status }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Assign Staff</label>
                                                    <select name="user_id" data-nova-select data-placeholder="-- Pilih staff --" data-search-placeholder="Cari staff..."
                                                        class="form-select form-select-solid">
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
                                            <div class="card-title"><span class="badge badge-light-primary">Tugas Baru</span></div>
                                            <div class="card-toolbar">
                                                <button data-repeater-delete type="button" class="btn btn-sm btn-icon btn-light-danger" aria-label="Hapus tugas">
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
                                                    <input type="text" name="note" class="form-control form-control-solid" placeholder="Apa yang harus dikerjakan?">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-bold">Deadline</label>
                                                    <input type="text" name="deadline" data-nova-datepicker data-placeholder="Pilih deadline..."
                                                        class="form-control form-control-solid">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Assign Staff</label>
                                                    <select name="user_id" data-nova-select data-placeholder="-- Pilih staff --" data-search-placeholder="Cari staff..."
                                                        class="form-select form-select-solid">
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
            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('project.index') }}" class="btn btn-light" data-nova-cancel>Cancel</a>
                <button type="submit" id="btnSubmit" class="btn btn-primary">
                    <span class="indicator-label"><i class="ki-duotone ki-save fs-4 me-1"></i> Update Project</span>
                    <span class="indicator-progress d-none">Updating... <span class="spinner-border spinner-border-sm ms-2"></span></span>
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <div class="d-none" data-nova-page="project-edit"></div>
    @if (session('success'))
        <div class="d-none" data-nova-flash-toast data-type="success" data-message="{{ session('success') }}"></div>
    @endif
    @if (session('error'))
        <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ session('error') }}"></div>
    @endif
    @if ($errors->any())
        <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ $errors->first() }}"></div>
    @endif
    <script>
        window.__novaPageHandlers = window.__novaPageHandlers || {};
        window.__novaPageHandlers['project-edit'] = function() {
            const formEl = document.getElementById('projectEditForm');
            if (!formEl || formEl.dataset.novaPageInit === 'true') return;
            formEl.dataset.novaPageInit = 'true';
            const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);

            $('#repeater_task').repeater({
                initEmpty: false,
                show: function() {
                    $(this).slideDown();
                    $(this).find('input[name*="[id]"]').val('');
                    $(this).find('input[type="text"]').val('');
                    $(this).find('select').val('');
                    NovaUI.initAll(this);
                    NovaUI.syncRepeaterDeleteButtons(document.getElementById('repeater_task'));
                },
                hide: async function(deleteElement) {
                    const row = $(this);
                    const id = row.find('input[name*="[id]"]').val();

                    if (id) {
                        await NovaUI.confirm({
                            title: t('project.delete_task_title'),
                            description: t('project.delete_task_db_desc'),
                            confirmText: t('common.confirm_delete'),
                            cancelText: t('common.cancel'),
                            variant: 'danger',
                            onConfirm: () => new Promise((resolve, reject) => {
                                $.ajax({
                                    url: "{{ url('/project/task/delete/') }}/" + id,
                                    type: 'DELETE',
                                    data: { _token: '{{ csrf_token() }}' },
                                    headers: { 'Accept': 'application/json' },
                                    success: function(res) {
                                        row.slideUp(deleteElement);
                                        mandalaToast(res.message ?? t('project.task_deleted'));
                                        resolve(res);
                                    },
                                    error: function(xhr) {
                                        const msg = NovaUI.extractErrorMessage(xhr, t('project.task_delete_error'));
                                        mandalaToast(msg, 'error');
                                        const err = new Error(msg);
                                        err.handled = true;
                                        reject(err);
                                    }
                                });
                            })
                        });
                    } else {
                        const confirmed = await NovaUI.confirm({
                            title: t('project.delete_task_title'),
                            description: t('project.delete_task_row_desc'),
                            confirmText: t('common.confirm_delete'),
                            cancelText: t('common.cancel'),
                            variant: 'danger'
                        });
                        if (confirmed) {
                            row.slideUp(deleteElement);
                        }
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
                    $(this).find('.badge').text('Document Baru');
                    NovaUI.initAll(this);
                    NovaUI.syncRepeaterDeleteButtons(document.getElementById('repeater_document'));
                },
                hide: async function(deleteElement) {
                    const row = $(this);
                    const id = row.find('input[name*="[id]"]').val();

                    if (id) {
                        await NovaUI.confirm({
                            title: t('project.delete_doc_title'),
                            description: t('project.delete_doc_db_desc'),
                            confirmText: t('common.confirm_delete'),
                            cancelText: t('common.cancel'),
                            variant: 'danger',
                            onConfirm: () => new Promise((resolve, reject) => {
                                $.ajax({
                                    url: "{{ url('project/file/') }}/" + id,
                                    type: 'DELETE',
                                    data: { _token: '{{ csrf_token() }}' },
                                    headers: { 'Accept': 'application/json' },
                                    success: function(res) {
                                        row.slideUp(deleteElement);
                                        mandalaToast(res.message ?? t('project.doc_deleted'));
                                        resolve(res);
                                    },
                                    error: function(xhr) {
                                        const msg = NovaUI.extractErrorMessage(xhr, t('project.doc_delete_error'));
                                        mandalaToast(msg, 'error');
                                        const err = new Error(msg);
                                        err.handled = true;
                                        reject(err);
                                    }
                                });
                            })
                        });
                    } else {
                        const confirmed = await NovaUI.confirm({
                            title: t('project.delete_doc_title'),
                            description: t('project.delete_doc_row_desc'),
                            confirmText: t('common.confirm_delete'),
                            cancelText: t('common.cancel'),
                            variant: 'danger'
                        });
                        if (confirmed) {
                            row.slideUp(deleteElement);
                        }
                    }
                },
                isFirstItemUndeletable: false
            });

            NovaUI.initDirtyFormGuard('#projectEditForm', {
                cancelSelector: '[data-nova-cancel]',
                confirmSave: true,
                saveTitleKey: 'project.update_title',
                saveDescriptionKey: 'project.update_desc',
                saveConfirmTextKey: 'common.confirm_update'
            });
        };
    </script>
@endpush
