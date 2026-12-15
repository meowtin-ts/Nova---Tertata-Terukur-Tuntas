<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\MediaStorage;
use App\Support\PasswordSafety;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid. Contoh: nama@domain.com.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // PostgreSQL membandingkan string secara case-sensitive, jadi email harus
        // dicocokkan tanpa melihat huruf besar/kecil agar login tidak gagal.
        $email = strtolower(trim((string) $credentials['email']));

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$user || !PasswordSafety::verifyAndUpgrade($user, (string) $credentials['password'])) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email atau password yang Anda masukkan salah. Silakan periksa kembali dan coba lagi.',
                ]);
        }

        $remember = $request->boolean('remember');
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->flash('nova_show_login_splash', true);

        return $this->redirectAfterAuth($request);
    }

    public function redirectToGoogle()
    {
        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            return redirect()->route('login')->withErrors([
                'email' => 'Konfigurasi Google OAuth belum lengkap pada server ini.',
            ]);
        }

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::warning('Google OAuth login failed', ['error' => $e->getMessage()]);

            return redirect()->route('login')->withErrors([
                'email' => 'Gagal masuk menggunakan akun Google. Silakan coba kembali atau gunakan email & password.',
            ]);
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));
        if ($email === '') {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Google Anda tidak memiliki alamat email yang terverifikasi.',
            ]);
        }

        $hasGoogleIdCol = Schema::hasColumn('users', 'google_id');
        $googleId = (string) $googleUser->getId();

        $user = User::query()
            ->when($hasGoogleIdCol && $googleId !== '', fn ($q) => $q->where('google_id', $googleId)->orWhereRaw('LOWER(email) = ?', [$email]))
            ->when(!$hasGoogleIdCol || $googleId === '', fn ($q) => $q->whereRaw('LOWER(email) = ?', [$email]))
            ->first();

        if (!$user) {
            $name = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: Str::before($email, '@')));
            $attributes = [
                'name' => $name !== '' ? $name : 'Nova User',
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'role' => 'staff',
                'pic_user' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 6) ?: 'USER'),
                'email_verified_at' => now(),
            ];
            if ($hasGoogleIdCol && $googleId !== '') {
                $attributes['google_id'] = $googleId;
            }
            $user = User::create($attributes);
        } elseif ($hasGoogleIdCol && $googleId !== '' && empty($user->google_id)) {
            $user->forceFill(['google_id' => $googleId])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $request->session()->flash('nova_show_login_splash', true);

        return $this->redirectAfterAuth($request);
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'terms'    => 'accepted',
            'photo'    => 'nullable|file|mimes:' . MediaStorage::IMAGE_EXTENSIONS . '|max:5120',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan gunakan email lain atau masuk.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'terms.accepted' => 'Anda harus menyetujui Terms of Service dan Privacy Policy.',
        ]);

        if ($request->hasFile('photo')) {
            $stored = MediaStorage::storeUploaded($request->file('photo'), 'users');

            if (!$stored) {
                // Jangan buat akun tanpa foto yang diminta: tampilkan alasan asli dari storage.
                return back()
                    ->withErrors([
                        'photo' => MediaStorage::uploadFailureMessage('Foto profil gagal diunggah ke storage, jadi akun belum dibuat'),
                    ])
                    ->withInput($request->except(['password', 'password_confirmation', 'terms']));
            }

            $validated['photo'] = $stored;
        }

        $validated['password'] = Hash::make($validated['password']);
        $validated['role'] = 'staff';
        unset($validated['terms']);

        User::create($validated);

        return redirect('/login')->with('success', 'Akun berhasil dibuat. Silakan masuk.');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    private function redirectAfterAuth(Request $request)
    {
        $intended = $request->input('intended') ?: session()->pull('url.intended');
        if ($intended && (
            filter_var($intended, FILTER_VALIDATE_URL) ||
            (str_starts_with($intended, '/') && !str_starts_with($intended, '//'))
        )) {
            return redirect()->to($intended);
        }

        return redirect()->intended('/');
    }

    public function refreshCsrf()
    {
        if (!auth()->check()) {
            return response()->json([
                'message' => 'Sesi berakhir. Silakan login kembali.',
                'session_expired' => true,
                'redirect_url' => route('login')
            ], 419);
        }

        return response()->json([
            'csrf_token' => csrf_token(),
            'user_id' => auth()->id(),
        ]);
    }
}
