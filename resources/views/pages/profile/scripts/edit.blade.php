<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['profile-edit'] = function () {

    const formEl = document.getElementById('profileEditForm');
    if (!formEl || formEl.dataset.novaPageInit === 'true') return;
    formEl.dataset.novaPageInit = 'true';

    const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    const ALLOWED_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    function validateMediaFile(file, maxMb, errorEl) {
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const t = (key, params) => (window.NovaI18n ? window.NovaI18n.t(key, params) : key);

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

    const guard = window.NovaUI.initDirtyFormGuard('#profileEditForm', {
        cancelSelector: '[data-nova-cancel]',
        confirmSave: true,
        saveTitleKey: 'profile.save_confirm_title',
        saveDescriptionKey: 'profile.save_confirm_desc',
        saveConfirmTextKey: 'common.save',
    });

    const bannerPositioner = window.NovaUI.initMediaPositioner({
        stageEl: document.getElementById('bannerPreviewBox'),
        imgEl: bannerPreviewImg,
        posXInput: document.getElementById('bannerPosX'),
        posYInput: document.getElementById('bannerPosY'),
        zoomInput: document.getElementById('bannerZoom'),
        onChange: () => guard?.markDirty(),
    });

    const photoPositioner = window.NovaUI.initMediaPositioner({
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

    bannerInput?.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        if (!validateMediaFile(file, 8, bannerErrorMsg)) {
            this.value = '';
            return;
        }

        const objectUrl = URL.createObjectURL(file);
        window.NovaUI.openMediaCropper({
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

    bannerAdjustBtn?.addEventListener('click', () => {
        const src = bannerPreviewImg?.getAttribute('src');
        if (!src || bannerPreviewImg.classList.contains('d-none')) return;
        window.NovaUI.openMediaCropper({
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
    saveBannerPositionBtn?.addEventListener('click', () => {
        guard?.markDirty();
        if (typeof window.mandalaToast === 'function') {
            window.mandalaToast(window.NovaI18n?.t('profile.position_saved') || 'Posisi disimpan', 'success');
        }
    });

    resetBannerBtn?.addEventListener('click', () => {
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

    photoInput?.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        if (!validateMediaFile(file, 5, photoErrorMsg)) {
            this.value = '';
            return;
        }

        const objectUrl = URL.createObjectURL(file);
        window.NovaUI.openMediaCropper({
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

    photoAdjustBtn?.addEventListener('click', () => {
        const src = photoPreviewImg?.getAttribute('src');
        if (!src) return;
        window.NovaUI.openMediaCropper({
            mode: 'circle',
            src,
            initialState: photoPositioner?.getState(),
            onApply: (nextState) => {
                photoPositioner?.setState(nextState, { dirty: true });
            },
        });
    });

    resetPhotoBtn?.addEventListener('click', () => {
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
}
</script>
