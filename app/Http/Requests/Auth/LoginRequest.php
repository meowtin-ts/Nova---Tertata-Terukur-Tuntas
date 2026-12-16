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
}
