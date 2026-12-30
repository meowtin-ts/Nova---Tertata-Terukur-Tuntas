<!DOCTYPE html>
<html lang="id" data-theme="light" data-bs-theme="light">

<head>
    @include('layouts.head', ['title' => $pageTitle ?? 'Log in — Nova', 'isAuthLayout' => true])
</head>

<body class="nova-login-body">
    <main class="nova-login-page">
        {{-- Interactive Live Wallpaper Background --}}
        <div class="nova-login-wallpaper" aria-hidden="true">
            <span class="nova-wallpaper-orb nova-wallpaper-orb--1"></span>
            <span class="nova-wallpaper-orb nova-wallpaper-orb--2"></span>
            <span class="nova-wallpaper-orb nova-wallpaper-orb--3"></span>
            <canvas id="novaLoginCanvas" class="nova-login-canvas"></canvas>
        </div>

        <section
            class="nova-auth-card"
            id="novaAuthCard"
            data-auth-mode="{{ $mode }}"
            aria-label="Autentikasi Nova"
        >
            {{-- Panel Ilustrasi 3D (kiri saat login, kanan saat sign up) --}}
            <figure class="nova-auth-panel nova-auth-panel--art mb-0" aria-hidden="true">
                <div class="nova-login-art w-100 h-100">
                    <span class="nova-art-orb nova-art-orb--stripe"></span>
                    <span class="nova-art-orb nova-art-orb--blue"></span>
                    <span class="nova-art-orb nova-art-orb--violet"></span>
                    <span class="nova-art-donut"></span>
                    <span class="nova-art-pill--yellow"></span>
                    <span class="nova-art-bubble nova-art-bubble--top"></span>
                    <span class="nova-art-bubble nova-art-bubble--bottom"></span>

                    <div class="nova-art-mascot">
                        <div class="nova-art-mascot__eyes">
                            <span class="nova-art-mascot__eye"></span>
                            <span class="nova-art-mascot__eye"></span>
                        </div>
                        <span class="nova-art-mascot__mouth"></span>
                    </div>
                </div>
            </figure>

            {{-- Panel Form (kanan saat login, kiri saat sign up) --}}
            <div class="nova-auth-panel nova-auth-panel--form">
                <div class="nova-auth-views">
                    {{-- VIEW 1: LOGIN --}}
                    <div class="nova-auth-view nova-auth-view--login" @if($mode !== 'login') aria-hidden="true" inert @endif>
                        <div class="nova-login-form-inner">
                            <div class="nova-login-brand">
                                <img src="{{ asset('media/logo-name.png') }}" alt="Nova" class="nova-login-brand__logo nova-logo-for-light" />
                                <img src="{{ asset('media/logo-name-on-dark.png') }}" alt="Nova" class="nova-login-brand__logo nova-logo-for-dark" />
                            </div>

                            <h1 class="nova-login-title" data-i18n="auth.login_title">Welcome Back!</h1>
                            <p class="nova-login-subtitle" data-i18n="auth.login_subtitle">Masukkan detail akun Anda di bawah ini</p>

                            @if (session('success'))
                                <div class="nova-auth-alert nova-auth-alert--success mb-3" role="status">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                    <span>{{ session('success') }}</span>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('login') }}" id="novaLoginForm" data-turbo="false" data-has-old="{{ old('email') !== null ? '1' : '0' }}" novalidate>
                                @csrf

                                <div class="nova-login-field">
                                    <label for="login_email" data-i18n="auth.email">Email</label>
                                    <input
                                        type="email"
                                        id="login_email"
                                        name="email"
                                        class="nova-login-input @if($mode === 'login' && $errors->has('email')) is-invalid @endif"
                                        placeholder="hello@nova.app"
                                        autocomplete="email"
                                        required
                                        value="{{ $mode === 'login' ? old('email') : '' }}"
                                    />
                                </div>

                                <div class="nova-login-field">
                                    <label for="login_password" data-i18n="auth.password">Password</label>
                                    <input
                                        type="password"
                                        id="login_password"
                                        name="password"
                                        class="nova-login-input @if($mode === 'login' && ($errors->has('password') || $errors->has('email'))) is-invalid @endif"
                                        placeholder="••••••••"
                                        autocomplete="current-password"
                                        required
                                    />
                                    <button
                                        type="button"
                                        class="nova-login-eye"
                                        data-toggle-pw="login_password"
                                        aria-label="Tampilkan password"
                                        aria-pressed="false"
                                    >
                                        <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        <svg class="eye-closed d-none" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                            <line x1="2" x2="22" y1="2" y2="22"/>
                                        </svg>
                                    </button>
                                </div>

                                <div class="nova-login-row">
                                    <label class="nova-login-check" for="login_remember">
                                        <input type="checkbox" id="login_remember" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} />
                                        <span data-i18n="auth.remember_me">Ingat saya</span>
                                    </label>
                                    <a href="#forgot-info" class="nova-login-muted-link" id="novaForgotLink" data-i18n="auth.forgot_password">Lupa password?</a>
                                </div>

                                <div id="novaLoginNotice" class="nova-auth-notice @if(!session('warning')) d-none @endif" role="status">{{ session('warning') }}</div>

                                <button type="submit" class="nova-login-btn nova-login-btn--primary" id="novaLoginSubmit" data-i18n="auth.login_btn">
                                    Log in
                                </button>

                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </section>
    </main>

    {{-- Glassmorphism Login Error Popup Modal (Zero Layout Shift) --}}
    <div
        id="novaAuthErrorModal"
        class="nova-auth-modal {{ ($mode === 'login' && (session('error') || $errors->any())) ? 'is-open' : '' }}"
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="novaAuthErrorTitle"
        aria-describedby="novaAuthErrorMessage"
        aria-hidden="{{ ($mode === 'login' && (session('error') || $errors->any())) ? 'false' : 'true' }}"
    >
        <div class="nova-auth-modal__backdrop" data-auth-modal-close></div>
        <div class="nova-auth-modal__dialog" role="document">
            <button
                type="button"
                class="nova-auth-modal__close"
                data-auth-modal-close
                data-i18n-aria="auth.close_modal"
                aria-label="Tutup dialog"
            >
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>

            <div class="nova-auth-modal__icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
            </div>

            <h2 id="novaAuthErrorTitle" class="nova-auth-modal__title" data-i18n="auth.login_failed_title">Login Gagal</h2>
            <p id="novaAuthErrorMessage" class="nova-auth-modal__desc">{{ $mode === 'login' ? (session('error') ?: $errors->first()) : '' }}</p>

            <button
                type="button"
                id="novaAuthErrorAck"
                class="nova-auth-modal__btn"
                data-auth-modal-close
                data-i18n="auth.try_again"
            >
                Coba Lagi
            </button>
        </div>
    </div>

    <div
        class="d-none"
        data-nova-page="auth"
        data-nova-config="{{ $authConfigJson }}"
    ></div>
    @include('auth.scripts.script')
</body>

</html>
