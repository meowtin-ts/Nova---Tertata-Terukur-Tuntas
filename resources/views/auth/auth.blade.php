@php
    $mode = ($initialMode ?? 'login') === 'register' ? 'register' : 'login';
    $pageTitle = $mode === 'register' ? 'Sign Up — Nova' : 'Log in — Nova';
    $loginErrorMessage = $mode === 'login'
        ? (session('error') ?: ($errors->any() ? $errors->first() : null))
        : null;
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="light" data-bs-theme="light">

<head>
    @include('layouts.head', ['title' => $pageTitle, 'isAuthLayout' => true])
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
                    @if (file_exists(public_path('media/auth/login-3d.png')))
                        <img
                            src="{{ asset('media/auth/login-3d.png') }}"
                            alt=""
                            style="width: 100%; height: 100%; object-fit: cover;"
                        />
                    @else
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
                    @endif
                </div>
            </figure>

            {{-- Panel Form (kanan saat login, kiri saat sign up) --}}
            <div class="nova-auth-panel nova-auth-panel--form">
                <div class="nova-auth-views">
                    {{-- VIEW 1: LOGIN --}}
                    <div class="nova-auth-view nova-auth-view--login" @if($mode !== 'login') aria-hidden="true" inert @endif>
                        <div class="nova-login-form-inner">
                            <div class="nova-login-brand">
                                <img src="{{ asset('media/logo-name.png') }}" alt="Nova" class="nova-login-brand__logo" />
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

                                <a href="{{ route('auth.google') }}" class="nova-login-btn nova-login-btn--google text-decoration-none" data-turbo="false">
                                    <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                        <path fill="#EA4335" d="M12 10.2v3.9h5.4c-.2 1.3-1.5 3.9-5.4 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5 6.8 2.5 2.5 6.8 2.5 12s4.3 9.5 9.5 9.5c5.5 0 9.1-3.9 9.1-9.3 0-.6-.1-1.1-.2-1.6H12Z"/>
                                        <path fill="#34A853" d="M3.5 7.4l3.2 2.3C7.6 7.9 9.6 6 12 6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5c-3.7 0-6.9 2.1-8.5 4.9Z"/>
                                        <path fill="#FBBC05" d="M12 21.5c2.6 0 4.8-.9 6.4-2.4l-3-2.4c-.8.6-1.9 1-3.4 1-2.6 0-4.8-1.7-5.6-4.1l-3.2 2.5c1.6 3.2 4.9 5.4 8.8 5.4Z"/>
                                        <path fill="#4285F4" d="M21.1 12.2c0-.6-.1-1.1-.2-1.6H12v3.9h5.4c-.3 1.4-1.1 2.5-2.1 3.2l3 2.4c1.8-1.6 2.8-4.1 2.8-7.9Z"/>
                                    </svg>
                                    <span data-i18n="auth.google_login">Log in with Google</span>
                                </a>
                            </form>

                            <p class="nova-login-footer">
                                <span data-i18n="auth.no_account">Belum punya akun?</span>
                                <a href="{{ route('register') }}" data-switch-auth="register" data-i18n="auth.go_signup">Sign Up</a>
                            </p>
                        </div>
                    </div>

                    {{-- VIEW 2: SIGN UP --}}
                    <div class="nova-auth-view nova-auth-view--register" @if($mode !== 'register') aria-hidden="true" inert @endif>
                        <div class="nova-login-form-inner">
                            <div class="nova-login-brand mb-4">
                                <img src="{{ asset('media/logo-name.png') }}" alt="Nova" class="nova-login-brand__logo" />
                            </div>

                            <h1 class="nova-login-title" data-i18n="auth.register_title">Buat Akun Baru</h1>
                            <p class="nova-login-subtitle mb-4" data-i18n="auth.register_subtitle">Lengkapi data diri Anda untuk bergabung dengan Nova</p>

                            @if ($mode === 'register' && $errors->any())
                                <div class="nova-auth-alert nova-auth-alert--danger mb-3" role="alert">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                    <div>
                                        <div class="fw-bold" data-i18n="common.validation_error_title">Validasi Gagal</div>
                                        <div>{{ $errors->first() }}</div>
                                    </div>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('register') }}" id="novaRegisterForm" enctype="multipart/form-data" data-turbo="false" novalidate>
                                @csrf

                                <div class="nova-login-field">
                                    <label for="reg_photo">Foto Profil (Opsional)</label>
                                    <div class="nova-register-photo">
                                        <div class="nova-register-photo__preview" data-photo-preview aria-hidden="true">
                                            <svg data-photo-preview-placeholder width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                                <circle cx="12" cy="7" r="4"/>
                                            </svg>
                                            <img src="" alt="" class="d-none" data-photo-preview-img />
                                        </div>
                                        <div class="nova-register-photo__meta">
                                            <input
                                                type="file"
                                                id="reg_photo"
                                                name="photo"
                                                accept="image/jpeg,image/png,image/webp,image/gif"
                                                class="nova-login-input @if($mode === 'register' && $errors->has('photo')) is-invalid @endif"
                                            />
                                            <div class="nova-register-photo__hint">JPG, PNG, WEBP, atau GIF. Maksimal 5 MB.</div>
                                        </div>
                                    </div>
                                    @if ($mode === 'register')
                                        @error('photo')
                                            <div class="nova-auth-error" role="alert">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="nova-login-field">
                                    <label for="reg_name" data-i18n="auth.full_name">Nama Lengkap</label>
                                    <input
                                        type="text"
                                        id="reg_name"
                                        name="name"
                                        class="nova-login-input @if($mode === 'register' && $errors->has('name')) is-invalid @endif"
                                        placeholder="Alex Rivera"
                                        autocomplete="name"
                                        required
                                        value="{{ $mode === 'register' ? old('name') : '' }}"
                                    />
                                    @if ($mode === 'register')
                                        @error('name')
                                            <div class="nova-auth-error" role="alert">{{ $message }}</div>
                                        @enderror
                                    @endif
                                    <div class="nova-auth-error d-none" data-client-error="reg_name" role="alert"></div>
                                </div>

                                <div class="nova-login-field">
                                    <label for="reg_email" data-i18n="auth.email">Email</label>
                                    <input
                                        type="email"
                                        id="reg_email"
                                        name="email"
                                        class="nova-login-input @if($mode === 'register' && $errors->has('email')) is-invalid @endif"
                                        placeholder="hello@nova.app"
                                        autocomplete="email"
                                        required
                                        value="{{ $mode === 'register' ? old('email') : '' }}"
                                    />
                                    @if ($mode === 'register')
                                        @error('email')
                                            <div class="nova-auth-error" role="alert">{{ $message }}</div>
                                        @enderror
                                    @endif
                                    <div class="nova-auth-error d-none" data-client-error="reg_email" role="alert"></div>
                                </div>

                                <div class="nova-login-field">
                                    <label for="reg_password" data-i18n="auth.password">Password</label>
                                    <input
                                        type="password"
                                        id="reg_password"
                                        name="password"
                                        class="nova-login-input @if($mode === 'register' && $errors->has('password')) is-invalid @endif"
                                        placeholder="••••••••"
                                        autocomplete="new-password"
                                        required
                                    />
                                    <button
                                        type="button"
                                        class="nova-login-eye"
                                        data-toggle-pw="reg_password"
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
                                    @if ($mode === 'register')
                                        @error('password')
                                            <div class="nova-auth-error" role="alert">{{ $message }}</div>
                                        @enderror
                                    @endif
                                    <div class="nova-auth-error d-none" data-client-error="reg_password" role="alert"></div>
                                </div>

                                <div class="nova-login-field">
                                    <label for="reg_password_confirmation" data-i18n="auth.confirm_password">Konfirmasi Password</label>
                                    <input
                                        type="password"
                                        id="reg_password_confirmation"
                                        name="password_confirmation"
                                        class="nova-login-input"
                                        placeholder="••••••••"
                                        autocomplete="new-password"
                                        required
                                    />
                                    <button
                                        type="button"
                                        class="nova-login-eye"
                                        data-toggle-pw="reg_password_confirmation"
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
                                    <div class="nova-auth-error d-none" data-client-error="reg_password_confirmation" role="alert"></div>
                                </div>

                                <div class="nova-login-row justify-content-start mb-4 mt-1">
                                    <label class="nova-login-check text-start align-items-start" for="reg_terms">
                                        <input type="checkbox" id="reg_terms" name="terms" value="1" class="mt-1 flex-shrink-0" {{ old('terms') ? 'checked' : '' }} required />
                                        <span class="lh-sm">
                                            <span data-i18n="auth.agree_terms">Saya menyetujui</span>
                                            <span class="fw-semibold" data-i18n="footer.terms">Terms of Service</span>
                                            <span data-i18n="auth.and">dan</span>
                                            <span class="fw-semibold" data-i18n="footer.privacy">Privacy Policy</span>
                                        </span>
                                    </label>
                                </div>
                                @if ($mode === 'register')
                                    @error('terms')
                                        <div class="nova-auth-error mb-3 mt-n2" role="alert">{{ $message }}</div>
                                    @enderror
                                @endif
                                <div class="nova-auth-error d-none mb-3 mt-n2" data-client-error="reg_terms" role="alert"></div>

                                <div id="novaRegisterNotice" class="nova-auth-notice d-none" role="status"></div>

                                <button type="submit" class="nova-login-btn nova-login-btn--primary" id="novaRegisterSubmit" data-i18n="auth.signup_btn">
                                    Sign Up
                                </button>

                                <a href="{{ route('auth.google') }}" class="nova-login-btn nova-login-btn--google text-decoration-none" data-turbo="false">
                                    <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                        <path fill="#EA4335" d="M12 10.2v3.9h5.4c-.2 1.3-1.5 3.9-5.4 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5 6.8 2.5 2.5 6.8 2.5 12s4.3 9.5 9.5 9.5c5.5 0 9.1-3.9 9.1-9.3 0-.6-.1-1.1-.2-1.6H12Z"/>
                                        <path fill="#34A853" d="M3.5 7.4l3.2 2.3C7.6 7.9 9.6 6 12 6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5c-3.7 0-6.9 2.1-8.5 4.9Z"/>
                                        <path fill="#FBBC05" d="M12 21.5c2.6 0 4.8-.9 6.4-2.4l-3-2.4c-.8.6-1.9 1-3.4 1-2.6 0-4.8-1.7-5.6-4.1l-3.2 2.5c1.6 3.2 4.9 5.4 8.8 5.4Z"/>
                                        <path fill="#4285F4" d="M21.1 12.2c0-.6-.1-1.1-.2-1.6H12v3.9h5.4c-.3 1.4-1.1 2.5-2.1 3.2l3 2.4c1.8-1.6 2.8-4.1 2.8-7.9Z"/>
                                    </svg>
                                    <span data-i18n="auth.google_signup">Sign up with Google</span>
                                </a>
                            </form>

                            <p class="nova-login-footer mt-4">
                                <span data-i18n="auth.have_account">Sudah punya akun?</span>
                                <a href="{{ route('login') }}" data-switch-auth="login" data-i18n="auth.go_login">Log in</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Glassmorphism Login Error Popup Modal (Zero Layout Shift) --}}
    <div
        id="novaAuthErrorModal"
        class="nova-auth-modal {{ $loginErrorMessage ? 'is-open' : '' }}"
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="novaAuthErrorTitle"
        aria-describedby="novaAuthErrorMessage"
        aria-hidden="{{ $loginErrorMessage ? 'false' : 'true' }}"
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
            <p id="novaAuthErrorMessage" class="nova-auth-modal__desc">{{ $loginErrorMessage ?? '' }}</p>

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

    <script>
        (function () {
            // Interactive Live Wallpaper Canvas (Nova Sky & Deep Navy Glass Theme)
            const canvas = document.getElementById('novaLoginCanvas');
            const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (canvas && !reducedMotion) {
                const ctx = canvas.getContext('2d');
                let width = 0;
                let height = 0;
                let pointerX = 0.5;
                let pointerY = 0.5;
                const nodes = [];
                const nodeCount = 34;

                const resize = () => {
                    const dpr = Math.min(window.devicePixelRatio || 1, 2);
                    width = window.innerWidth;
                    height = window.innerHeight;
                    canvas.width = width * dpr;
                    canvas.height = height * dpr;
                    canvas.style.width = width + 'px';
                    canvas.style.height = height + 'px';
                    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                };

                resize();
                window.addEventListener('resize', resize);
                window.addEventListener('pointermove', (e) => {
                    pointerX = e.clientX / Math.max(1, width);
                    pointerY = e.clientY / Math.max(1, height);
                }, { passive: true });

                for (let i = 0; i < nodeCount; i++) {
                    nodes.push({
                        x: Math.random() * width,
                        y: Math.random() * height,
                        vx: (Math.random() - 0.5) * 0.45,
                        vy: (Math.random() - 0.5) * 0.45,
                        r: 2 + Math.random() * 4.5,
                        alpha: 0.18 + Math.random() * 0.38,
                    });
                }

                let tick = 0;
                const render = () => {
                    tick += 0.008;
                    ctx.clearRect(0, 0, width, height);

                    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';

                    // Soft animated wave ribbons
                    for (let w = 0; w < 2; w++) {
                        ctx.beginPath();
                        const baseY = height * (w === 0 ? 0.34 : 0.68) + (pointerY - 0.5) * 24;
                        ctx.moveTo(0, baseY);
                        for (let x = 0; x <= width; x += 28) {
                            const wave = Math.sin(x * 0.004 + tick * (w === 0 ? 1.4 : -1.1) + w) * 32;
                            ctx.lineTo(x, baseY + wave);
                        }
                        ctx.lineTo(width, height);
                        ctx.lineTo(0, height);
                        ctx.closePath();
                        ctx.fillStyle = isDark
                            ? (w === 0 ? 'rgba(28, 77, 141, 0.10)' : 'rgba(73, 136, 196, 0.08)')
                            : (w === 0 ? 'rgba(73, 136, 196, 0.08)' : 'rgba(28, 77, 141, 0.06)');
                        ctx.fill();
                    }

                    // Constellation nodes
                    for (let i = 0; i < nodes.length; i++) {
                        const n = nodes[i];
                        n.x += n.vx + (pointerX - 0.5) * 0.2;
                        n.y += n.vy + (pointerY - 0.5) * 0.2;

                        if (n.x < -20) n.x = width + 20;
                        if (n.x > width + 20) n.x = -20;
                        if (n.y < -20) n.y = height + 20;
                        if (n.y > height + 20) n.y = -20;

                        ctx.beginPath();
                        ctx.arc(n.x, n.y, n.r, 0, Math.PI * 2);
                        ctx.fillStyle = isDark
                            ? `rgba(143, 174, 210, ${n.alpha})`
                            : `rgba(28, 77, 141, ${n.alpha * 0.65})`;
                        ctx.fill();

                        for (let j = i + 1; j < nodes.length; j++) {
                            const m = nodes[j];
                            const dx = n.x - m.x;
                            const dy = n.y - m.y;
                            const dist = Math.hypot(dx, dy);
                            if (dist < 145) {
                                const lineAlpha = (1 - dist / 145) * (isDark ? 0.16 : 0.12);
                                ctx.beginPath();
                                ctx.moveTo(n.x, n.y);
                                ctx.lineTo(m.x, m.y);
                                ctx.strokeStyle = isDark
                                    ? `rgba(73, 136, 196, ${lineAlpha})`
                                    : `rgba(28, 77, 141, ${lineAlpha})`;
                                ctx.lineWidth = 1;
                                ctx.stroke();
                            }
                        }
                    }

                    requestAnimationFrame(render);
                };
                requestAnimationFrame(render);
            }

            const card = document.getElementById('novaAuthCard');
            const loginView = card?.querySelector('.nova-auth-view--login');
            const registerView = card?.querySelector('.nova-auth-view--register');
            const loginUrl = @json(route('login'));
            const registerUrl = @json(route('register'));

            function t(key) {
                return window.NovaI18n ? window.NovaI18n.t(key) : key;
            }

            function setMode(nextMode, pushHistory = false) {
                const target = nextMode === 'register' ? 'register' : 'login';
                if (!card) return;

                card.setAttribute('data-auth-mode', target);

                if (loginView) {
                    const isLogin = target === 'login';
                    loginView.setAttribute('aria-hidden', isLogin ? 'false' : 'true');
                    loginView.inert = !isLogin;
                }
                if (registerView) {
                    const isReg = target === 'register';
                    registerView.setAttribute('aria-hidden', isReg ? 'false' : 'true');
                    registerView.inert = !isReg;
                }

                document.title = target === 'register' ? 'Sign Up — Nova' : 'Log in — Nova';

                if (pushHistory) {
                    const nextUrl = target === 'register' ? registerUrl : loginUrl;
                    if (window.location.pathname !== new URL(nextUrl, window.location.origin).pathname) {
                        window.history.pushState({ authMode: target }, '', nextUrl);
                    }
                }
            }

            // Glassmorphism Login Error Popup Modal
            const authErrorModal = document.getElementById('novaAuthErrorModal');
            const authErrorMsgEl = document.getElementById('novaAuthErrorMessage');
            const authErrorAckBtn = document.getElementById('novaAuthErrorAck');

            function openAuthErrorModal(message) {
                if (!authErrorModal) return;
                if (authErrorMsgEl && message) {
                    authErrorMsgEl.textContent = message;
                }
                authErrorModal.classList.add('is-open');
                authErrorModal.setAttribute('aria-hidden', 'false');
                setTimeout(() => authErrorAckBtn?.focus({ preventScroll: true }), 40);
            }

            function closeAuthErrorModal(restoreFocus = true) {
                if (!authErrorModal || !authErrorModal.classList.contains('is-open')) return;
                authErrorModal.classList.remove('is-open');
                authErrorModal.setAttribute('aria-hidden', 'true');
                if (restoreFocus) {
                    const emailEl = document.getElementById('login_email');
                    const pwEl = document.getElementById('login_password');
                    const target = emailEl && emailEl.value.trim() !== '' ? pwEl : emailEl;
                    target?.focus({ preventScroll: true });
                }
            }

            authErrorModal?.querySelectorAll('[data-auth-modal-close]').forEach((el) => {
                el.addEventListener('click', () => closeAuthErrorModal(true));
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && authErrorModal?.classList.contains('is-open')) {
                    e.preventDefault();
                    closeAuthErrorModal(true);
                }
            });

            if (authErrorModal?.classList.contains('is-open')) {
                setTimeout(() => authErrorAckBtn?.focus({ preventScroll: true }), 50);
            }

            document.querySelectorAll('[data-switch-auth]').forEach((link) => {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    closeAuthErrorModal(false);
                    const mode = this.getAttribute('data-switch-auth');
                    setMode(mode, true);
                    const focusTarget = mode === 'register'
                        ? document.getElementById('reg_name')
                        : document.getElementById('login_email');
                    setTimeout(() => focusTarget?.focus({ preventScroll: true }), 260);
                });
            });

            window.addEventListener('popstate', function (e) {
                const path = window.location.pathname;
                const mode = e.state?.authMode || (path.includes('register') ? 'register' : 'login');
                setMode(mode, false);
            });

            // Foto profil registrasi: tampilkan preview lokal sebelum diunggah
            const regPhotoInput = document.getElementById('reg_photo');
            const regPhotoImg = document.querySelector('[data-photo-preview-img]');
            const regPhotoPlaceholder = document.querySelector('[data-photo-preview-placeholder]');
            let regPhotoUrl = null;

            function resetRegPhotoPreview() {
                if (regPhotoUrl) {
                    URL.revokeObjectURL(regPhotoUrl);
                    regPhotoUrl = null;
                }
                if (regPhotoImg) {
                    regPhotoImg.removeAttribute('src');
                    regPhotoImg.classList.add('d-none');
                }
                regPhotoPlaceholder?.classList.remove('d-none');
            }

            regPhotoInput?.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file || !file.type.startsWith('image/')) {
                    resetRegPhotoPreview();
                    return;
                }

                if (regPhotoUrl) URL.revokeObjectURL(regPhotoUrl);
                regPhotoUrl = URL.createObjectURL(file);

                if (regPhotoImg) {
                    regPhotoImg.src = regPhotoUrl;
                    regPhotoImg.classList.remove('d-none');
                }
                regPhotoPlaceholder?.classList.add('d-none');
            });

            // Password visibility toggles
            document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
                btn.addEventListener('click', function () {
                    const input = document.getElementById(this.dataset.togglePw);
                    if (!input) return;
                    const isPw = input.type === 'password';
                    input.type = isPw ? 'text' : 'password';
                    this.setAttribute('aria-pressed', isPw ? 'true' : 'false');
                    this.setAttribute('aria-label', isPw ? t('auth.hide_password') : t('auth.show_password'));
                    this.querySelector('.eye-open')?.classList.toggle('d-none', isPw);
                    this.querySelector('.eye-closed')?.classList.toggle('d-none', !isPw);
                });
            });

            function setFieldError(inputId, msg) {
                const input = document.getElementById(inputId);
                const errEl = document.querySelector(`[data-client-error="${inputId}"]`);
                if (input && input.type !== 'checkbox') {
                    input.classList.toggle('is-invalid', Boolean(msg));
                }
                if (errEl) {
                    errEl.textContent = msg || '';
                    errEl.classList.toggle('d-none', !msg);
                }
                return !msg;
            }

            const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            // Remember Me email persistence + Login form validation
            const REMEMBER_EMAIL_KEY = 'nova_remember_email';
            const loginForm = document.getElementById('novaLoginForm');
            const loginEmail = document.getElementById('login_email');
            const loginPassword = document.getElementById('login_password');
            const loginRemember = document.getElementById('login_remember');
            const loginSubmit = document.getElementById('novaLoginSubmit');

            if (loginForm && loginForm.dataset.hasOld !== '1') {
                try {
                    const rememberedEmail = localStorage.getItem(REMEMBER_EMAIL_KEY);
                    if (rememberedEmail && loginEmail && loginEmail.value.trim() === '') {
                        loginEmail.value = rememberedEmail;
                        if (loginRemember) loginRemember.checked = true;
                    }
                } catch (_) {}
            }

            [loginEmail, loginPassword].forEach((input) => {
                input?.addEventListener('input', () => input.classList.remove('is-invalid'));
            });

            loginForm?.addEventListener('submit', function (e) {
                const emailVal = loginEmail?.value.trim() || '';
                const pwVal = loginPassword?.value || '';

                const emailMsg = emailVal.length === 0
                    ? t('auth.err_email_required')
                    : (emailRe.test(emailVal) ? '' : t('auth.err_email_invalid'));
                const pwMsg = pwVal.length > 0 ? '' : t('auth.err_password_required');

                const okEmail = setFieldError('login_email', emailMsg);
                const okPw = setFieldError('login_password', pwMsg);

                if (!okEmail || !okPw) {
                    e.preventDefault();
                    openAuthErrorModal(emailMsg || pwMsg);
                    return;
                }

                try {
                    if (loginRemember?.checked) {
                        localStorage.setItem(REMEMBER_EMAIL_KEY, emailVal);
                    } else {
                        localStorage.removeItem(REMEMBER_EMAIL_KEY);
                    }
                } catch (_) {}

                if (loginSubmit) {
                    loginSubmit.disabled = true;
                    loginSubmit.textContent = t('auth.logging_in');
                }
            });

            // Register form validation
            const regForm = document.getElementById('novaRegisterForm');
            const regSubmit = document.getElementById('novaRegisterSubmit');
            regForm?.addEventListener('submit', function (e) {
                const nameVal = document.getElementById('reg_name')?.value.trim() || '';
                const emailVal = document.getElementById('reg_email')?.value.trim() || '';
                const pwVal = document.getElementById('reg_password')?.value || '';
                const pwConfVal = document.getElementById('reg_password_confirmation')?.value || '';
                const termsChecked = document.getElementById('reg_terms')?.checked;

                const okName = setFieldError('reg_name', nameVal.length > 0 ? '' : t('auth.err_name_required'));
                const okEmail = setFieldError('reg_email', emailRe.test(emailVal) ? '' : t('auth.err_email_invalid'));
                const okPw = setFieldError('reg_password', pwVal.length >= 8 ? '' : t('auth.err_password_min'));
                const okConf = setFieldError('reg_password_confirmation', (pwConfVal && pwConfVal === pwVal) ? '' : t('auth.err_password_mismatch'));
                const okTerms = setFieldError('reg_terms', termsChecked ? '' : t('auth.err_terms_required'));

                if (!okName || !okEmail || !okPw || !okConf || !okTerms) {
                    e.preventDefault();
                    return;
                }
                if (regSubmit) {
                    regSubmit.disabled = true;
                    regSubmit.textContent = t('auth.signing_up');
                }
            });

            const loginNotice = document.getElementById('novaLoginNotice');
            document.getElementById('novaForgotLink')?.addEventListener('click', function (e) {
                e.preventDefault();
                if (loginNotice) {
                    loginNotice.textContent = t('auth.forgot_notice');
                    loginNotice.classList.remove('d-none');
                }
            });
        })();
    </script>
</body>

</html>
