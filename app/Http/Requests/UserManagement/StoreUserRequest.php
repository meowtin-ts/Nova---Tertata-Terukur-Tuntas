<?php

namespace App\Http\Requests\UserManagement;

use App\Models\User;
use App\Support\MediaStorage;
use App\Http\Requests\LocalizedFormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;

class StoreUserRequest extends LocalizedFormRequest
{
    public function authorize(): bool
    {
        $response = Gate::inspect('create', User::class);
        if ($response->denied()) {
            $message = $response->message() ?: 'Role Anda hanya memiliki akses baca pada User Management.';
            if ($this->expectsJson() || $this->ajax()) {
                throw new HttpResponseException(response()->json([
                    'status' => 'error',
                    'message' => $message,
                ], 403));
            }
            abort(403, $message);
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => $this->has('password_confirmation') ? ['required', 'min:8', 'confirmed'] : ['required', 'min:8'],
            'photo' => ['nullable', 'image', 'mimes:' . MediaStorage::IMAGE_EXTENSIONS, 'max:5120'],
            'pic_user' => ['nullable', 'string', 'max:255'],
            'role' => ['required', 'in:manager,staff'],
            'category' => ['nullable', 'in:frontend,backend,fullstack'],
            'manager_id' => ['nullable', 'exists:users,id'],
        ];
    }
}
