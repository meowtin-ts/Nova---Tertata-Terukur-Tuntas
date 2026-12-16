<?php

namespace App\Http\Requests\Chatbot;

use App\Http\Requests\LocalizedFormRequest;

class AskChatbotRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:4000'],
            'conversation_id' => ['nullable', 'integer'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.role' => ['nullable', 'string', 'in:user,assistant'],
            'history.*.text' => ['nullable', 'string', 'max:4000'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 4000 karakter.',
        ]);
    }
}
