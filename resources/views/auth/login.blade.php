<!DOCTYPE html>
<html lang="id">

<head>
    @include('layouts.head', ['title' => 'Login'])
</head>

<body class="nova-login-body">
    <main class="nova-login-page">
        <div class="nova-login-domain-chip" aria-hidden="true">
            <span class="nova-login-domain-chip__dot">N</span>
            <span>nova.workspace</span>
        </div>

        <section class="nova-login-card" aria-label="Halaman Login">
            {{-- Panel Kiri: Ilustrasi 3D (Pasang aset asli di public/media/auth/login-3d.png) --}}
            <figure class="nova-login-art mb-0" aria-hidden="true">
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
            </figure>

            {{-- Panel Kanan: Form Login --}}
            <div class="nova-login-form-col">
                <div class="nova-login-form-inner">
                    <div class="nova-login-brand">
                        <span class="nova-login-brand__mark" aria-hidden="true">••</span>
                        <span>Nova</span>
                    </div>

                    <h1 class="nova-login-title">Welcome Back!</h1>
                    <p class="nova-login-subtitle">Enter Your Details Below</p>

                    <form method="POST" action="/login" id="novaLoginForm">
                        @csrf

                        <div class="nova-login-field">
                            <label for="email">Email</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="nova-login-input @error('email') is-invalid @enderror"
                                placeholder="hello@nova.app"
                                autocomplete="email"
                                required
                                value="{{ old('email') }}"
                            />
                            @error('email')
                                <div class="text-danger fs-8 mt-1 fw-medium" role="alert">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <div class="nova-login-field">
                            <label for="password">Password</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="nova-login-input @error('password') is-invalid @enderror"
                                placeholder="••••••••"
                                autocomplete="current-password"
                                required
                            />
                            <button
                                type="button"
                                class="nova-login-eye"
                                id="novaTogglePassword"
                                aria-label="Tampilkan password"
                                aria-pressed="false"
                            >
                                <svg id="novaEyeOpen" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg id="novaEyeClosed" class="d-none" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                    <line x1="2" x2="22" y1="2" y2="22"/>
                                </svg>
                            </button>
                            @error('password')
                                <div class="text-danger fs-8 mt-1 fw-medium" role="alert">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <div class="nova-login-row">
                            <label class="nova-login-check" for="remember">
                                <input type="checkbox" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }} />
                                <span>Remember me</span>
                            </label>
                            <a
                                href="#forgot-info"
                                class="nova-login-muted-link"
                                id="novaForgotLink"
                            >Forgot password?</a>
                        </div>

                        <div id="novaLoginNotice" class="d-none text-start rounded-3 px-3 py-2 mb-3 fs-8" style="background: #f4f4f6; color: #52525b;" role="status"></div>

                        <button type="submit" class="nova-login-btn nova-login-btn--primary" id="novaLoginSubmit">
                            Log in
                        </button>

                        <button type="button" class="nova-login-btn nova-login-btn--google" id="novaGoogleLoginBtn">
                            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#EA4335" d="M12 10.2v3.9h5.4c-.2 1.3-1.5 3.9-5.4 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5 6.8 2.5 2.5 6.8 2.5 12s4.3 9.5 9.5 9.5c5.5 0 9.1-3.9 9.1-9.3 0-.6-.1-1.1-.2-1.6H12Z"/>
                                <path fill="#34A853" d="M3.5 7.4l3.2 2.3C7.6 7.9 9.6 6 12 6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5c-3.7 0-6.9 2.1-8.5 4.9Z"/>
                                <path fill="#FBBC05" d="M12 21.5c2.6 0 4.8-.9 6.4-2.4l-3-2.4c-.8.6-1.9 1-3.4 1-2.6 0-4.8-1.7-5.6-4.1l-3.2 2.5c1.6 3.2 4.9 5.4 8.8 5.4Z"/>
                                <path fill="#4285F4" d="M21.1 12.2c0-.6-.1-1.1-.2-1.6H12v3.9h5.4c-.3 1.4-1.1 2.5-2.1 3.2l3 2.4c1.8-1.6 2.8-4.1 2.8-7.9Z"/>
                            </svg>
                            <span>Log in with Google</span>
                        </button>
                    </form>

                    <p class="nova-login-footer">
                        Don't have an account? <a href="/register">Sign Up</a>
                    </p>
                </div>
            </div>
        </section>
    </main>

    <script>
        (function () {
            const toggleBtn = document.getElementById('novaTogglePassword');
            const passwordInput = document.getElementById('password');
            const eyeOpen = document.getElementById('novaEyeOpen');
            const eyeClosed = document.getElementById('novaEyeClosed');
            const form = document.getElementById('novaLoginForm');
            const submitBtn = document.getElementById('novaLoginSubmit');
            const notice = document.getElementById('novaLoginNotice');
            const forgotLink = document.getElementById('novaForgotLink');
            const googleBtn = document.getElementById('novaGoogleLoginBtn');

            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', function () {
                    const isPassword = passwordInput.type === 'password';
                    passwordInput.type = isPassword ? 'text' : 'password';
                    toggleBtn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
                    toggleBtn.setAttribute('aria-label', isPassword ? 'Sembunyikan password' : 'Tampilkan password');
                    eyeOpen.classList.toggle('d-none', isPassword);
                    eyeClosed.classList.toggle('d-none', !isPassword);
                });
            }

            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Logging in...';
                });
            }

            function showNotice(msg) {
                if (!notice) return;
                notice.textContent = msg;
                notice.classList.remove('d-none');
            }

            if (forgotLink) {
                forgotLink.addEventListener('click', function (e) {
                    e.preventDefault();
                    showNotice('Silakan hubungi administrator untuk mereset password akun Anda.');
                });
            }

            if (googleBtn) {
                googleBtn.addEventListener('click', function () {
                    showNotice('Login dengan Google belum diaktifkan pada server ini. Gunakan email dan password.');
                });
            }
        })();
    </script>
</body>

</html>
