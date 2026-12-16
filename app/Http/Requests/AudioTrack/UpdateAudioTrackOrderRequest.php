<?php

namespace App\Http\Requests\AudioTrack;

use App\Http\Requests\LocalizedFormRequest;

class UpdateAudioTrackOrderRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tracks' => ['required', 'array'],
            'tracks.*.id' => ['required', 'exists:audio_tracks,id'],
            'tracks.*.order' => ['required', 'integer', 'min:0'],
        ];
    }
}
