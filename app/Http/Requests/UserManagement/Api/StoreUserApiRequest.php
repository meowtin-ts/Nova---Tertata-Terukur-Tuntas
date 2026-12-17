<?php

namespace App\Http\Requests\UserManagement\Api;

use App\Http\Requests\UserManagement\StoreUserRequest;

/**
 * API variant: authorization is handled by the API controller so every
 * response keeps the { status, message, data } envelope.
 */
class StoreUserApiRequest extends StoreUserRequest
{
    public function authorize(): bool
    {
        return true;
    }
}
