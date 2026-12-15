<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SendManagerReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('submit-manager-report');
    }

    public function rules(): array
    {
        return [
            'admin_id' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
