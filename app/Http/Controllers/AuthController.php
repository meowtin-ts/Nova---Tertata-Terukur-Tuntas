<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $request->session()->flash('nova_show_login_splash', true);
            
            // Redirect to intended URL if exists (support both relative internal paths and full same-origin URLs)
            $intended = $request->input('intended') ?: session()->pull('url.intended');
            if ($intended && (
                filter_var($intended, FILTER_VALIDATE_URL) ||
                (str_starts_with($intended, '/') && !str_starts_with($intended, '//'))
            )) {
                return redirect()->to($intended);
            }

            return redirect()->intended('/');
        }

        return back()
            ->withInput($request->only('email', 'remember'))
            ->withErrors([
                'email' => 'Email atau password salah',
            ]);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'terms'    => 'accepted',
            'photo'    => 'nullable|file|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ]);

        if ($request->hasFile('photo')) {
            $stored = MediaStorage::storeUploaded($request->file('photo'), 'users');
            if ($stored) {
                $validated['photo'] = $stored;
            }
        }

        $validated['password'] = bcrypt($validated['password']);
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
}
