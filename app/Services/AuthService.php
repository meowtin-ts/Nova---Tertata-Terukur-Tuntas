<?php

namespace App\Services;

use App\Models\User;
use App\Support\PasswordSafety;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Verify user credentials (case-insensitive email) and upgrade legacy password hashes if needed.
     */
    public function attemptLogin(string $email, string $password): ?User
    {
        $normalizedEmail = strtolower(trim($email));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();

        if (! $user || ! PasswordSafety::verifyAndUpgrade($user, $password)) {
            return null;
        }

        return $user;
    }

    /**
     * Issue a Sanctum personal access token for mobile/API clients.
     */
    public function createToken(User $user, string $deviceName = 'mobile'): string
    {
        return $user->createToken($deviceName)->plainTextToken;
    }

    /**
     * Build the short PIC label derived from the display name (max 6 chars).
     */
    public function generatePicUser(string $name): string
    {
        return strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 6) ?: 'USER');
    }
}
