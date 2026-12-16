<?php

namespace App\Http\Requests\AudioTrack;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAudioTrackRequest extends FormRequest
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
