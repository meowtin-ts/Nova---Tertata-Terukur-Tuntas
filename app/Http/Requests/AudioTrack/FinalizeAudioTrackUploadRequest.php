<?php

namespace App\Http\Requests\AudioTrack;

use App\Http\Requests\LocalizedFormRequest;

class FinalizeAudioTrackUploadRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:4096'],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }
}
