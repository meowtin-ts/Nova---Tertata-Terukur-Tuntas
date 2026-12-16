<?php

namespace App\Http\Requests\Project;

use App\Http\Requests\LocalizedFormRequest;

class UpdateProjectStatusRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:planning,running,completed,cancelled'],
            'force' => ['nullable', 'boolean'],
        ];
    }
}
