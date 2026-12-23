@props([
    'id' => 'novaImportModal',
    'action',
    'title' => 'Import Data dari CSV',
    'columns' => [],
    'templateUrl' => null,
])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form data-nova-import-form action="{{ $action }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h3 class="modal-title fw-bold fs-5">{{ $title }}</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted fs-8 mb-3">
                        Unggah file CSV. Baris pertama berisi nama kolom, data dimulai dari baris kedua.
                        Pemisah koma (,) atau titik koma (;) didukung. Tanggal memakai format YYYY-MM-DD.
                        @if (!empty($columns))
                            Kolom yang dikenali: <code>{{ implode(', ', $columns) }}</code>.
                        @endif
                        Kolom <code>category</code> untuk user hanya dipakai jika <code>role</code> = <code>staff</code>.
                        Role yang dipakai di kode: <code>manager</code> atau <code>staff</code>.
                    </p>
                    <input type="file" name="file" accept=".csv,text/csv" class="form-control form-control-solid" required>
                    @if ($templateUrl)
                        <a href="{{ $templateUrl }}" class="btn btn-sm btn-light mt-3" data-turbo="false" data-i18n="common.import_template">
                            Unduh Template CSV
                        </a>
                    @endif
                    <div class="mt-3 fs-8" data-import-result hidden></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-i18n="common.cancel">Batal</button>
                    <button type="submit" class="btn btn-primary" data-i18n="common.import_submit">Proses Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
