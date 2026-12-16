<script>
window.__novaPageHandlers = window.__novaPageHandlers || {};
window.__novaPageHandlers['auth'] = function (pageEl) {
    const readPageConfig = (el) => {
        const raw = el?.dataset?.novaConfig;
        if (!raw) return {};
        try { return JSON.parse(raw); } catch (_) { return {}; }
    };

    const config = readPageConfig(pageEl);
    const canvas = document.getElementById('novaLoginCanvas');
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (canvas && !reducedMotion && canvas.dataset.novaCanvasInit !== 'true') {
        canvas.dataset.novaCanvasInit = 'true';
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
            canvas.style.width = `${width}px`;
            canvas.style.height = `${height}px`;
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
                    const dist = Math.hypot(n.x - m.x, n.y - m.y);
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
    if (!card || card.dataset.novaPageInit === 'true') return;
    card.dataset.novaPageInit = 'true';

    const loginView = card.querySelector('.nova-auth-view--login');
    const registerView = card.querySelector('.nova-auth-view--register');
    const loginUrl = config.loginUrl || '/login';
    const registerUrl = config.registerUrl || '/register';
    const t = (key) => (window.NovaI18n ? window.NovaI18n.t(key) : key);

    function setMode(nextMode, pushHistory = false) {
        const target = nextMode === 'register' ? 'register' : 'login';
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

    window.addEventListener('popstate', (e) => {
        const path = window.location.pathname;
        const mode = e.state?.authMode || (path.includes('register') ? 'register' : 'login');
        setMode(mode, false);
    });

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

    loginForm?.addEventListener('submit', (e) => {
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

    const regForm = document.getElementById('novaRegisterForm');
    const regSubmit = document.getElementById('novaRegisterSubmit');
    regForm?.addEventListener('submit', (e) => {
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
    document.getElementById('novaForgotLink')?.addEventListener('click', (e) => {
        e.preventDefault();
        if (loginNotice) {
            loginNotice.textContent = t('auth.forgot_notice');
            loginNotice.classList.remove('d-none');
        }
    });
}
</script>
