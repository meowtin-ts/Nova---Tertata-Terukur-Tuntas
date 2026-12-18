<?php

namespace App\Services;

use App\Models\User;
use App\Support\PasswordSafety;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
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

    public function register(array $data): User
    {
        $data['password'] = Hash::make($data['password']);
        $data['role'] = 'staff';
        unset($data['terms']);

        return User::create($data);
    }

    /**
     * Resolve the Google account behind an OAuth access token (mobile/API flow).
     */
    public function loginWithGoogleToken(string $accessToken): ?User
    {
        $googleUser = Socialite::driver('google')->userFromToken($accessToken);

        return $this->resolveGoogleUser($googleUser);
    }

    /**
     * Resolve the Google account from a Socialite user object (session/redirect flow).
     */
    public function loginWithGoogleUser(mixed $googleUser): ?User
    {
        return $this->resolveGoogleUser($googleUser);
    }

    /**
     * Find or create the local user for a Socialite Google account.
     *
     * Shared by the web callback and the API token flow so both produce
     * identical user records (pic_user, google_id, email_verified_at).
     */
    public function resolveGoogleUser(mixed $googleUser): ?User
    {
        $email = strtolower(trim((string) $googleUser->getEmail()));
        if ($email === '') {
            return null;
        }

        $hasGoogleIdColumn = Schema::hasColumn('users', 'google_id');
        $googleId = (string) ($googleUser->getId() ?? '');

        $user = User::query()
            ->when(
                $hasGoogleIdColumn && $googleId !== '',
                fn ($q) => $q->where('google_id', $googleId)->orWhereRaw('LOWER(email) = ?', [$email])
            )
            ->when(
                ! $hasGoogleIdColumn || $googleId === '',
                fn ($q) => $q->whereRaw('LOWER(email) = ?', [$email])
            )
            ->first();

        if (! $user) {
            $name = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: Str::before($email, '@')));
            $name = $name !== '' ? $name : 'Nova User';

            $attributes = [
                'name' => $name,
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'role' => 'staff',
                'pic_user' => $this->generatePicUser($name),
            ];

            if ($hasGoogleIdColumn && $googleId !== '') {
                $attributes['google_id'] = $googleId;
            }

            $user = User::create($attributes);

            // email_verified_at is not mass-assignable, but a Google account is verified.
            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            return $user;
        }

        if ($hasGoogleIdColumn && $googleId !== '' && empty($user->google_id)) {
            $user->forceFill(['google_id' => $googleId])->save();
        }

        return $user;
    }

    /**
     * Build the short PIC label derived from the display name (max 6 chars).
     */
    public function generatePicUser(string $name): string
    {
        return strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 6) ?: 'USER');
    }
}
