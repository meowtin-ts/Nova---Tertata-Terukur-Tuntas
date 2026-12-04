@php
    $mode = ($initialMode ?? 'login') === 'register' ? 'register' : 'login';
    $pageTitle = $mode === 'register' ? 'Sign Up — Nova' : 'Log in — Nova';
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="light" data-bs-theme="light">

<head>
    @include('layouts.head', ['title' => $pageTitle, 'isAuthLayout' => true])
</head>

<body class="nova-login-body">
    <main class="nova-login-page">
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
                                <div class="alert alert-light-success text-start fs-8 py-2 px-3 mb-3 rounded-3" role="status">
                                    {{ session('success') }}
                                </div>
                            @endif

                            <form method="POST" action="{{ route('login') }}" id="novaLoginForm" data-turbo="false" novalidate>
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
                                    @if ($mode === 'login')
                                        @error('email')
                                            <div class="nova-auth-error" role="alert">{{ $message }}</div>
                                        @enderror
                                    @endif
                                    <div class="nova-auth-error d-none" data-client-error="login_email" role="alert"></div>
                                </div>

                                <div class="nova-login-field">
                                    <label for="login_password" data-i18n="auth.password">Password</label>
                                    <input
                                        type="password"
                                        id="login_password"
                                        name="password"
                                        class="nova-login-input @if($mode === 'login' && $errors->has('password')) is-invalid @endif"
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
                                    @if ($mode === 'login')
                                        @error('password')
                                            <div class="nova-auth-error" role="alert">{{ $message }}</div>
                                        @enderror
                                    @endif
                                    <div class="nova-auth-error d-none" data-client-error="login_password" role="alert"></div>
                                </div>

                                <div class="nova-login-row">
                                    <label class="nova-login-check" for="login_remember">
                                        <input type="checkbox" id="login_remember" name="remember" {{ old('remember') ? 'checked' : '' }} />
                                        <span data-i18n="auth.remember_me">Ingat saya</span>
                                    </label>
                                    <a href="#forgot-info" class="nova-login-muted-link" id="novaForgotLink" data-i18n="auth.forgot_password">Lupa password?</a>
                                </div>

                                <div id="novaLoginNotice" class="nova-auth-notice d-none" role="status"></div>

                                <button type="submit" class="nova-login-btn nova-login-btn--primary" id="novaLoginSubmit" data-i18n="auth.login_btn">
                                    Log in
                                </button>

                                {{-- Google login button hidden (backend not configured)
                                <button type="button" class="nova-login-btn nova-login-btn--google" data-google-auth>
                                    <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                        <path fill="#EA4335" d="M12 10.2v3.9h5.4c-.2 1.3-1.5 3.9-5.4 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5 6.8 2.5 2.5 6.8 2.5 12s4.3 9.5 9.5 9.5c5.5 0 9.1-3.9 9.1-9.3 0-.6-.1-1.1-.2-1.6H12Z"/>
                                        <path fill="#34A853" d="M3.5 7.4l3.2 2.3C7.6 7.9 9.6 6 12 6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5c-3.7 0-6.9 2.1-8.5 4.9Z"/>
                                        <path fill="#FBBC05" d="M12 21.5c2.6 0 4.8-.9 6.4-2.4l-3-2.4c-.8.6-1.9 1-3.4 1-2.6 0-4.8-1.7-5.6-4.1l-3.2 2.5c1.6 3.2 4.9 5.4 8.8 5.4Z"/>
                                        <path fill="#4285F4" d="M21.1 12.2c0-.6-.1-1.1-.2-1.6H12v3.9h5.4c-.3 1.4-1.1 2.5-2.1 3.2l3 2.4c1.8-1.6 2.8-4.1 2.8-7.9Z"/>
                                    </svg>
                                    <span data-i18n="auth.google_login">Log in with Google</span>
                                </button>
                                --}}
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

                            <form method="POST" action="{{ route('register') }}" id="novaRegisterForm" data-turbo="false" novalidate>
                                @csrf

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

                                {{-- Google signup button hidden (backend not configured)
                                <button type="button" class="nova-login-btn nova-login-btn--google" data-google-auth>
                                    <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                        <path fill="#EA4335" d="M12 10.2v3.9h5.4c-.2 1.3-1.5 3.9-5.4 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5 6.8 2.5 2.5 6.8 2.5 12s4.3 9.5 9.5 9.5c5.5 0 9.1-3.9 9.1-9.3 0-.6-.1-1.1-.2-1.6H12Z"/>
                                        <path fill="#34A853" d="M3.5 7.4l3.2 2.3C7.6 7.9 9.6 6 12 6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5c-3.7 0-6.9 2.1-8.5 4.9Z"/>
                                        <path fill="#FBBC05" d="M12 21.5c2.6 0 4.8-.9 6.4-2.4l-3-2.4c-.8.6-1.9 1-3.4 1-2.6 0-4.8-1.7-5.6-4.1l-3.2 2.5c1.6 3.2 4.9 5.4 8.8 5.4Z"/>
                                        <path fill="#4285F4" d="M21.1 12.2c0-.6-.1-1.1-.2-1.6H12v3.9h5.4c-.3 1.4-1.1 2.5-2.1 3.2l3 2.4c1.8-1.6 2.8-4.1 2.8-7.9Z"/>
                                    </svg>
                                    <span data-i18n="auth.google_signup">Sign up with Google</span>
                                </button>
                                --}}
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

    <script>
        (function () {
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

            document.querySelectorAll('[data-switch-auth]').forEach((link) => {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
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

            // Login form validation
            const loginForm = document.getElementById('novaLoginForm');
            const loginSubmit = document.getElementById('novaLoginSubmit');
            loginForm?.addEventListener('submit', function (e) {
                const emailVal = document.getElementById('login_email')?.value.trim() || '';
                const pwVal = document.getElementById('login_password')?.value || '';

                const okEmail = setFieldError('login_email', emailRe.test(emailVal) ? '' : t('auth.err_email_invalid'));
                const okPw = setFieldError('login_password', pwVal.length > 0 ? '' : t('auth.err_password_min'));

                if (!okEmail || !okPw) {
                    e.preventDefault();
                    return;
                }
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
            const regNotice = document.getElementById('novaRegisterNotice');

            document.getElementById('novaForgotLink')?.addEventListener('click', function (e) {
                e.preventDefault();
                if (loginNotice) {
                    loginNotice.textContent = t('auth.forgot_notice');
                    loginNotice.classList.remove('d-none');
                }
            });

            document.querySelectorAll('[data-google-auth]').forEach((btn) => {
                btn.addEventListener('click', function () {
                    const targetNotice = this.closest('.nova-auth-view--register') ? regNotice : loginNotice;
                    if (targetNotice) {
                        targetNotice.textContent = t('auth.google_notice');
                        targetNotice.classList.remove('d-none');
                    }
                });
            });
        })();
    </script>
</body>

</html>
