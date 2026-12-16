<?php

namespace App\Http\Requests\Settings;

use App\Http\Requests\LocalizedFormRequest;
use Illuminate\Validation\Rule;

class StoreAppSettingRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'setting_key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_\.\-]+$/', 'unique:app_settings,setting_key'],
            'setting_label' => ['required', 'string', 'max:255'],
            'setting_value' => ['nullable', 'string', 'max:2000'],
            'setting_group' => ['required', Rule::in(['general', 'project', 'notification', 'supabase'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
