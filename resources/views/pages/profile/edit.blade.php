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
                    <span class="nova-media-hint {{ $bannerUrl ? '' : 'd-none' }}" id="bannerDragHint" data-i18n="profile.drag_hint">Seret gambar atau gunakan tombol panah</span>
                </div>

                <div class="nova-media-controls mb-4" id="bannerPositionControls">
                    <label class="nova-media-controls__label" for="bannerZoomRange">
                        <span data-i18n="profile.zoom_label">Zoom</span>
                        <span class="nova-media-controls__val" id="bannerZoomReadout">1.0x</span>
                    </label>
                    <input
                        type="range"
                        id="bannerZoomRange"
                        class="nova-zoom-slider"
                        min="1"
                        max="3"
                        step="0.05"
                        value="{{ old('banner_zoom', $user->banner_zoom ?? 1) }}"
                        aria-label="Zoom banner"
                    />
                    <button type="button" id="bannerResetPositionBtn" class="btn btn-light btn-sm" data-i18n="profile.reset_position">
                        Reset Posisi
                    </button>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="text-muted fs-8">
                        <span data-i18n="profile.allowed_formats">Format yang didukung: JPG, PNG, WEBP, GIF.</span>
                        <span class="ms-1" data-i18n="profile.max_size_banner">Ukuran maksimal banner: 8 MB.</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <label class="btn btn-primary btn-sm mb-0 cursor-pointer" for="bannerInput">
                            <span data-i18n="profile.banner_upload">Pilih Banner</span>
                            <input type="file" name="banner" id="bannerInput" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif" class="d-none" />
                        </label>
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
                            <div class="mt-1" id="photoDragHint" data-i18n="profile.drag_hint">Seret gambar atau gunakan tombol panah</div>
                        </div>

                        <div class="nova-media-controls mb-3" id="photoPositionControls">
                            <label class="nova-media-controls__label" for="photoZoomRange">
                                <span data-i18n="profile.zoom_label">Zoom</span>
                                <span class="nova-media-controls__val" id="photoZoomReadout">1.0x</span>
                            </label>
                            <input
                                type="range"
                                id="photoZoomRange"
                                class="nova-zoom-slider"
                                min="1"
                                max="3"
                                step="0.05"
                                value="{{ old('photo_zoom', $user->photo_zoom ?? 1) }}"
                                aria-label="Zoom foto"
                            />
                            <button type="button" id="photoResetPositionBtn" class="btn btn-light btn-sm" data-i18n="profile.reset_position">
                                Reset Posisi
                            </button>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <label class="btn btn-primary btn-sm mb-0 cursor-pointer" for="photoInput">
                                <span data-i18n="profile.photo_upload">Pilih Foto / GIF</span>
                                <input type="file" name="photo" id="photoInput" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif" class="d-none" />
                            </label>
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
        const bannerPreviewImg = document.getElementById('bannerPreviewImg');
        const bannerDefaultPattern = document.getElementById('bannerDefaultPattern');
        const bannerErrorMsg = document.getElementById('bannerErrorMsg');
        const removeBannerInput = document.getElementById('removeBannerInput');
        const resetBannerBtn = document.getElementById('resetBannerBtn');

        const photoInput = document.getElementById('photoInput');
        const photoPreviewImg = document.getElementById('photoPreviewImg');
        const photoErrorMsg = document.getElementById('photoErrorMsg');
        const removePhotoInput = document.getElementById('removePhotoInput');
        const resetPhotoBtn = document.getElementById('resetPhotoBtn');

        const t = window.NovaI18n ? window.NovaI18n.t : (k) => k;
        const guard = NovaUI.initDirtyFormGuard('#profileEditForm', {
            cancelSelector: '[data-nova-cancel]',
            confirmSave: true,
            saveTitle: t('profile.save_confirm_title'),
            saveDescription: t('profile.save_confirm_desc'),
            saveConfirmText: t('common.save')
        });

        const bannerPositioner = NovaUI.initMediaPositioner({
            stageEl: document.getElementById('bannerPreviewBox'),
            imgEl: bannerPreviewImg,
            posXInput: document.getElementById('bannerPosX'),
            posYInput: document.getElementById('bannerPosY'),
            zoomInput: document.getElementById('bannerZoom'),
            zoomRangeEl: document.getElementById('bannerZoomRange'),
            zoomReadoutEl: document.getElementById('bannerZoomReadout'),
            resetBtnEl: document.getElementById('bannerResetPositionBtn'),
            controlsEl: document.getElementById('bannerPositionControls'),
            hintEl: document.getElementById('bannerDragHint'),
            onChange: () => guard?.markDirty(),
        });

        const photoPositioner = NovaUI.initMediaPositioner({
            stageEl: document.getElementById('photoPreviewBox'),
            imgEl: photoPreviewImg,
            posXInput: document.getElementById('photoPosX'),
            posYInput: document.getElementById('photoPosY'),
            zoomInput: document.getElementById('photoZoom'),
            zoomRangeEl: document.getElementById('photoZoomRange'),
            zoomReadoutEl: document.getElementById('photoZoomReadout'),
            resetBtnEl: document.getElementById('photoResetPositionBtn'),
            controlsEl: document.getElementById('photoPositionControls'),
            hintEl: document.getElementById('photoDragHint'),
            onChange: () => guard?.markDirty(),
        });

        bannerInput?.addEventListener('change', function() {
            const file = this.files && this.files[0];
            if (!file) return;
            if (!validateMediaFile(file, 8, bannerErrorMsg)) {
                this.value = '';
                return;
            }
            removeBannerInput.value = '0';
            const objectUrl = URL.createObjectURL(file);
            bannerPreviewImg.src = objectUrl;
            bannerPreviewImg.classList.remove('d-none');
            bannerDefaultPattern?.classList.add('d-none');
            bannerPositioner?.resetToCenter({ dirty: true });
        });

        resetBannerBtn?.addEventListener('click', function() {
            if (bannerInput) bannerInput.value = '';
            removeBannerInput.value = '1';
            bannerErrorMsg?.classList.add('d-none');
            bannerPreviewImg.removeAttribute('src');
            bannerPreviewImg.classList.add('d-none');
            if (bannerDefaultPattern) {
                bannerDefaultPattern.classList.remove('d-none');
            } else {
                const pat = document.createElement('div');
                pat.id = 'bannerDefaultPattern';
                pat.className = 'nova-profile-banner__pattern';
                pat.setAttribute('aria-hidden', 'true');
                document.getElementById('bannerPreviewBox')?.appendChild(pat);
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
            removePhotoInput.value = '0';
            photoPreviewImg.src = URL.createObjectURL(file);
            photoPositioner?.resetToCenter({ dirty: true });
        });

        resetPhotoBtn?.addEventListener('click', function() {
            if (photoInput) photoInput.value = '';
            removePhotoInput.value = '1';
            photoErrorMsg?.classList.add('d-none');
            photoPreviewImg.src = photoPreviewImg.dataset.defaultSrc;
            photoPositioner?.resetToCenter({ dirty: true });
        });
    };
</script>
@endpush
