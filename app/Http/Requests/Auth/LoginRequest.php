<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\LocalizedFormRequest;

class LoginRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid. Contoh: nama@domain.com.',
            'password.required' => 'Password wajib diisi.',
        ]);
    }
}
