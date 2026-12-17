<?php

namespace App\Http\Requests\UserManagement\Api;

use App\Http\Requests\UserManagement\UpdateUserRequest;
use App\Models\User;

/**
 * API variant: authorization is handled by the API controller so every
 * response keeps the { status, message, data } envelope.
 */
class UpdateUserApiRequest extends UpdateUserRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The API route parameter is {user}, while the web route uses {id}.
     */
    public function targetUser(): User
    {
        return User::findOrFail($this->route('user') ?? $this->route('id'));
    }
}
