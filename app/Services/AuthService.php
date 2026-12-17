<?php

namespace App\Services;

use App\Models\User;
use App\Support\PasswordSafety;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthService
{
    /**
     * Verify user credentials (case-insensitive email) and upgrade legacy password hashes if needed.
     */
    public function attemptLogin(string $email, string $password): ?User
    {
        $normalizedEmail = strtolower(trim($email));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();

        if (!$user || !PasswordSafety::verifyAndUpgrade($user, $password)) {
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

    public function register(array $data): User
    {
        $data['password'] = Hash::make($data['password']);
        $data['role'] = 'staff';
        unset($data['terms']);

        return User::create($data);
    }

    public function loginWithGoogleToken(string $accessToken): ?User
    {
        $googleUser = Socialite::driver('google')->userFromToken($accessToken);
        $email = strtolower(trim((string) $googleUser->getEmail()));

        if ($email === '') {
            return null;
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (!$user) {
            $user = User::create([
                'name' => $googleUser->getName() ?: explode('@', $email)[0],
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'role' => 'staff',
            ]);
        }

        return $user;
    }
}
