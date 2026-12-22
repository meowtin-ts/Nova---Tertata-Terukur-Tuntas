<?php

namespace App\Http\Requests\Report;

use App\Http\Requests\LocalizedFormRequest;
use Illuminate\Support\Facades\Gate;

class SendManagerReportRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('submit-manager-report');
    }

    public function rules(): array
    {
        return [
            'manager_id' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
