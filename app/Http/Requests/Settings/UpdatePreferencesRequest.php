<?php

namespace App\Http\Requests\Settings;

use App\Http\Requests\LocalizedFormRequest;
use Illuminate\Validation\Rule;

class UpdatePreferencesRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'theme' => ['sometimes', Rule::in(['light', 'dark'])],
            'language' => ['sometimes', Rule::in(['id', 'en', 'su'])],
            'notifications_enabled' => ['sometimes', 'boolean'],
            'email_notifications' => ['sometimes', 'boolean'],
            'music_enabled' => ['sometimes', 'boolean'],
            'music_volume' => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'sidebar_collapsed' => ['sometimes', 'boolean'],
            'timezone' => ['sometimes', 'string', 'max:64'],
            'date_format' => ['sometimes', 'string', 'max:32'],
            'items_per_page' => ['sometimes', 'integer', Rule::in([10, 25, 50, 100])],
        ];
    }
}
