<?php

namespace App\Http\Requests\AudioTrack;

use App\Http\Requests\LocalizedFormRequest;
use App\Support\MediaStorage;
use Illuminate\Validation\Validator;

class PrepareAudioTrackUploadRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'filename' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1', 'max:' . MediaStorage::MAX_AUDIO_BYTES],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $filename = (string) $this->input('filename', '');

            if ($filename === '') {
                return;
            }

            if (str_contains($filename, '/') || str_contains($filename, '\\')) {
                $validator->errors()->add('filename', 'Nama file tidak boleh mengandung pemisah folder.');

                return;
            }

            if (! MediaStorage::isAllowedAudioFilename($filename)) {
                $validator->errors()->add(
                    'filename',
                    'Format nama file harus salah satu dari: ' . MediaStorage::AUDIO_EXTENSIONS . '.'
                );
            }
        });
    }
}
