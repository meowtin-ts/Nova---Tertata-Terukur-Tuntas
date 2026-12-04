@extends('layouts.app')

@section('action')
    <a href="{{ route('profile.index') }}" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2" data-nova-cancel>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
        </svg>
        <span data-i18n="profile.back_to_profile">Kembali ke Profil</span>
    </a>
@endsection

@section('content')
    @php
        $photoUrl = $user->photo
            ? url('/user-photo/' . basename($user->photo))
            : asset('media/avatars/blank.png');
        $defaultPhotoUrl = asset('media/avatars/blank.png');
        $bannerUrl = $user->banner
            ? url('/user-banner/' . basename($user->banner))
            : null;
    @endphp

    <form id="profileEditForm" action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="remove_banner" id="removeBannerInput" value="0">
        <input type="hidden" name="remove_photo" id="removePhotoInput" value="0">
        <input type="hidden" name="banner_pos_x" id="bannerPosX" value="{{ old('banner_pos_x', $user->banner_pos_x ?? 50) }}">
        <input type="hidden" name="banner_pos_y" id="bannerPosY" value="{{ old('banner_pos_y', $user->banner_pos_y ?? 50) }}">
        <input type="hidden" name="banner_zoom" id="bannerZoom" value="{{ old('banner_zoom', $user->banner_zoom ?? 1) }}">
        <input type="hidden" name="photo_pos_x" id="photoPosX" value="{{ old('photo_pos_x', $user->photo_pos_x ?? 50) }}">
        <input type="hidden" name="photo_pos_y" id="photoPosY" value="{{ old('photo_pos_y', $user->photo_pos_y ?? 50) }}">
        <input type="hidden" name="photo_zoom" id="photoZoom" value="{{ old('photo_zoom', $user->photo_zoom ?? 1) }}">

        {{-- BANNER & PHOTO (GIF SUPPORT) --}}
        <div class="card">
            <div class="card-header border-0 pt-6">
                <div>
                    <h3 class="nova-card-title mb-1" data-i18n="profile.banner_title">Banner Profil</h3>
                    <p class="text-muted fs-8 mb-0" data-i18n="profile.banner_sub">Unggah gambar atau GIF animasi untuk banner halaman profil</p>
                </div>
            </div>
            <div class="card-body pt-2">
                <div
                    class="nova-profile-banner-preview nova-media-stage mb-3"
                    id="bannerPreviewBox"
                    tabindex="0"
                    role="application"
                    aria-label="Atur posisi dan zoom banner profil"
                    data-i18n-aria="profile.position_aria_banner"
                >
                    @if ($bannerUrl)
                        <img src="{{ $bannerUrl }}" alt="Banner preview" id="bannerPreviewImg" class="nova-profile-banner__img" style="{{ $user->bannerStyle() }}" draggable="false" />
                    @else
                        <div class="nova-profile-banner__pattern" id="bannerDefaultPattern" aria-hidden="true"></div>
                        <img src="" alt="Banner preview" id="bannerPreviewImg" class="nova-profile-banner__img d-none" draggable="false" />
                    @endif
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="text-muted fs-8">
                        <span data-i18n="profile.allowed_formats">Format yang didukung: JPG, PNG, WEBP, GIF.</span>
                        <span class="ms-1" data-i18n="profile.max_size_banner">Ukuran maksimal banner: 8 MB.</span>
                        <div class="mt-1" data-i18n="profile.banner_hint">Geser gambar untuk mengatur posisi</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <label class="btn btn-primary btn-sm mb-0 cursor-pointer" for="bannerInput">
                            <span data-i18n="profile.banner_upload">Pilih Banner</span>
                            <input type="file" name="banner" id="bannerInput" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif" class="d-none" />
                        </label>
                        <button type="button" id="saveBannerPositionBtn" class="btn btn-success btn-sm" data-i18n="profile.save_position" @if (!$bannerUrl) disabled @endif>
                            Simpan Posisi
                        </button>
                        <button type="button" id="resetBannerBtn" class="btn btn-light btn-sm" data-i18n="profile.banner_reset">
                            Reset ke Default
                        </button>
                    </div>
                </div>
                <div id="bannerErrorMsg" class="text-danger fs-8 mt-2 d-none" role="alert"></div>
                @error('banner')
                    <div class="text-danger fs-8 mt-2" role="alert">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- AVATAR / GIF CARD --}}
        <div class="card">
            <div class="card-header border-0 pt-6">
                <div>
                    <h3 class="nova-card-title mb-1" data-i18n="profile.photo_title">Foto / GIF Profil</h3>
                    <p class="text-muted fs-8 mb-0" data-i18n="profile.photo_sub">Mendukung gambar statis maupun GIF animasi</p>
                </div>
            </div>
            <div class="card-body pt-2">
                <div class="d-flex flex-wrap align-items-center gap-4">
                    <div class="nova-profile-avatar-wrap">
                        <div
                            class="nova-profile-avatar-frame nova-media-stage"
                            id="photoPreviewBox"
                            tabindex="0"
                            role="application"
                            aria-label="Atur posisi dan zoom foto profil"
                            data-i18n-aria="profile.position_aria_photo"
                        >
                            <img src="{{ $photoUrl }}" data-default-src="{{ $defaultPhotoUrl }}" alt="{{ $user->name }}" id="photoPreviewImg" class="nova-profile-avatar" style="{{ $user->photoStyle() }}" draggable="false" />
                        </div>
                    </div>

                    <div class="flex-grow-1" style="min-width: 240px;">
                        <div class="text-muted fs-8 mb-3">
                            <div data-i18n="profile.allowed_formats">Format yang didukung: JPG, PNG, WEBP, GIF.</div>
                            <div data-i18n="profile.max_size_photo">Ukuran maksimal foto: 5 MB.</div>
                            <div class="mt-1" data-i18n="profile.circular_hint">Gunakan tombol Atur Posisi untuk zoom dan reposisi</div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <label class="btn btn-primary btn-sm mb-0 cursor-pointer" for="photoInput">
                                <span data-i18n="profile.photo_upload">Pilih Foto / GIF</span>
                                <input type="file" name="photo" id="photoInput" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif" class="d-none" />
                            </label>
                            <button type="button" id="photoAdjustBtn" class="btn btn-light btn-sm" data-i18n="profile.adjust_position">
                                Atur Posisi &amp; Zoom
                            </button>
                            <button type="button" id="resetPhotoBtn" class="btn btn-light btn-sm" data-i18n="profile.photo_reset">
                                Reset Foto Default
                            </button>
                        </div>
                        <div id="photoErrorMsg" class="text-danger fs-8 mt-2 d-none" role="alert"></div>
                        @error('photo')
                            <div class="text-danger fs-8 mt-2" role="alert">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- PERSONAL INFORMATION CARD --}}
        <div class="card">
            <div class="card-header border-0 pt-6">
                <div>
                    <h3 class="nova-card-title mb-1" data-i18n="profile.personal_info">Informasi Pribadi</h3>
                    <p class="text-muted fs-8 mb-0" data-i18n="profile.personal_info_sub">Perbarui detail profil Anda</p>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold required" for="profileName" data-i18n="profile.full_name">Nama Lengkap</label>
                        <input type="text" id="profileName" name="name"
                            class="form-control form-control-solid @error('name') is-invalid @enderror"
                            value="{{ old('name', $user->name) }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold required" for="profileEmail" data-i18n="profile.email">Alamat Email</label>
                        <input type="email" id="profileEmail" name="email"
                            class="form-control form-control-solid @error('email') is-invalid @enderror"
                            value="{{ old('email', $user->email) }}" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="profilePicUser" data-i18n="profile.pic_user">PIC User</label>
                        <input type="text" id="profilePicUser" name="pic_user"
                            class="form-control form-control-solid @error('pic_user') is-invalid @enderror"
                            value="{{ old('pic_user', $user->pic_user) }}">
                        @error('pic_user')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="profileRole" data-i18n="profile.role">Role</label>
                        <input type="text" id="profileRole" class="form-control form-control-solid view-field"
                            value="{{ ucfirst($user->role) }}" readonly>
                        <div class="form-text" data-i18n="profile.role_hint">Role tidak dapat diubah dari pengaturan profil</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- CHANGE PASSWORD CARD --}}
        <div class="card">
            <div class="card-header border-0 pt-6">
                <div>
                    <h3 class="nova-card-title mb-1" data-i18n="profile.change_password">Ubah Password</h3>
                    <p class="text-muted fs-8 mb-0" data-i18n="profile.change_password_sub">Kosongkan jika tidak ingin mengubah password</p>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="currentPassword" data-i18n="profile.current_password">Password Saat Ini</label>
                        <input type="password" name="current_password" id="currentPassword"
                            class="form-control form-control-solid @error('current_password') is-invalid @enderror">
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="newPassword" data-i18n="profile.new_password">Password Baru</label>
                        <input type="password" name="password" id="newPassword"
                            class="form-control form-control-solid @error('password') is-invalid @enderror">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="confirmPassword" data-i18n="profile.confirm_password">Konfirmasi Password Baru</label>
                        <input type="password" name="password_confirmation" id="confirmPassword"
                            class="form-control form-control-solid">
                    </div>
                </div>
            </div>
        </div>

        {{-- PLAYLIST MUSIK --}}
        <div class="card">
            <div class="card-header border-0 pt-6">
                <div>
                    <h3 class="nova-card-title mb-1" data-i18n="profile.playlist_title">Playlist Musik</h3>
                    <p class="text-muted fs-8 mb-0" data-i18n="profile.playlist_sub">Atur musik latar yang diputar di dashboard</p>
                </div>
            </div>
            <div class="card-body pt-2">
                <div class="mb-4">
                    <label class="btn btn-primary btn-sm mb-0 cursor-pointer" for="audioInput">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                        <span data-i18n="profile.upload_audio">Upload MP3</span>
                        <input type="file" id="audioInput" accept=".mp3,.wav,.ogg,.m4a,audio/mpeg,audio/wav,audio/ogg,audio/mp4" class="d-none" />
                    </label>
                    <span class="text-muted fs-8 ms-3" data-i18n="profile.max_size_audio">Maksimal 10 MB per file</span>
                </div>
                
                <div id="playlistContainer" class="nova-playlist">
                    <div class="text-muted text-center py-5" id="playlistEmpty" data-i18n="profile.playlist_empty">Belum ada lagu. Upload file MP3 untuk memulai.</div>
                    <ul id="playlistItems" class="list-unstyled mb-0 d-none"></ul>
                </div>
            </div>
        </div>

        {{-- ACTION BUTTONS --}}
        <div class="card">
            <div class="card-body d-flex justify-content-between align-items-center">
                <a href="{{ route('profile.index') }}" class="btn btn-light" data-nova-cancel data-i18n="common.cancel">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <span class="indicator-label" data-i18n="profile.save_changes">Simpan Perubahan</span>
                    <span class="indicator-progress d-none">
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        <span data-i18n="common.saving">Menyimpan...</span>
                    </span>
                </button>
            </div>
        </div>
    </form>
@endsection

@push('modals')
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
@endpush

@push('scripts')
<div class="d-none" data-nova-page="profile-edit"></div>
@if ($errors->any())
    <div class="d-none" data-nova-flash-toast data-type="error" data-message="{{ $errors->first() }}"></div>
@endif
<script>
    window.__novaPageHandlers = window.__novaPageHandlers || {};
    window.__novaPageHandlers['profile-edit'] = function() {
        const formEl = document.getElementById('profileEditForm');
        if (!formEl || formEl.dataset.novaPageInit === 'true') return;
        formEl.dataset.novaPageInit = 'true';

        const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        const ALLOWED_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        function validateMediaFile(file, maxMb, errorEl) {
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            const t = window.NovaI18n ? window.NovaI18n.t : (k, p) => k;

            if (!ALLOWED_TYPES.includes(file.type) && !ALLOWED_EXTS.includes(ext)) {
                errorEl.textContent = t('profile.err_invalid_type');
                errorEl.classList.remove('d-none');
                return false;
            }
            if (file.size > maxMb * 1024 * 1024) {
                errorEl.textContent = t('profile.err_too_large', { max: maxMb });
                errorEl.classList.remove('d-none');
                return false;
            }
            errorEl.classList.add('d-none');
            errorEl.textContent = '';
            return true;
        }

        const bannerInput = document.getElementById('bannerInput');
        const bannerPreviewBox = document.getElementById('bannerPreviewBox');
        const bannerPreviewImg = document.getElementById('bannerPreviewImg');
        const bannerDefaultPattern = document.getElementById('bannerDefaultPattern');
        const bannerErrorMsg = document.getElementById('bannerErrorMsg');
        const removeBannerInput = document.getElementById('removeBannerInput');
        const resetBannerBtn = document.getElementById('resetBannerBtn');
        const bannerAdjustBtn = document.getElementById('bannerAdjustBtn');

        const photoInput = document.getElementById('photoInput');
        const photoPreviewImg = document.getElementById('photoPreviewImg');
        const photoErrorMsg = document.getElementById('photoErrorMsg');
        const removePhotoInput = document.getElementById('removePhotoInput');
        const resetPhotoBtn = document.getElementById('resetPhotoBtn');
        const photoAdjustBtn = document.getElementById('photoAdjustBtn');

        const guard = NovaUI.initDirtyFormGuard('#profileEditForm', {
            cancelSelector: '[data-nova-cancel]',
            confirmSave: true,
            saveTitleKey: 'profile.save_confirm_title',
            saveDescriptionKey: 'profile.save_confirm_desc',
            saveConfirmTextKey: 'common.save'
        });

        const bannerPositioner = NovaUI.initMediaPositioner({
            stageEl: document.getElementById('bannerPreviewBox'),
            imgEl: bannerPreviewImg,
            posXInput: document.getElementById('bannerPosX'),
            posYInput: document.getElementById('bannerPosY'),
            zoomInput: document.getElementById('bannerZoom'),
            onChange: () => guard?.markDirty(),
        });

        const photoPositioner = NovaUI.initMediaPositioner({
            stageEl: document.getElementById('photoPreviewBox'),
            imgEl: photoPreviewImg,
            posXInput: document.getElementById('photoPosX'),
            posYInput: document.getElementById('photoPosY'),
            zoomInput: document.getElementById('photoZoom'),
            onChange: () => guard?.markDirty(),
        });

        const getBannerAspectRatio = () => {
            const rect = bannerPreviewBox?.getBoundingClientRect();
            if (rect && rect.width > 120 && rect.height > 40) {
                return Number((rect.width / rect.height).toFixed(2));
            }
            return 4.4;
        };

        const savedBannerSrc = bannerPreviewImg?.getAttribute('src') || '';
        const savedPhotoSrc = photoPreviewImg?.getAttribute('src') || '';
        let pendingBannerUrl = null;
        let pendingPhotoUrl = null;

        bannerInput?.addEventListener('change', function() {
            const file = this.files && this.files[0];
            if (!file) return;
            if (!validateMediaFile(file, 8, bannerErrorMsg)) {
                this.value = '';
                return;
            }

            const objectUrl = URL.createObjectURL(file);
            NovaUI.openMediaCropper({
                mode: 'banner',
                src: objectUrl,
                initialState: { x: 50, y: 50, zoom: 1 },
                aspectRatio: getBannerAspectRatio(),
                onApply: (nextState) => {
                    if (pendingBannerUrl) URL.revokeObjectURL(pendingBannerUrl);
                    pendingBannerUrl = objectUrl;
                    removeBannerInput.value = '0';
                    bannerPreviewImg.src = objectUrl;
                    bannerPreviewImg.classList.remove('d-none');
                    bannerDefaultPattern?.classList.add('d-none');
                    if (bannerAdjustBtn) bannerAdjustBtn.disabled = false;
                    bannerPositioner?.setState(nextState, { dirty: true });
                },
                onCancel: () => {
                    bannerInput.value = '';
                    URL.revokeObjectURL(objectUrl);
                    if (pendingBannerUrl) {
                        URL.revokeObjectURL(pendingBannerUrl);
                        pendingBannerUrl = null;
                        if (savedBannerSrc) {
                            bannerPreviewImg.src = savedBannerSrc;
                            bannerPreviewImg.classList.remove('d-none');
                            bannerDefaultPattern?.classList.add('d-none');
                            if (bannerAdjustBtn) bannerAdjustBtn.disabled = false;
                        } else {
                            bannerPreviewImg.removeAttribute('src');
                            bannerPreviewImg.classList.add('d-none');
                            bannerDefaultPattern?.classList.remove('d-none');
                            if (bannerAdjustBtn) bannerAdjustBtn.disabled = true;
                        }
                        bannerPositioner?.resetToCenter({ dirty: false });
                    }
                },
            });
        });

        bannerAdjustBtn?.addEventListener('click', function() {
            const src = bannerPreviewImg?.getAttribute('src');
            if (!src || bannerPreviewImg.classList.contains('d-none')) return;
            NovaUI.openMediaCropper({
                mode: 'banner',
                src,
                initialState: bannerPositioner?.getState(),
                aspectRatio: getBannerAspectRatio(),
                onApply: (nextState) => {
                    bannerPositioner?.setState(nextState, { dirty: true });
                },
            });
        });

        const saveBannerPositionBtn = document.getElementById('saveBannerPositionBtn');
        saveBannerPositionBtn?.addEventListener('click', function() {
            // Position already saved to hidden inputs via initMediaPositioner
            // Just mark form dirty and show feedback
            guard?.markDirty();
            if (typeof window.mandalaToast === 'function') {
                window.mandalaToast(NovaI18n.t('profile.position_saved') || 'Posisi disimpan', 'success');
            }
        });

        resetBannerBtn?.addEventListener('click', function() {
            if (bannerInput) bannerInput.value = '';
            if (pendingBannerUrl) {
                URL.revokeObjectURL(pendingBannerUrl);
                pendingBannerUrl = null;
            }
            removeBannerInput.value = '1';
            bannerErrorMsg?.classList.add('d-none');
            bannerPreviewImg.removeAttribute('src');
            bannerPreviewImg.classList.add('d-none');
            if (saveBannerPositionBtn) saveBannerPositionBtn.disabled = true;
            if (bannerDefaultPattern) {
                bannerDefaultPattern.classList.remove('d-none');
            } else {
                const pat = document.createElement('div');
                pat.id = 'bannerDefaultPattern';
                pat.className = 'nova-profile-banner__pattern';
                pat.setAttribute('aria-hidden', 'true');
                bannerPreviewBox?.appendChild(pat);
            }
            bannerPositioner?.resetToCenter({ dirty: true });
        });

        photoInput?.addEventListener('change', function() {
            const file = this.files && this.files[0];
            if (!file) return;
            if (!validateMediaFile(file, 5, photoErrorMsg)) {
                this.value = '';
                return;
            }

            const objectUrl = URL.createObjectURL(file);
            NovaUI.openMediaCropper({
                mode: 'circle',
                src: objectUrl,
                initialState: { x: 50, y: 50, zoom: 1 },
                onApply: (nextState) => {
                    if (pendingPhotoUrl) URL.revokeObjectURL(pendingPhotoUrl);
                    pendingPhotoUrl = objectUrl;
                    removePhotoInput.value = '0';
                    photoPreviewImg.src = objectUrl;
                    photoPositioner?.setState(nextState, { dirty: true });
                },
                onCancel: () => {
                    photoInput.value = '';
                    URL.revokeObjectURL(objectUrl);
                    if (pendingPhotoUrl) {
                        URL.revokeObjectURL(pendingPhotoUrl);
                        pendingPhotoUrl = null;
                        photoPreviewImg.src = savedPhotoSrc || photoPreviewImg.dataset.defaultSrc;
                        photoPositioner?.resetToCenter({ dirty: false });
                    }
                },
            });
        });

        photoAdjustBtn?.addEventListener('click', function() {
            const src = photoPreviewImg?.getAttribute('src');
            if (!src) return;
            NovaUI.openMediaCropper({
                mode: 'circle',
                src,
                initialState: photoPositioner?.getState(),
                onApply: (nextState) => {
                    photoPositioner?.setState(nextState, { dirty: true });
                },
            });
        });

        resetPhotoBtn?.addEventListener('click', function() {
            if (photoInput) photoInput.value = '';
            if (pendingPhotoUrl) {
                URL.revokeObjectURL(pendingPhotoUrl);
                pendingPhotoUrl = null;
            }
            removePhotoInput.value = '1';
            photoErrorMsg?.classList.add('d-none');
            photoPreviewImg.src = photoPreviewImg.dataset.defaultSrc;
            photoPositioner?.resetToCenter({ dirty: true });
        });
        
        // Playlist logic
        const audioInput = document.getElementById('audioInput');
        const playlistEmpty = document.getElementById('playlistEmpty');
        const playlistItems = document.getElementById('playlistItems');
        let tracks = [];
        
        function loadPlaylist() {
            fetch('{{ route("audio-tracks.index") }}')
                .then(r => r.json())
                .then(data => {
                    if (data.status && data.tracks.length > 0) {
                        tracks = data.tracks;
                        renderPlaylist();
                    }
                });
        }
        
        function renderPlaylist() {
            if (tracks.length === 0) {
                playlistEmpty.classList.remove('d-none');
                playlistItems.classList.add('d-none');
                return;
            }
            playlistEmpty.classList.add('d-none');
            playlistItems.classList.remove('d-none');
            playlistItems.innerHTML = tracks.map((t, idx) => `
                <li class="nova-playlist-item" draggable="true" data-id="${t.id}" data-order="${idx}">
                    <span class="nova-playlist-drag">⋮⋮</span>
                    <span class="nova-playlist-title">${t.title || 'Untitled'}</span>
                    ${t.artist ? `<span class="nova-playlist-artist">${t.artist}</span>` : ''}
                    <button type="button" class="nova-playlist-delete" data-id="${t.id}">×</button>
                </li>
            `).join('');
            
            initDragDrop();
        }
        
        function initDragDrop() {
            let draggedEl = null;
            playlistItems.querySelectorAll('.nova-playlist-item').forEach(item => {
                item.addEventListener('dragstart', (e) => {
                    draggedEl = item;
                    item.classList.add('dragging');
                });
                item.addEventListener('dragend', () => {
                    item.classList.remove('dragging');
                    draggedEl = null;
                });
                item.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    if (!draggedEl || draggedEl === item) return;
                    const rect = item.getBoundingClientRect();
                    const midY = rect.top + rect.height / 2;
                    if (e.clientY < midY) {
                        item.parentNode.insertBefore(draggedEl, item);
                    } else {
                        item.parentNode.insertBefore(draggedEl, item.nextSibling);
                    }
                });
                item.addEventListener('drop', (e) => {
                    e.preventDefault();
                    saveOrder();
                });
                
                item.querySelector('.nova-playlist-delete')?.addEventListener('click', () => {
                    if (confirm(NovaI18n.t('profile.playlist_delete_confirm'))) {
                        deleteTrack(item.dataset.id);
                    }
                });
            });
        }
        
        function saveOrder() {
            const ordered = Array.from(playlistItems.querySelectorAll('.nova-playlist-item')).map((el, idx) => ({
                id: parseInt(el.dataset.id),
                order: idx
            }));
            
            fetch('{{ route("audio-tracks.update-order") }}', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ tracks: ordered })
            }).then(r => r.json()).then(data => {
                if (data.status) {
                    tracks = ordered.map(o => tracks.find(t => t.id === o.id));
                    if (typeof window.mandalaToast === 'function') {
                        window.mandalaToast(NovaI18n.t('profile.playlist_order_saved'), 'success');
                    }
                }
            });
        }
        
        function deleteTrack(id) {
            fetch(`/audio-tracks/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
            }).then(r => r.json()).then(data => {
                if (data.status) {
                    tracks = tracks.filter(t => t.id != id);
                    renderPlaylist();
                } else if (typeof window.mandalaToast === 'function') {
                    window.mandalaToast(NovaI18n.t('profile.playlist_delete_error'), 'error');
                }
            });
        }
        
        audioInput?.addEventListener('change', function() {
            const file = this.files[0];
            if (!file) return;
            
            if (file.size > 10 * 1024 * 1024) {
                if (typeof window.mandalaToast === 'function') {
                    window.mandalaToast('File terlalu besar (max 10MB)', 'error');
                }
                this.value = '';
                return;
            }
            
            const formData = new FormData();
            formData.append('audio', file);
            formData.append('title', file.name.replace(/\.[^.]+$/, ''));
            
            if (typeof window.mandalaToast === 'function') {
                window.mandalaToast(NovaI18n.t('profile.playlist_uploading'), 'info');
            }
            
            fetch('{{ route("audio-tracks.store") }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: formData
            }).then(r => r.json()).then(data => {
                if (data.status && data.track) {
                    tracks.push(data.track);
                    renderPlaylist();
                    if (typeof window.mandalaToast === 'function') {
                        window.mandalaToast('Lagu berhasil ditambahkan', 'success');
                    }
                } else if (typeof window.mandalaToast === 'function') {
                    window.mandalaToast(NovaI18n.t('profile.playlist_upload_error'), 'error');
                }
                audioInput.value = '';
            }).catch(() => {
                if (typeof window.mandalaToast === 'function') {
                    window.mandalaToast(NovaI18n.t('profile.playlist_upload_error'), 'error');
                }
                audioInput.value = '';
            });
        });
        
        loadPlaylist();
    };
</script>
@endpush
