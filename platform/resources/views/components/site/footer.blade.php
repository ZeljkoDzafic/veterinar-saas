<footer>
    <div class="wrap">
        <div>
            <span class="mv-wordmark"><span class="mv-wordmark-text"><span class="mv-wordmark-moj">Moj</span><span class="mv-wordmark-vet">Veterinar</span></span></span>
            <p style="margin-top:.6rem">{{ __('app.footer_note') }}</p>
        </div>
        <nav aria-label="{{ __('app.footer_privacy') }}">
            <a href="{{ route('how-it-works') }}">{{ __('app.nav_how') }}</a><a href="{{ route('pricing') }}">{{ __('app.nav_pricing') }}</a><a href="{{ route('owner-request.form') }}">{{ __('app.footer_privacy') }}</a><a href="{{ route('public.api-docs') }}">{{ __('app.footer_api') }}</a><a href="/practice">{{ __('app.staff_login') }}</a>
        </nav>
        <nav class="legal-links" aria-label="{{ __('legal.footer_label') }}">
            <x-legal.links />
        </nav>
    </div>
</footer>
