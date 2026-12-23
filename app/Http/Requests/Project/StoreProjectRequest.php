<?php

namespace App\Http\Requests\Project;

use App\Support\MediaStorage;
use App\Http\Requests\LocalizedFormRequest;

class StoreProjectRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_name' => ['required'],
            'client_id' => ['required', 'exists:clients,id'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'client_documents.*.project_file' => ['nullable', 'file', 'mimes:' . MediaStorage::DOCUMENT_EXTENSIONS, 'max:10240'],
            'client_documents.*.document_name' => ['nullable', 'string', 'max:255'],
            'client_documents.*.document_description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
