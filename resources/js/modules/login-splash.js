import { NovaI18n } from './i18n.js';
import { NovaMusicPlayer } from './music-player.js';

/* =========================================================
   0.6 POST-LOGIN SPLASH SCREEN
   ========================================================= */
export const NovaLoginSplash = {
    timers: [],
    isClosing: false,
    keyDownHandler: null,

    clearTimers() {
        while (this.timers.length > 0) {
            clearTimeout(this.timers.pop());
        }
        if (this.keyDownHandler) {
            document.removeEventListener('keydown', this.keyDownHandler);
            this.keyDownHandler = null;
        }
    },

    schedule(fn, ms) {
        const id = setTimeout(fn, ms);
        this.timers.push(id);
        return id;
    },

    dismiss(splashEl) {
        if (!splashEl || this.isClosing) return;
        this.isClosing = true;
        this.clearTimers();
        splashEl.classList.add('is-leaving');
        const removeDelay = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 160 : 420;
        this.schedule(() => {
            splashEl.remove();
            this.isClosing = false;
        }, removeDelay);
    },

    init() {
        const splashEl = document.getElementById('novaLoginSplash');
        if (!splashEl || splashEl.dataset.novaSplashInit === 'true') return;
        splashEl.dataset.novaSplashInit = 'true';
        this.isClosing = false;
        this.clearTimers();

        // Resume/start music immediately during splash if previously enabled
        NovaMusicPlayer.tryResumeIfEnabled();

        const greetingEl = document.getElementById('novaSplashGreeting');
        const personalEl = document.getElementById('novaSplashPersonal');
        const skipBtn = document.getElementById('novaSplashSkip');
        const barFill = document.getElementById('novaSplashBarFill');
        const userName = (splashEl.dataset.userName || 'User').trim();
        const lang = NovaI18n.getLang();
        const reducedMotion = Boolean(window.matchMedia?.('(prefers-reduced-motion: reduce)').matches);

        const greetingsByLang = {
            id: ['Selamat datang', 'Welcome', 'Wilujeng sumping', '환영합니다', '欢迎'],
            en: ['Welcome', 'Hello', 'Selamat datang', 'Wilujeng sumping', '환영합니다'],
            su: ['Wilujeng sumping', 'Sampurasun', 'Welcome', 'Selamat datang', '환영합니다'],
        };
        const baseGreetings = greetingsByLang[lang] || greetingsByLang.id;

        const personalGreeting = NovaI18n.t('splash.welcome_user', { name: userName });
        if (personalEl) {
            personalEl.textContent = personalGreeting;
        }

        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                this.dismiss(splashEl);
            }
        };
        this.keyDownHandler = onKeyDown;
        document.addEventListener('keydown', onKeyDown);

        skipBtn?.addEventListener('click', () => {
            this.dismiss(splashEl);
        });

        if (reducedMotion) {
            if (greetingEl) {
                greetingEl.textContent = '';
                greetingEl.classList.remove('is-visible');
            }
            personalEl?.classList.add('is-visible');
            if (barFill) barFill.style.transform = 'scaleX(1)';
            this.schedule(() => {
                document.removeEventListener('keydown', onKeyDown);
                this.dismiss(splashEl);
            }, 1600);
            return;
        }

        if (barFill) {
            requestAnimationFrame(() => {
                barFill.classList.add('is-running');
            });
        }

        const stepMs = 290;
        if (greetingEl) {
            greetingEl.textContent = baseGreetings[0];
            greetingEl.classList.add('is-visible');

            baseGreetings.slice(1).forEach((word, idx) => {
                const startAt = (idx + 1) * stepMs;
                this.schedule(() => {
                    greetingEl.classList.remove('is-visible');
                    greetingEl.classList.add('is-exiting');
                    this.schedule(() => {
                        greetingEl.textContent = word;
                        greetingEl.classList.remove('is-exiting');
                        void greetingEl.offsetWidth;
                        greetingEl.classList.add('is-visible');
                    }, 110);
                }, startAt);
            });
        }

        const personalStart = baseGreetings.length * stepMs + 60;
        this.schedule(() => {
            if (greetingEl) {
                greetingEl.classList.remove('is-visible');
                greetingEl.classList.add('is-exiting');
            }
            this.schedule(() => {
                personalEl?.classList.add('is-visible');
            }, 130);
        }, personalStart);

        this.schedule(() => {
            document.removeEventListener('keydown', onKeyDown);
            this.dismiss(splashEl);
        }, personalStart + 1250);
    },
};

