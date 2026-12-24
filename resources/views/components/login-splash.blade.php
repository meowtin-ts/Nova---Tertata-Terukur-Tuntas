@if (session()->pull('nova_show_login_splash'))
    <div
        id="novaLoginSplash"
        class="nova-splash"
        role="dialog"
        aria-modal="true"
        aria-label="Nova Welcome"
        data-user-name="{{ $splashUserName }}"
    >
        <div class="nova-splash__ornaments" aria-hidden="true">
            <span class="nova-splash__orn nova-splash__orn--candi"></span>
            <span class="nova-splash__orn nova-splash__orn--meru"></span>
            <span class="nova-splash__orn nova-splash__orn--penjor nova-splash__orn--penjor-left"></span>
            <span class="nova-splash__orn nova-splash__orn--penjor nova-splash__orn--penjor-right"></span>
            <span class="nova-splash__orn nova-splash__orn--topeng"></span>
            <span class="nova-splash__orn nova-splash__orn--barong"></span>
            <span class="nova-splash__orn nova-splash__orn--poleng"></span>
            <span class="nova-splash__spark nova-splash__spark--1"></span>
            <span class="nova-splash__spark nova-splash__spark--2"></span>
            <span class="nova-splash__spark nova-splash__spark--3"></span>
            <span class="nova-splash__spark nova-splash__spark--4"></span>
            <span class="nova-splash__spark nova-splash__spark--5"></span>
            <span class="nova-splash__spark nova-splash__spark--6"></span>
        </div>

        <button
            type="button"
            id="novaSplashSkip"
            class="nova-splash__skip"
            data-i18n="splash.skip"
        >Lewati</button>

        <div class="nova-splash__center">
            <div class="nova-splash__logo" aria-hidden="true">
                <span class="nova-splash__halo"></span>
                <img src="{{ asset('media/icon.png') }}" alt="Nova" class="nova-splash__mark" />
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
