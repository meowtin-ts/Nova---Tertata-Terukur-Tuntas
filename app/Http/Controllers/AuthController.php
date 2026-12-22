<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
