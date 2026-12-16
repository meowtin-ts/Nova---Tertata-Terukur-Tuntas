<?php

namespace App\Http\Requests\Project;

use App\Http\Requests\LocalizedFormRequest;

class UpdateProjectTaskStatusRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:planning,running,completed,cancelled'],
        ];
    }
}
