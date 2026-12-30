@if (session()->pull('nova_show_login_splash'))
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
                <span class="nova-splash__halo"></span>
                <img src="{{ asset('media/icon.png') }}" alt="Nova" class="nova-splash__mark nova-logo-for-light" />
                <img src="{{ asset('media/icon-on-dark.png') }}" alt="Nova" class="nova-splash__mark nova-logo-for-dark" />
                <div class="nova-splash__brand">Nova</div>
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
