import { NovaI18n } from './i18n.js';
import { confirm } from './confirm-dialog.js';
import { escapeHtml } from './mom-detail.js';
import { registerI18nSyncHook } from './state.js';

/* =========================================================
   0.5 BACKGROUND MUSIC PLAYER (Global Singleton + Cross-Page Sync)
   ========================================================= */
export const NovaMusicPlayer = {
    audio: null,
    btn: null,
    playlist: [],
    trackIndex: 0,
    enabled: false,
    pendingGestureResume: false,
    gestureCleanupFn: null,
    hasRestoredInitialTime: false,
    pendingSeekTime: null,
    initialized: false,
    _playRequestId: 0,
    _isPlayPending: false,
    _handlingError: false,
    failedPaths: new Set(),

    getStorageBool(key, fallback = false) {
        try {
            const val = localStorage.getItem(key);
            if (val === null) return fallback;
            return val === 'true';
        } catch (_) {
            return fallback;
        }
    },

    getStorageNum(key, fallback = 0) {
        try {
            const n = parseFloat(localStorage.getItem(key));
            return Number.isFinite(n) ? n : fallback;
        } catch (_) {
            return fallback;
        }
    },

    getStorageStr(key, fallback = '') {
        try {
            return localStorage.getItem(key) ?? fallback;
        } catch (_) {
            return fallback;
        }
    },

    clearSavedTrackStorage() {
        try {
            localStorage.removeItem('nova_music_track_src');
            localStorage.removeItem('nova_music_time');
        } catch (_) {}
    },

    normalizeTrackPath(src) {
        if (!src) return '';
        try {
            return new URL(src, window.location.origin).pathname;
        } catch (_) {
            return String(src);
        }
    },

    isTrackInPlaylist(src, list = this.playlist) {
        if (!src || !Array.isArray(list) || list.length === 0) return false;
        const targetPath = this.normalizeTrackPath(src);
        return list.some((item) => this.normalizeTrackPath(item) === targetPath);
    },

    resolveTrackIndex(savedSrc, savedIdx) {
        if (savedSrc) {
            const exactIdx = this.playlist.indexOf(savedSrc);
            if (exactIdx >= 0) return exactIdx;
            const savedPath = this.normalizeTrackPath(savedSrc);
            const pathIdx = this.playlist.findIndex((item) => this.normalizeTrackPath(item) === savedPath);
            if (pathIdx >= 0) return pathIdx;
        }
        return savedIdx >= 0 && savedIdx < this.playlist.length ? savedIdx : 0;
    },

    findNextValidTrackIndex(startIndex = 0) {
        if (!Array.isArray(this.playlist) || this.playlist.length === 0) return -1;
        for (let offset = 0; offset < this.playlist.length; offset++) {
            const idx = (startIndex + offset) % this.playlist.length;
            const path = this.normalizeTrackPath(this.playlist[idx]);
            if (path && !this.failedPaths.has(path)) {
                return idx;
            }
        }
        return -1;
    },

    saveCurrentTimeOnly() {
        try {
            if (this.audio && this.hasRestoredInitialTime && this.pendingSeekTime === null && !this.audio.seeking) {
                localStorage.setItem('nova_music_time', String(this.audio.currentTime || 0));
            }
        } catch (_) {}
    },

    saveState({ saveTime = true } = {}) {
        try {
            localStorage.setItem('nova_music_enabled', this.enabled ? 'true' : 'false');
            localStorage.setItem('nova_music_track_index', String(this.trackIndex));
            if (this.playlist[this.trackIndex]) {
                localStorage.setItem('nova_music_track_src', this.playlist[this.trackIndex]);
            } else {
                localStorage.removeItem('nova_music_track_src');
            }
            if (this.audio) {
                localStorage.setItem('nova_music_volume', String(this.audio.volume));
                if (saveTime) {
                    this.saveCurrentTimeOnly();
                }
            }
        } catch (_) {}
    },

    clearPendingGestureResume() {
        this.pendingGestureResume = false;
        if (typeof this.gestureCleanupFn === 'function') {
            this.gestureCleanupFn();
            this.gestureCleanupFn = null;
        }
    },

    stopAndClearSource({ clearSavedTrack = false, disable = true } = {}) {
        this._playRequestId++;
        this._isPlayPending = false;
        this.clearPendingGestureResume();
        if (disable) {
            this.enabled = false;
        }
        if (this.audio) {
            this.audio.pause();
            if (this.audio.getAttribute('src')) {
                this.audio.removeAttribute('src');
                this.audio.load();
            }
        }
        if (clearSavedTrack) {
            this.clearSavedTrackStorage();
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
        }
        this.saveState({ saveTime: false });
        this.syncUI();
    },

    ensureSourceLoaded() {
        if (!this.audio || this.playlist.length === 0) return;
        const audio = this.audio;
        const targetSrc = this.playlist[this.trackIndex];
        if (!targetSrc) return;
        const currentPath = this.normalizeTrackPath(audio.getAttribute('src') || audio.currentSrc || audio.src);
        const targetPath = this.normalizeTrackPath(targetSrc);
        if (audio.preload === 'none') {
            audio.preload = 'metadata';
        }
        if (!currentPath || currentPath !== targetPath) {
            audio.src = targetSrc;
            audio.load();
        }
    },

    scheduleDeferredLoad(cb) {
        const runIdle = () => {
            if (typeof window.requestIdleCallback === 'function') {
                window.requestIdleCallback(() => cb(), { timeout: 500 });
            } else {
                setTimeout(cb, 60);
            }
        };

        if (document.readyState === 'complete') {
            runIdle();
        } else {
            window.addEventListener('load', runIdle, { once: true });
        }
    },

    isActuallyPlaying() {
        return Boolean(this.audio && !this.audio.paused && !this.audio.ended);
    },

    isTimeSeekable(audio, target) {
        if (!audio.seekable || audio.seekable.length === 0) return false;
        for (let i = 0; i < audio.seekable.length; i++) {
            if (target >= audio.seekable.start(i) && target <= audio.seekable.end(i) + 0.25) {
                return true;
            }
        }
        return false;
    },

    seekToSavedTime(audio, savedTime) {
        const wanted = this.pendingSeekTime !== null ? this.pendingSeekTime : savedTime;
        if (this.hasRestoredInitialTime && this.pendingSeekTime === null) return true;
        if (!Number.isFinite(wanted) || wanted <= 0) {
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
            return true;
        }
        if (!Number.isFinite(audio.duration) || audio.duration <= 0) {
            return false;
        }

        const target = Math.min(wanted, Math.max(0, audio.duration - 0.5));
        if (target <= 0) {
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
            return true;
        }

        if (Math.abs((audio.currentTime || 0) - target) <= 1.25 && !audio.seeking) {
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
            return true;
        }

        if (audio.seekable && audio.seekable.length > 0 && !this.isTimeSeekable(audio, target)) {
            return false;
        }

        try {
            audio.currentTime = target;
        } catch (_) {
            return false;
        }

        if (Math.abs((audio.currentTime || 0) - target) <= 1.5 && !audio.seeking) {
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
            return true;
        }

        return false;
    },

    playCurrentTrack({ savedTime = 0 } = {}) {
        if (!this.audio || this.playlist.length === 0) return;
        const audio = this.audio;
        const token = ++this._playRequestId;
        this._isPlayPending = true;

        this.ensureSourceLoaded();
        if (savedTime > 0) {
            this.pendingSeekTime = savedTime;
            this.hasRestoredInitialTime = false;
            this.seekToSavedTime(audio, savedTime);
        } else {
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
        }

        const playPromise = audio.play();
        if (playPromise && typeof playPromise.then === 'function') {
            playPromise
                .then(() => {
                    if (token !== this._playRequestId || !this.enabled) {
                        this._isPlayPending = false;
                        audio.pause();
                        this.syncUI();
                        return;
                    }
                    this._isPlayPending = false;
                    if (this.pendingSeekTime !== null) {
                        this.seekToSavedTime(audio, this.pendingSeekTime);
                    }
                    this.saveState({ saveTime: true });
                    this.syncUI();
                })
                .catch((err) => {
                    this._isPlayPending = false;
                    if (token !== this._playRequestId || !this.enabled) {
                        this.syncUI();
                        return;
                    }
                    if (audio.error || err?.name === 'NotSupportedError') {
                        this.handleAudioError();
                        return;
                    }
                    this.armFirstInteractionResume();
                    this.syncUI();
                });
        } else {
            this._isPlayPending = false;
        }
    },

    handleAudioError() {
        if (this._handlingError || !this.audio) return;
        const rawSrc = this.audio.getAttribute('src') || this.audio.currentSrc || '';
        if (!rawSrc) return;

        this._handlingError = true;
        try {
            const failedPath = this.normalizeTrackPath(rawSrc);
            if (failedPath) {
                this.failedPaths.add(failedPath);
            }

            this.clearSavedTrackStorage();
            this.audio.pause();
            this.audio.removeAttribute('src');
            this.audio.load();
            this._isPlayPending = false;

            const nextIdx = this.findNextValidTrackIndex(this.trackIndex + 1);
            if (nextIdx >= 0 && this.enabled) {
                this.trackIndex = nextIdx;
                this.pendingSeekTime = null;
                this.hasRestoredInitialTime = true;
                this.saveState({ saveTime: false });
                this.playCurrentTrack({ savedTime: 0 });
                return;
            }

            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            window.mandalaToast?.(
                NovaI18n.t('header.music_track_unavailable') || 'Lagu tidak tersedia atau telah dihapus.',
                'warning'
            );
        } finally {
            this._handlingError = false;
        }
    },

    applySavedStateFromStorage({ autoplayIfEnabled = true } = {}) {
        if (!this.audio) return;
        if (this.playlist.length === 0) {
            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            return;
        }
        const audio = this.audio;

        this.enabled = this.getStorageBool('nova_music_enabled', false);
        const savedSrc = this.getStorageStr('nova_music_track_src', '');
        const savedIdx = Math.floor(this.getStorageNum('nova_music_track_index', 0));
        const savedTrackStillExists = savedSrc ? this.isTrackInPlaylist(savedSrc) : false;

        if (savedSrc && !savedTrackStillExists) {
            this.clearSavedTrackStorage();
        }

        this.trackIndex = savedTrackStillExists ? this.resolveTrackIndex(savedSrc, savedIdx) : this.resolveTrackIndex('', savedIdx);

        const savedTime = savedTrackStillExists ? Math.max(0, this.getStorageNum('nova_music_time', 0)) : 0;
        const savedVol = Math.min(1, Math.max(0, this.getStorageNum('nova_music_volume', 0.45)));

        this.pendingSeekTime = savedTime > 0 ? savedTime : null;
        this.hasRestoredInitialTime = savedTime <= 0;
        audio.volume = savedVol;

        if (!this.enabled) {
            this.syncUI();
            return;
        }

        this.ensureSourceLoaded();

        const attemptSeekAndPlay = () => {
            if (!this.enabled) {
                this.syncUI();
                return;
            }
            if (this.pendingSeekTime !== null) {
                this.seekToSavedTime(audio, this.pendingSeekTime);
            }
            if (!autoplayIfEnabled) {
                this.syncUI();
                return;
            }
            if (!audio.paused && !audio.ended) {
                this.syncUI();
                return;
            }
            this.playCurrentTrack({ savedTime: this.pendingSeekTime || 0 });
        };

        if (audio.readyState >= 1) {
            attemptSeekAndPlay();
        } else {
            audio.addEventListener('loadedmetadata', attemptSeekAndPlay, { once: true });
        }

        this.syncUI();
    },

    bindGlobalToggleOnce() {
        if (document.documentElement.dataset.novaMusicDocBound === 'true') return;
        document.documentElement.dataset.novaMusicDocBound = 'true';

        document.addEventListener('click', (e) => {
            const btn = e.target?.closest?.('#novaMusicToggle');
            if (!btn || btn.disabled) return;
            e.preventDefault();
            this.btn = btn;
            this.toggle();
        });
    },

    ensureSingleAudioElement() {
        const audioEls = Array.from(document.querySelectorAll('#novaGlobalAudio'));
        let primary = window.__novaMusicAudio && document.body.contains(window.__novaMusicAudio)
            ? window.__novaMusicAudio
            : audioEls[0] || null;

        audioEls.forEach((el) => {
            if (el !== primary) {
                el.pause();
                el.removeAttribute('src');
                el.remove();
            }
        });

        return primary;
    },

    setPlaylist(urls) {
        const nextList = Array.isArray(urls) ? urls.filter(Boolean) : [];
        const previousSrc = this.audio?.getAttribute('src') || this.audio?.currentSrc || '';
        const wasPlaying = this.isActuallyPlaying();

        this.playlist = nextList;
        this.failedPaths.clear();

        if (this.btn) {
            this.btn.dataset.playlist = JSON.stringify(nextList);
            this.btn.disabled = nextList.length === 0;
        }

        const savedSrc = this.getStorageStr('nova_music_track_src', '');
        if (savedSrc && !this.isTrackInPlaylist(savedSrc, nextList)) {
            this.clearSavedTrackStorage();
        }

        if (nextList.length === 0) {
            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            try {
                localStorage.setItem('nova_music_playlist_sync', String(Date.now()));
            } catch (_) {}
            return;
        }

        if (previousSrc && !this.isTrackInPlaylist(previousSrc, nextList)) {
            this.trackIndex = 0;
            this.clearSavedTrackStorage();
            if (wasPlaying || this.enabled) {
                this.audio?.pause();
                this.audio?.removeAttribute('src');
                this.audio?.load();
                this.playCurrentTrack({ savedTime: 0 });
            } else {
                this.stopAndClearSource({ clearSavedTrack: true, disable: false });
            }
        } else if (this.trackIndex >= nextList.length) {
            this.trackIndex = 0;
        }

        try {
            localStorage.setItem('nova_music_playlist_sync', String(Date.now()));
        } catch (_) {}
        this.syncUI();
    },

    tryResumeIfEnabled() {
        if (!this.audio || this.playlist.length === 0) return;
        this.enabled = this.getStorageBool('nova_music_enabled', false);
        if (!this.enabled) {
            this.syncUI();
            return;
        }
        if (this.isActuallyPlaying() || this.pendingGestureResume) {
            this.syncUI();
            return;
        }
        this._resumedBySplash = true;
        this.applySavedStateFromStorage({ autoplayIfEnabled: true });
    },

    init() {
        this.btn = document.getElementById('novaMusicToggle');
        const audio = this.ensureSingleAudioElement();
        if (!this.btn || !audio) return;

        this.audio = audio;
        window.__novaMusicAudio = audio;
        this.bindGlobalToggleOnce();

        let parsed = [];
        try {
            const raw = JSON.parse(this.btn.dataset.playlist || '[]');
            if (Array.isArray(raw)) {
                parsed = raw.filter(Boolean);
            }
        } catch (_) {}

        this.playlist = parsed;
        this.btn.disabled = this.playlist.length === 0;

        // Clear stale localStorage track or stop active audio if its track was deleted
        const savedSrc = this.getStorageStr('nova_music_track_src', '');
        if (savedSrc && !this.isTrackInPlaylist(savedSrc)) {
            this.clearSavedTrackStorage();
        }

        const currentAudioSrc = audio.getAttribute('src') || audio.currentSrc || '';
        if (currentAudioSrc && !this.isTrackInPlaylist(currentAudioSrc)) {
            this.stopAndClearSource({
                clearSavedTrack: true,
                disable: this.playlist.length === 0,
            });
        }

        if (this.playlist.length === 0) {
            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            return;
        }

        if (this.initialized && audio.dataset.novaAudioInit === 'true') {
            this.syncUI();
            return;
        }

        this.initialized = true;
        audio.dataset.novaAudioInit = 'true';
        audio.preload = 'none';

        const tryPendingSeek = () => {
            if (this.pendingSeekTime !== null) {
                this.seekToSavedTime(audio, this.pendingSeekTime);
            }
        };

        audio.addEventListener('loadedmetadata', tryPendingSeek);
        audio.addEventListener('canplay', tryPendingSeek);
        audio.addEventListener('canplaythrough', tryPendingSeek);
        audio.addEventListener('progress', tryPendingSeek);

        audio.addEventListener('seeked', () => {
            if (this.pendingSeekTime !== null && Number.isFinite(audio.duration) && audio.duration > 0) {
                const target = Math.min(this.pendingSeekTime, Math.max(0, audio.duration - 0.5));
                if (Math.abs((audio.currentTime || 0) - target) <= 1.5) {
                    this.pendingSeekTime = null;
                    this.hasRestoredInitialTime = true;
                }
            }
        });

        audio.addEventListener('play', () => this.syncUI());
        audio.addEventListener('playing', () => {
            this._isPlayPending = false;
            tryPendingSeek();
            this.syncUI();
        });
        audio.addEventListener('pause', () => {
            this._isPlayPending = false;
            this.saveState({ saveTime: true });
            this.syncUI();
        });
        audio.addEventListener('emptied', () => this.syncUI());
        audio.addEventListener('error', () => this.handleAudioError());
        audio.addEventListener('volumechange', () => this.saveState({ saveTime: false }));

        audio.addEventListener('ended', () => {
            if (this.playlist.length === 0) {
                this.stopAndClearSource({ clearSavedTrack: true, disable: true });
                return;
            }
            const nextIdx = this.findNextValidTrackIndex(this.trackIndex + 1);
            if (nextIdx < 0) {
                this.stopAndClearSource({ clearSavedTrack: true, disable: true });
                return;
            }
            this.trackIndex = nextIdx;
            this.pendingSeekTime = null;
            this.hasRestoredInitialTime = true;
            audio.preload = 'metadata';
            audio.src = this.playlist[this.trackIndex];
            audio.currentTime = 0;
            this.saveState({ saveTime: true });
            if (this.enabled) {
                this.playCurrentTrack({ savedTime: 0 });
            }
            this.syncUI();
        });

        // Persist currentTime periodically (~2.5s) instead of on every 250ms timeupdate tick
        let lastSave = 0;
        audio.addEventListener('timeupdate', () => {
            if (this.pendingSeekTime !== null || !this.hasRestoredInitialTime || audio.seeking) return;
            const now = Date.now();
            if (now - lastSave >= 2500) {
                lastSave = now;
                this.saveCurrentTimeOnly();
            }
        });

        const persistOnLeave = () => {
            if (!this.enabled && audio.paused && !audio.currentSrc) return;
            const canSaveTime =
                this.hasRestoredInitialTime &&
                this.pendingSeekTime === null &&
                !audio.seeking &&
                (!audio.paused || (audio.currentTime || 0) > 0);
            this.saveState({ saveTime: canSaveTime });
        };
        window.addEventListener('pagehide', persistOnLeave);
        window.addEventListener('beforeunload', persistOnLeave);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                persistOnLeave();
            }
        });

        // Handle browser Back/Forward bfcache restoration without reloading DOM
        window.addEventListener('pageshow', (e) => {
            if (e.persisted) {
                this.applySavedStateFromStorage({ autoplayIfEnabled: true });
            }
        });

        window.addEventListener('storage', (e) => {
            if (e.key === 'nova_music_enabled') {
                const remoteEnabled = e.newValue === 'true';
                if (!remoteEnabled) {
                    this._playRequestId++;
                    this._isPlayPending = false;
                    this.clearPendingGestureResume();
                    this.enabled = false;
                    audio.pause();
                } else {
                    this.enabled = true;
                    if (this.playlist.length > 0 && audio.paused) {
                        this.applySavedStateFromStorage({ autoplayIfEnabled: true });
                    }
                }
                this.syncUI();
            } else if (e.key === 'nova_music_track_src') {
                if (!e.newValue) {
                    this.clearSavedTrackStorage();
                    if (this.isActuallyPlaying()) {
                        audio.pause();
                        audio.removeAttribute('src');
                        audio.load();
                    }
                    this.trackIndex = 0;
                } else if (this.isTrackInPlaylist(e.newValue)) {
                    const nextIdx = this.resolveTrackIndex(e.newValue, 0);
                    if (nextIdx !== this.trackIndex) {
                        this.trackIndex = nextIdx;
                        if (this.enabled && !audio.paused) {
                            this.playCurrentTrack({ savedTime: 0 });
                        }
                    }
                }
                this.syncUI();
            } else if (e.key === 'nova_music_volume' && e.newValue !== null) {
                const vol = parseFloat(e.newValue);
                if (Number.isFinite(vol) && Math.abs(audio.volume - vol) > 0.01) {
                    audio.volume = Math.min(1, Math.max(0, vol));
                }
            }
        });

        this.enabled = this.getStorageBool('nova_music_enabled', false);
        this.syncUI();

        if (this.enabled && !this.isActuallyPlaying()) {
            this.scheduleDeferredLoad(() => {
                if (!this._resumedBySplash && !this.isActuallyPlaying() && !this.pendingGestureResume) {
                    this.applySavedStateFromStorage({ autoplayIfEnabled: true });
                }
            });
        }
    },

    armFirstInteractionResume() {
        if (this.pendingGestureResume || !this.enabled) return;
        this.pendingGestureResume = true;

        const resume = (e) => {
            if (e?.target?.closest?.('#novaMusicToggle')) {
                this.clearPendingGestureResume();
                return;
            }
            this.clearPendingGestureResume();
            if (!this.enabled || !this.audio || this.playlist.length === 0) return;

            const savedTime = Math.max(0, this.getStorageNum('nova_music_time', 0));
            this.playCurrentTrack({ savedTime });
        };

        this.gestureCleanupFn = () => {
            document.removeEventListener('pointerdown', resume, true);
            document.removeEventListener('keydown', resume, true);
            document.removeEventListener('touchstart', resume, true);
        };

        document.addEventListener('pointerdown', resume, true);
        document.addEventListener('keydown', resume, true);
        document.addEventListener('touchstart', resume, true);
    },

    toggle() {
        if (!this.audio) return;
        if (this.playlist.length === 0) {
            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            window.mandalaToast?.(
                NovaI18n.t('header.music_track_unavailable') || 'Lagu tidak tersedia atau telah dihapus.',
                'warning'
            );
            return;
        }

        if (this.isActuallyPlaying() || this._isPlayPending) {
            this._playRequestId++;
            this._isPlayPending = false;
            this.enabled = false;
            this.clearPendingGestureResume();
            this.audio.pause();
            this.saveState({ saveTime: true });
            this.syncUI();
            return;
        }

        this.enabled = true;
        this.clearPendingGestureResume();
        const savedSrc = this.getStorageStr('nova_music_track_src', '');
        const savedIdx = Math.floor(this.getStorageNum('nova_music_track_index', 0));
        const savedExists = savedSrc ? this.isTrackInPlaylist(savedSrc) : false;
        if (savedSrc && !savedExists) {
            this.clearSavedTrackStorage();
        }
        const preferredIdx = savedExists ? this.resolveTrackIndex(savedSrc, savedIdx) : 0;
        const validIdx = this.findNextValidTrackIndex(preferredIdx);
        if (validIdx < 0) {
            this.stopAndClearSource({ clearSavedTrack: true, disable: true });
            window.mandalaToast?.(
                NovaI18n.t('header.music_track_unavailable') || 'Lagu tidak tersedia atau telah dihapus.',
                'warning'
            );
            return;
        }

        this.trackIndex = validIdx;
        const savedVol = Math.min(1, Math.max(0, this.getStorageNum('nova_music_volume', 0.45)));
        this.audio.volume = savedVol;
        const savedTime = savedExists ? Math.max(0, this.getStorageNum('nova_music_time', 0)) : 0;

        this.saveState({ saveTime: false });
        this.playCurrentTrack({ savedTime });
        this.syncUI();
    },

    syncUI() {
        const btn = this.btn || document.getElementById('novaMusicToggle');
        if (!btn) return;
        this.btn = btn;
        const isPlaying = this.isActuallyPlaying();
        btn.classList.toggle('is-playing', isPlaying);
        btn.setAttribute('aria-pressed', isPlaying ? 'true' : 'false');
        const label = NovaI18n.t(isPlaying ? 'header.music_on' : 'header.music_off');
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);

        const offIcon = btn.querySelector('.nova-music-icon--off');
        const onIcon = btn.querySelector('.nova-music-icon--on');
        if (offIcon) offIcon.classList.toggle('d-none', isPlaying);
        if (onIcon) onIcon.classList.toggle('d-none', !isPlaying);
    },
};

export function initMusicDndPanel(rootEl) {
    if (!rootEl || rootEl.dataset.novaMusicDndInit === 'true') return;
    rootEl.dataset.novaMusicDndInit = 'true';

    const input = rootEl.querySelector('[data-music-input]');
    const dropzone = rootEl.querySelector('[data-music-dropzone]');
    const dropzoneLabel = rootEl.querySelector('[data-music-dropzone-label]');
    const container = rootEl.querySelector('[data-music-container]');
    const list = rootEl.querySelector('[data-music-list]');
    const empty = rootEl.querySelector('[data-music-empty]');

    const indexUrl = rootEl.dataset.indexUrl || '/audio-tracks';
    const storeUrl = rootEl.dataset.storeUrl || '/audio-tracks';
    const uploadUrl = rootEl.dataset.uploadUrl || `${storeUrl.replace(/\/$/, '')}/upload-url`;
    const finalizeUrl = rootEl.dataset.finalizeUrl || `${storeUrl.replace(/\/$/, '')}/finalize`;
    const orderUrl = rootEl.dataset.orderUrl || '/audio-tracks/order';
    const baseUrl = (rootEl.dataset.baseUrl || '/audio-tracks').replace(/\/$/, '');

    const ALLOWED_EXTS = new Set(['mp3', 'wav', 'ogg', 'm4a']);
    const MAX_BYTES = 10 * 1024 * 1024;
    let draggedItem = null;
    let isUploading = false;

    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const toast = (msg, type = 'success') => {
        if (typeof window.mandalaToast === 'function') {
            window.mandalaToast(msg, type);
        }
    };

    const isFileDrag = (e) => {
        if (draggedItem) return false;
        const types = Array.from(e.dataTransfer?.types || []);
        return types.includes('Files');
    };

    const syncHeaderMusicPlaylist = (urls) => {
        if (window.NovaMusicPlayer && typeof window.NovaMusicPlayer.setPlaylist === 'function') {
            window.NovaMusicPlayer.setPlaylist(urls);
            return;
        }
        const musicBtn = document.getElementById('novaMusicToggle');
        if (musicBtn) {
            musicBtn.dataset.playlist = JSON.stringify(urls);
            musicBtn.disabled = urls.length === 0;
        }
    };

    const renderTracks = (tracks) => {
        const urls = tracks.map((t) => t.url).filter(Boolean);
        syncHeaderMusicPlaylist(urls);

        if (tracks.length === 0) {
            empty?.classList.remove('d-none');
            list?.classList.add('d-none');
            if (list) list.innerHTML = '';
            return;
        }

        empty?.classList.add('d-none');
        list?.classList.remove('d-none');
        if (list) {
            list.innerHTML = tracks.map((t, idx) => `
                <li class="nova-playlist-item" draggable="true" data-id="${t.id}" data-order="${idx}" data-url="${escapeHtml(t.url || '')}">
                    <span class="nova-playlist-drag" aria-hidden="true">⋮⋮</span>
                    <span class="nova-playlist-title text-truncate">${escapeHtml(t.title || 'Untitled')}</span>
                    <button type="button" class="btn btn-sm btn-light me-2 btn-rename-track" data-id="${t.id}" data-title="${escapeHtml(t.title || '')}" data-i18n="common.edit">Edit</button>
                    <button type="button" class="nova-playlist-delete" data-id="${t.id}" aria-label="Hapus lagu">×</button>
                </li>
            `).join('');
            NovaI18n.apply(list);
        }
    };

    const refreshPlaylist = () => {
        return fetch(indexUrl, { headers: { Accept: 'application/json' } })
            .then((r) => r.json())
            .then((res) => {
                renderTracks(res.tracks || []);
            })
            .catch(() => {});
    };

    const saveOrder = () => {
        if (!list) return;
        const items = Array.from(list.querySelectorAll('.nova-playlist-item'));
        const ordered = items.map((el, idx) => {
            el.dataset.order = String(idx);
            return {
                id: parseInt(el.dataset.id, 10),
                order: idx,
            };
        });

        fetch(orderUrl, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf(),
            },
            body: JSON.stringify({ tracks: ordered }),
        })
            .then((r) => r.json())
            .then((res) => {
                if (res.status) {
                    const urls = items.map((el) => el.dataset.url).filter(Boolean);
                    if (urls.length > 0) syncHeaderMusicPlaylist(urls);
                    toast(NovaI18n.t('profile.playlist_order_saved') || 'Urutan playlist disimpan.', 'success');
                } else {
                    toast('Gagal menyimpan urutan playlist', 'error');
                }
            })
            .catch(() => toast('Gagal menyimpan urutan playlist', 'error'));
    };

    const isValidAudioFile = (file) => {
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const mimeOk = typeof file.type === 'string' && file.type.startsWith('audio/');
        return ALLOWED_EXTS.has(ext) || mimeOk;
    };

    const parseJsonSafe = async (resp) => {
        try {
            return await resp.json();
        } catch (_) {
            return {};
        }
    };

    const firstError = (res) => {
        if (!res || typeof res !== 'object') return '';
        const errors = res.errors || {};
        for (const key of ['audio', 'filename', 'size', 'token', 'title']) {
            if (Array.isArray(errors[key]) && errors[key][0]) return errors[key][0];
        }
        const first = Object.values(errors).flat().find(Boolean);
        if (first) return first;
        return typeof res.message === 'string' ? res.message : '';
    };

    const uploadViaMultipart = async (file, title) => {
        const fd = new FormData();
        fd.append('audio', file);
        fd.append('title', title);

        const resp = await fetch(storeUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
            body: fd,
        });
        const res = await parseJsonSafe(resp);

        return resp.ok && res.status
            ? { ok: true }
            : { ok: false, error: firstError(res) };
    };

    const uploadFile = async (file, title) => {
        const prepResp = await fetch(uploadUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf(),
            },
            body: JSON.stringify({ filename: file.name, size: file.size, title }),
        });
        const prep = await parseJsonSafe(prepResp);

        if (!prepResp.ok || !prep.status) {
            return { ok: false, error: firstError(prep) };
        }

        // Disk lokal (dev tanpa Supabase): tetap pakai multipart biasa.
        if (!prep.direct_upload) {
            return uploadViaMultipart(file, title);
        }

        // Unggah langsung ke Supabase Storage agar tidak melewati batas body Vercel (4.5 MB).
        const putHeaders = prep.headers && typeof prep.headers === 'object'
            ? prep.headers
            : { 'Content-Type': file.type || 'audio/mpeg' };

        const putResp = await fetch(prep.upload_url, {
            method: 'PUT',
            headers: putHeaders,
            body: file,
        });

        if (!putResp.ok) {
            return { ok: false, error: NovaI18n.t('profile.playlist_upload_error') || 'Gagal mengupload lagu' };
        }

        const finResp = await fetch(finalizeUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf(),
            },
            body: JSON.stringify({ token: prep.token, title }),
        });
        const fin = await parseJsonSafe(finResp);

        return finResp.ok && fin.status
            ? { ok: true }
            : { ok: false, error: firstError(fin) };
    };

    const uploadFiles = async (rawFiles) => {
        if (isUploading) return;
        const files = Array.from(rawFiles || []);
        if (files.length === 0) return;

        const validFiles = [];
        for (const file of files) {
            if (!isValidAudioFile(file)) {
                toast(NovaI18n.t('profile.dropzone_invalid_type') || `Format file "${file.name}" tidak didukung (gunakan MP3, WAV, OGG, M4A).`, 'error');
                continue;
            }
            if (file.size > MAX_BYTES) {
                toast(NovaI18n.t('profile.dropzone_too_large') || `File "${file.name}" terlalu besar (maksimal 10 MB).`, 'error');
                continue;
            }
            validFiles.push(file);
        }

        if (validFiles.length === 0) {
            if (input) input.value = '';
            return;
        }

        isUploading = true;
        dropzone?.classList.add('is-uploading');

        let uploadedCount = 0;
        let lastError = '';

        try {
            for (let i = 0; i < validFiles.length; i++) {
                const file = validFiles[i];
                if (dropzoneLabel) {
                    const uploadingPrefix = NovaI18n.t('profile.playlist_uploading') || 'Mengupload...';
                    dropzoneLabel.textContent = validFiles.length > 1
                        ? `${uploadingPrefix} (${i + 1}/${validFiles.length})`
                        : uploadingPrefix;
                }

                try {
                    const result = await uploadFile(file, file.name.replace(/\.[^.]+$/, ''));
                    if (result.ok) {
                        uploadedCount++;
                    } else {
                        lastError = result.error || NovaI18n.t('profile.playlist_upload_error') || 'Gagal mengupload lagu';
                    }
                } catch (_) {
                    lastError = NovaI18n.t('profile.playlist_upload_error') || 'Gagal mengupload lagu';
                }
            }

            if (uploadedCount > 0) {
                await refreshPlaylist();
                const msg = uploadedCount === 1
                    ? (NovaI18n.t('profile.playlist_added') || 'Lagu ditambahkan')
                    : `${uploadedCount} ${NovaI18n.t('profile.playlist_added_many') || 'lagu ditambahkan'}`;
                toast(msg, 'success');
            }
            if (lastError && uploadedCount < validFiles.length) {
                toast(lastError, 'error');
            }
        } finally {
            isUploading = false;
            dropzone?.classList.remove('is-uploading');
            if (dropzoneLabel) {
                dropzoneLabel.textContent = NovaI18n.t('profile.dropzone_title') || 'Seret & lepas file musik di sini, atau klik untuk memilih';
            }
            if (input) input.value = '';
        }
    };

    // Click / keyboard open file picker on dropzone
    dropzone?.addEventListener('click', () => input?.click());
    dropzone?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            input?.click();
        }
    });

    input?.addEventListener('change', function () {
        if (this.files?.length) {
            uploadFiles(this.files);
        }
    });

    // Drag & Drop files onto dropzone
    dropzone?.addEventListener('dragenter', (e) => {
        if (!isFileDrag(e)) return;
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.add('is-dragover');
    });

    dropzone?.addEventListener('dragover', (e) => {
        if (!isFileDrag(e)) return;
        e.preventDefault();
        e.stopPropagation();
        if (e.dataTransfer) e.dataTransfer.dropEffect = 'copy';
        dropzone.classList.add('is-dragover');
    });

    dropzone?.addEventListener('dragleave', (e) => {
        if (!dropzone.contains(e.relatedTarget)) {
            dropzone.classList.remove('is-dragover');
        }
    });

    dropzone?.addEventListener('drop', (e) => {
        if (!isFileDrag(e)) return;
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.remove('is-dragover');
        if (e.dataTransfer?.files?.length) {
            uploadFiles(e.dataTransfer.files);
        }
    });

    // Also allow dropping audio files directly onto the playlist container
    container?.addEventListener('dragover', (e) => {
        if (!isFileDrag(e)) return;
        e.preventDefault();
        container.classList.add('is-file-dragover');
    });

    container?.addEventListener('dragleave', (e) => {
        if (!container.contains(e.relatedTarget)) {
            container.classList.remove('is-file-dragover');
        }
    });

    container?.addEventListener('drop', (e) => {
        container.classList.remove('is-file-dragover');
        if (!draggedItem && e.dataTransfer?.files?.length) {
            e.preventDefault();
            e.stopPropagation();
            uploadFiles(e.dataTransfer.files);
        }
    });

    // Drag & Drop playlist reordering
    list?.addEventListener('dragstart', (e) => {
        const item = e.target.closest('.nova-playlist-item');
        if (!item) return;
        draggedItem = item;
        item.classList.add('dragging');
        if (e.dataTransfer) {
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', item.dataset.id || '');
        }
    });

    list?.addEventListener('dragend', () => {
        draggedItem?.classList.remove('dragging');
        draggedItem = null;
    });

    list?.addEventListener('dragover', (e) => {
        if (!draggedItem) return;
        e.preventDefault();
        const target = e.target.closest('.nova-playlist-item');
        if (!target || draggedItem === target) return;
        const rect = target.getBoundingClientRect();
        const midY = rect.top + rect.height / 2;
        if (e.clientY < midY) {
            list.insertBefore(draggedItem, target);
        } else {
            list.insertBefore(draggedItem, target.nextSibling);
        }
    });

    list?.addEventListener('drop', (e) => {
        if (!draggedItem) return;
        e.preventDefault();
        draggedItem.classList.remove('dragging');
        draggedItem = null;
        saveOrder();
    });

    // Rename & Delete actions
    list?.addEventListener('click', async (e) => {
        const delBtn = e.target.closest('.nova-playlist-delete');
        if (delBtn) {
            const id = delBtn.dataset.id;
            await confirm({
                title: NovaI18n.t('profile.playlist_delete_confirm') || 'Hapus lagu ini dari playlist?',
                description: NovaI18n.t('profile.playlist_delete_desc') || 'Lagu yang dihapus akan dihilangkan dari daftar putar Anda.',
                confirmText: NovaI18n.t('common.confirm_delete') || 'Ya, Hapus',
                cancelText: NovaI18n.t('common.cancel') || 'Batal',
                variant: 'danger',
                onConfirm: async () => {
                    const controller = new AbortController();
                    const timer = setTimeout(() => controller.abort(), 15000);
                    try {
                        const r = await fetch(`${baseUrl}/${id}`, {
                            method: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                            signal: controller.signal,
                        });
                        const res = await r.json().catch(() => ({}));
                        if (r.ok && res.status) {
                            toast(NovaI18n.t('profile.playlist_deleted') || 'Lagu dihapus', 'success');
                            refreshPlaylist();
                            return true;
                        }
                        toast(res.message || NovaI18n.t('profile.playlist_delete_error') || 'Gagal menghapus lagu.', 'error');
                        return false;
                    } catch (_) {
                        toast(NovaI18n.t('profile.playlist_delete_error') || 'Gagal menghapus lagu.', 'error');
                        return false;
                    } finally {
                        clearTimeout(timer);
                    }
                },
            });
            return;
        }

        const editBtn = e.target.closest('.btn-rename-track');
        if (editBtn) {
            const id = editBtn.dataset.id;
            const currentTitle = editBtn.dataset.title || '';
            const nextTitle = window.prompt(NovaI18n.t('profile.playlist_rename_prompt') || 'Judul Lagu:', currentTitle);
            if (!nextTitle || nextTitle.trim() === '') return;

            fetch(`${baseUrl}/${id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf(),
                    Accept: 'application/json',
                },
                body: JSON.stringify({ title: nextTitle.trim() }),
            })
                .then((r) => r.json())
                .then((res) => {
                    if (res.status) {
                        toast(NovaI18n.t('profile.playlist_renamed') || 'Judul lagu diperbarui', 'success');
                        refreshPlaylist();
                    }
                })
                .catch(() => {});
        }
    });
}

registerI18nSyncHook(() => NovaMusicPlayer.syncUI());

