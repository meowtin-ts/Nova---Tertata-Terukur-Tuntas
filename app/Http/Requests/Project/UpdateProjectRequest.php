<?php

namespace App\Http\Requests\Project;

use App\Support\MediaStorage;
use App\Http\Requests\LocalizedFormRequest;

class UpdateProjectRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_name' => ['required', 'string', 'max:255'],
            'client_id' => ['required', 'exists:clients,id'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'client_document.*.project_file' => ['nullable', 'file', 'mimes:' . MediaStorage::DOCUMENT_EXTENSIONS, 'max:10240'],
        ];
    }
}
