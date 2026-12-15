<?php

namespace App\Http\Requests\AudioTrack;

use App\Support\MediaStorage;
use Illuminate\Foundation\Http\FormRequest;

class StoreAudioTrackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'audio' => ['required', 'file', 'mimes:' . MediaStorage::AUDIO_EXTENSIONS, 'max:10240'],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }
}
