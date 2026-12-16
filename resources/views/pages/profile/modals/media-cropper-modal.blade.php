<div class="modal fade" id="novaMediaCropperModal" tabindex="-1" aria-labelledby="novaCropperModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered nova-cropper-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold mb-0" id="novaCropperModalTitle" data-i18n="profile.cropper_title_photo">Atur Posisi Foto Profil</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">✕</button>
            </div>

            <div class="modal-body d-flex flex-column gap-3">
                <div
                    id="novaCropperStage"
                    class="nova-cropper-stage"
                    tabindex="0"
                    role="application"
                    aria-label="Area cropper foto profil berbentuk lingkaran"
                >
                    <div id="novaCropperViewport" class="nova-cropper-viewport nova-cropper-viewport--circle">
                        <img id="novaCropperImg" src="" alt="" class="nova-cropper-img" draggable="false" />
                        <div class="nova-cropper-mask" aria-hidden="true"></div>
                    </div>
                </div>

                <div class="text-muted fs-8" data-i18n="profile.cropper_hint">
                    Seret atau scroll untuk menggeser • Shift+scroll geser horizontal • Ctrl+scroll / cubit untuk zoom • Panah &amp; +/-
                </div>

                <div class="nova-cropper-live-row">
                    <div class="nova-cropper-live-preview">
                        <div id="novaCropperLiveThumb" class="nova-cropper-live-thumb nova-cropper-live-thumb--circle">
                            <img id="novaCropperLiveImg" src="" alt="Live preview" draggable="false" />
                        </div>
                        <span class="fs-8 fw-semibold text-muted" data-i18n="profile.cropper_preview_label">Pratinjau Hasil</span>
                    </div>
                </div>

                <div class="nova-media-controls">
                    <label class="nova-media-controls__label" for="novaCropperZoomRange">
                        <span data-i18n="profile.zoom_label">Zoom</span>
                        <span class="nova-media-controls__val" id="novaCropperZoomReadout">1.0x</span>
                    </label>
                    <input
                        type="range"
                        id="novaCropperZoomRange"
                        class="nova-zoom-slider"
                        min="1"
                        max="3"
                        step="0.05"
                        value="1"
                        aria-label="Zoom"
                    />
                    <button type="button" id="novaCropperResetBtn" class="btn btn-light btn-sm" data-i18n="profile.reset_short">
                        Reset
                    </button>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" id="novaCropperCancelBtn" class="btn btn-light" data-i18n="common.cancel">Batal</button>
                <button type="button" id="novaCropperSaveBtn" class="btn btn-primary" data-i18n="common.save">Simpan</button>
            </div>
        </div>
    </div>
</div>
