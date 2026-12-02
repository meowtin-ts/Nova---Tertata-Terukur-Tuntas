@if (session()->pull('nova_show_login_splash'))
    @php
        $splashUserName = auth()->user()->name ?? 'User';
    @endphp
    <div
        id="novaLoginSplash"
        class="nova-splash"
        role="dialog"
        aria-modal="true"
        aria-label="Nova Welcome"
        data-user-name="{{ $splashUserName }}"
    >
        <button
            type="button"
            id="novaSplashSkip"
            class="nova-splash__skip"
            data-i18n="splash.skip"
        >Lewati</button>

        <div class="nova-splash__center">
            <div class="nova-splash__logo" aria-hidden="true">
                <span class="nova-splash__mark">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 17L10 7L14 14L20 5" />
                    </svg>
                </span>
                <span class="nova-splash__brand">Nova</span>
            </div>

            <div class="nova-splash__stage" aria-live="polite" aria-atomic="true">
                <p id="novaSplashGreeting" class="nova-splash__greeting is-visible"></p>
                <p id="novaSplashPersonal" class="nova-splash__personal"></p>
            </div>

            <div class="nova-splash__bar" aria-hidden="true">
                <span class="nova-splash__bar-fill" id="novaSplashBarFill"></span>
            </div>
        </div>
    </div>
@endif
