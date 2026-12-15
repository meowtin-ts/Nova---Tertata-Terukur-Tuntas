<?php

namespace App\View\Components;

use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

class MusicDndPanel extends Component
{
    public Collection $tracks;

    public string $inputId;

    public string $dropzoneId;

    public string $containerId;

    public string $emptyId;

    public string $listId;

    public function __construct(
        mixed $tracks = null,
        public string $prefix = 'settings',
        public string $titleI18n = 'settings.playlist_dnd_title',
        public string $titleText = 'DND Playlist Musik',
        public string $subI18n = 'settings.playlist_dnd_sub',
        public string $subText = 'Seret & lepas file musik atau seret urutan lagu untuk mengatur playlist musik latar akun Anda (maksimal 10 MB per file)',
    ) {
        $this->tracks = $tracks instanceof Collection ? $tracks : collect($tracks ?? []);
        $this->inputId = $prefix . 'AudioInput';
        $this->dropzoneId = $prefix . 'MusicDropzone';
        $this->containerId = $prefix . 'PlaylistContainer';
        $this->emptyId = $prefix . 'PlaylistEmpty';
        $this->listId = $prefix . 'PlaylistItems';
    }

    public function render(): View
    {
        return view('components.music-dnd-panel');
    }
}
