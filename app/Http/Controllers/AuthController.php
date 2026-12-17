<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', [
            'mode' => 'login',
            'pageTitle' => 'Log in — Nova',
            'authConfigJson' => $this->authConfigJson(),
        ]);
    }

    public function login(LoginRequest $request, AuthService $authService)
    {
        $credentials = $request->validated();

        $user = $authService->attemptLogin(
            (string) $credentials['email'],
            (string) $credentials['password']
        );

        if (! $user) {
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

    public function handleGoogleCallback(Request $request, AuthService $authService)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::warning('Google OAuth login failed', ['error' => $e->getMessage()]);

            return redirect()->route('login')->withErrors([
                'email' => 'Gagal masuk menggunakan akun Google. Silakan coba kembali atau gunakan email & password.',
            ]);
        }

        $user = $authService->loginWithGoogleUser($googleUser);

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Google Anda tidak memiliki alamat email yang terverifikasi.',
            ]);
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

        return view('auth.register', [
            'mode' => 'register',
            'pageTitle' => 'Sign Up — Nova',
            'authConfigJson' => $this->authConfigJson(),
        ]);
    }

    public function register(RegisterRequest $request, AuthService $authService)
    {
        $authService->register($request->validated());

        return redirect()->route('login')->with('success', 'Akun berhasil dibuat. Silakan masuk.');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function refreshCsrf()
    {
        if (! Auth::check()) {
            return response()->json([
                'message' => 'Sesi berakhir. Silakan login kembali.',
                'session_expired' => true,
                'redirect_url' => route('login'),
            ], 419);
        }

        return response()->json([
            'csrf_token' => csrf_token(),
            'user_id' => Auth::id(),
        ]);
    }

    private function authConfigJson(): string
    {
        return json_encode([
            'loginUrl' => route('login'),
            'registerUrl' => route('register'),
        ]);
    }

    private function redirectAfterAuth(Request $request)
    {
        $intended = $request->input('intended') ?: session()->pull('url.intended');
        if ($intended && (
            filter_var($intended, FILTER_VALIDATE_URL) ||
            (str_starts_with($intended, '/') && ! str_starts_with($intended, '//'))
        )) {
            return redirect()->to($intended);
        }

        return redirect()->intended('/');
    }
}
