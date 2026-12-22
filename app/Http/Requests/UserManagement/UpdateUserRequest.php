<?php

namespace App\Http\Requests\UserManagement;

use App\Models\User;
use App\Support\MediaStorage;
use App\Http\Requests\LocalizedFormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;

class UpdateUserRequest extends LocalizedFormRequest
{
    private ?User $targetUser = null;

    public function authorize(): bool
    {
        $this->targetUser = User::findOrFail($this->route('id'));
        $response = Gate::inspect('update', $this->targetUser);

        if ($response->denied()) {
            $message = $response->message() ?: 'Tidak diizinkan.';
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

    public function targetUser(): User
    {
        return $this->targetUser ??= User::findOrFail($this->route('id'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        $targetId = $this->targetUser()->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,' . $targetId],
            'password' => ['nullable', 'min:8'],
            'photo' => ['nullable', 'image', 'mimes:' . MediaStorage::IMAGE_EXTENSIONS, 'max:5120'],
            'pic_user' => ['nullable', 'string', 'max:255'],
            'role' => ['required', 'in:manager,staff'],
            'category' => ['nullable', 'in:frontend,backend,fullstack'],
            'manager_id' => ['nullable', 'exists:users,id'],
        ];
    }
}
