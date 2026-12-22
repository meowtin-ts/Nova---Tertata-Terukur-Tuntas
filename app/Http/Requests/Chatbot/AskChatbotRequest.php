<?php

namespace App\Http\Requests\Chatbot;

use App\Http\Requests\LocalizedFormRequest;
use App\Services\DocumentTextExtractor;

class AskChatbotRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Multipart requests (when a document is attached) send arrays as JSON strings.
     */
    protected function prepareForValidation(): void
    {
        foreach (['history', 'page_context'] as $field) {
            $value = $this->input($field);
            if (is_string($value) && trim($value) !== '') {
                $decoded = json_decode($value, true);
                if (is_array($decoded)) {
                    $this->merge([$field => $decoded]);
                }
            }
        }
    }

    public function rules(): array
    {
        $mimes = DocumentTextExtractor::mimesRule();

        return [
            'message' => ['required', 'string', 'max:4000'],
            'conversation_id' => ['nullable', 'integer'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.role' => ['nullable', 'string', 'in:user,assistant'],
            'history.*.text' => ['nullable', 'string', 'max:4000'],
            'page_context' => ['nullable', 'array'],
            'page_context.path' => ['nullable', 'string', 'max:255'],
            'page_context.label' => ['nullable', 'string', 'max:120'],
            'page_context.module' => ['nullable', 'string', 'max:60'],
            'page_context.route' => ['nullable', 'string', 'max:120'],
            'attachment' => ['nullable', 'file', 'mimes:' . $mimes, 'max:20480'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:' . $mimes, 'max:20480'],
        ];
    }

    /**
     * Pesan khusus chatbot; aturan umum tetap diwarisi dari LocalizedFormRequest.
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 4000 karakter.',
            'attachment.mimes' => 'Format dokumen belum didukung. Gunakan PDF, Word, Excel, PowerPoint, OpenDocument, teks, kode, dan format lain yang didukung.',
            'attachment.max' => 'Ukuran dokumen maksimal 20 MB.',
            'attachments.max' => 'Maksimal 5 berkas dalam satu pesan.',
            'attachments.*.mimes' => 'Ada format dokumen yang belum didukung.',
            'attachments.*.max' => 'Ukuran tiap dokumen maksimal 20 MB.',
        ]);
    }
}
