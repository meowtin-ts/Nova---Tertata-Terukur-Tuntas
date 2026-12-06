<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class PasswordSafety
{
    /**
     * Verify a plaintext password against a stored password safely without triggering
     * BcryptHasher RuntimeException on legacy/non-Bcrypt hashes, and automatically
     * upgrade verified legacy passwords to Bcrypt via Hash::make().
     */
    public static function verifyAndUpgrade(User $user, string $plainPassword): bool
    {
        $stored = (string) $user->getRawOriginal('password');
        if ($stored === '') {
            $stored = (string) $user->password;
        }

        if ($stored === '' || $plainPassword === '') {
            return false;
        }

        $info = password_get_info($stored);
        $algoName = $info['algoName'] ?? 'unknown';

        if ($algoName === 'bcrypt') {
            if (!Hash::check($plainPassword, $stored)) {
                return false;
            }

            if (Hash::needsRehash($stored)) {
                $user->forceFill(['password' => Hash::make($plainPassword)])->save();
            }

            return true;
        }

        $verified = false;

        if ($algoName !== 'unknown') {
            $verified = password_verify($plainPassword, $stored);
        } elseif (hash_equals($stored, $plainPassword)) {
            $verified = true;
        } elseif (strlen($stored) === 32 && ctype_xdigit($stored) && hash_equals(strtolower($stored), md5($plainPassword))) {
            $verified = true;
        } elseif (strlen($stored) === 40 && ctype_xdigit($stored) && hash_equals(strtolower($stored), sha1($plainPassword))) {
            $verified = true;
        } elseif (strlen($stored) === 64 && ctype_xdigit($stored) && hash_equals(strtolower($stored), hash('sha256', $plainPassword))) {
            $verified = true;
        }

        if ($verified) {
            $user->forceFill(['password' => Hash::make($plainPassword)])->save();
        }

        return $verified;
    }
}
