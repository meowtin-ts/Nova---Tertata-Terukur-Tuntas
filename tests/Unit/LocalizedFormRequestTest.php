<?php

namespace Tests\Unit;

use App\Http\Requests\Chatbot\AskChatbotRequest;
use App\Http\Requests\Client\StoreClientRequest;
use App\Http\Requests\Project\UpdateProjectStatusRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LocalizedFormRequestTest extends TestCase
{
    public function test_default_validation_messages_are_in_indonesian_with_localized_attributes(): void
    {
        $request = new StoreClientRequest;
        $validator = Validator::make(
            [],
            $request->rules(),
            $request->messages(),
            $request->attributes(),
        );

        $this->assertSame(
            'Kolom nama klien wajib diisi.',
            $validator->errors()->first('client_name'),
        );
    }

    public function test_request_specific_messages_are_preserved(): void
    {
        $request = new AskChatbotRequest;
        $validator = Validator::make(
            ['message' => str_repeat('a', 4001)],
            $request->rules(),
            $request->messages(),
            $request->attributes(),
        );

        $this->assertSame(
            'Pesan maksimal 4000 karakter.',
            $validator->errors()->first('message'),
        );
    }

    public function test_project_status_validation_uses_indonesian_messages(): void
    {
        $request = new UpdateProjectStatusRequest;
        $validator = Validator::make(
            ['status' => 'invalid'],
            $request->rules(),
            $request->messages(),
            $request->attributes(),
        );

        $this->assertSame(
            'Pilihan untuk status tidak valid.',
            $validator->errors()->first('status'),
        );
    }
}
