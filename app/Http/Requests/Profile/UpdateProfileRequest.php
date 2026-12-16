<?php

namespace App\Http\Requests\Profile;

use App\Http\Requests\LocalizedFormRequest;
use App\Support\MediaStorage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore(Auth::id()),
            ],
            'current_password' => ['nullable', 'required_with:password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'photo' => ['nullable', 'file', 'mimes:' . MediaStorage::IMAGE_EXTENSIONS, 'max:5120'],
            'banner' => ['nullable', 'file', 'mimes:' . MediaStorage::IMAGE_EXTENSIONS, 'max:8192'],
            'photo_pos_x' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'photo_pos_y' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'photo_zoom' => ['nullable', 'numeric', 'min:1', 'max:3'],
            'banner_pos_x' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'banner_pos_y' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'banner_zoom' => ['nullable', 'numeric', 'min:1', 'max:3'],
            'pic_user' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'photo.uploaded' => 'Foto gagal diunggah (kemungkinan melebihi batas upload server PHP/web server).',
            'photo.mimes' => 'Format foto harus JPG, PNG, WEBP, atau GIF.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'banner.uploaded' => 'Banner gagal diunggah (periksa batas upload_max_filesize / post_max_size di server).',
            'banner.mimes' => 'Format banner harus JPG, PNG, WEBP, atau GIF.',
            'banner.max' => 'Ukuran banner maksimal 8 MB.',
        ]);
    }
}
