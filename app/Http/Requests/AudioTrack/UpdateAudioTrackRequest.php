<?php

namespace App\Http\Requests\AudioTrack;

use App\Http\Requests\LocalizedFormRequest;

class UpdateAudioTrackRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
