@props([
    'tracks' => collect(),
    'prefix' => 'settings',
    'titleI18n' => 'settings.playlist_dnd_title',
    'titleText' => 'DND Playlist Musik',
    'subI18n' => 'settings.playlist_dnd_sub',
    'subText' => 'Seret & lepas file musik atau seret urutan lagu untuk mengatur playlist musik latar akun Anda (maksimal 10 MB per file)',
])

@php
    $inputId = $prefix . 'AudioInput';
    $dropzoneId = $prefix . 'MusicDropzone';
    $containerId = $prefix . 'PlaylistContainer';
    $emptyId = $prefix . 'PlaylistEmpty';
    $listId = $prefix . 'PlaylistItems';
@endphp

<div
    class="nova-music-dnd"
    data-nova-music-dnd
    data-prefix="{{ $prefix }}"
    data-index-url="{{ route('audio-tracks.index') }}"
    data-store-url="{{ route('audio-tracks.store') }}"
    data-order-url="{{ route('audio-tracks.update-order') }}"
    data-base-url="{{ url('audio-tracks') }}"
>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div>
            <h4 class="fw-bold fs-6 mb-1" data-i18n="{{ $titleI18n }}">{{ $titleText }}</h4>
            <p class="text-muted fs-8 mb-0" data-i18n="{{ $subI18n }}">{{ $subText }}</p>
        </div>
        <label class="btn btn-primary btn-sm mb-0 cursor-pointer" for="{{ $inputId }}">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="me-1" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
            <span data-i18n="profile.upload_audio">Upload MP3</span>
            <input type="file" id="{{ $inputId }}" data-music-input multiple accept=".mp3,.wav,.ogg,.m4a,audio/mpeg,audio/wav,audio/ogg,audio/mp4" class="d-none" />
        </label>
    </div>

    <div
        id="{{ $dropzoneId }}"
        class="nova-music-dropzone mb-3"
        data-music-dropzone
        tabindex="0"
        role="button"
        aria-label="Seret dan lepas file musik ke sini atau klik untuk memilih"
        data-i18n-aria="profile.dropzone_aria"
    >
        <div class="nova-music-dropzone__icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 18V5l12-2v13"/>
                <circle cx="6" cy="18" r="3"/>
                <circle cx="18" cy="16" r="3"/>
            </svg>
        </div>
        <div class="nova-music-dropzone__text">
            <div class="fw-semibold fs-7" data-music-dropzone-label data-i18n="profile.dropzone_title">
                Seret &amp; lepas file musik di sini, atau klik untuk memilih
            </div>
            <div class="text-muted fs-8" data-i18n="profile.dropzone_sub">
                Mendukung MP3, WAV, OGG, M4A • Bisa drop banyak file sekaligus (maks. 10 MB/file)
            </div>
        </div>
    </div>

    <div id="{{ $containerId }}" class="nova-playlist" data-music-container>
        <div class="text-muted text-center py-4 {{ $tracks->isNotEmpty() ? 'd-none' : '' }}" id="{{ $emptyId }}" data-music-empty data-i18n="profile.playlist_empty">
            Belum ada lagu. Upload atau seret file MP3 untuk memulai.
        </div>
        <ul id="{{ $listId }}" class="list-unstyled mb-0 {{ $tracks->isEmpty() ? 'd-none' : '' }}" data-music-list>
            @foreach ($tracks as $idx => $t)
                <li class="nova-playlist-item" draggable="true" data-id="{{ $t->id }}" data-order="{{ $idx }}" data-url="{{ url('/audio/' . basename($t->filename)) }}">
                    <span class="nova-playlist-drag" aria-hidden="true">⋮⋮</span>
                    <span class="nova-playlist-title text-truncate">{{ $t->title }}</span>
                    <button type="button" class="btn btn-sm btn-light me-2 btn-rename-track" data-id="{{ $t->id }}" data-title="{{ $t->title }}" data-i18n="common.edit">Edit</button>
                    <button type="button" class="nova-playlist-delete" data-id="{{ $t->id }}" aria-label="Hapus lagu">×</button>
                </li>
            @endforeach
        </ul>
    </div>
</div>
