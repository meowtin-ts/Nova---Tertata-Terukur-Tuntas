<?php

namespace App\Http\Requests\AudioTrack;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAudioTrackOrderRequest extends FormRequest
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
