<?php

namespace App\Http\Requests\Client;

use App\Http\Requests\LocalizedFormRequest;

class StoreClientRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_code' => ['nullable', 'string', 'max:50', 'unique:clients,client_code'],
            'client_name' => ['required', 'string', 'max:255'],
            'client_type' => ['nullable', 'string', 'max:100'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'in:active,inactive'],
        ];
    }
}
