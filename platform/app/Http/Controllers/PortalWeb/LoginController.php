<?php

namespace App\Http\Controllers\PortalWeb;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetUiLocale;
use App\Jobs\DeliverPortalOtp;
use App\Models\Owner;
use App\Support\Audit\AuditLogger;
use App\Support\Auth\OtpStore;
use App\Support\Portal\PortalSession;
use App\Support\Tenancy\SystemContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Owner web login (spec 007, ADR-0018): phone number + one-time code (delivered over the channel cascade, spec 008), then a server-side session.
 * Same protections as the API login (ADR-0016): the answer to "send code" is identical for known
 * and unknown phones, per-phone and per-day send caps are SHARED with the API, the code is a hashed,
 * expiring, attempt-limited one-time value, failures are audited without the phone number.
 * The cross-practice phone lookup (PortalSession) and the audit insert run in SystemContext only for
 * those calls; the request itself is an ordinary one.
 */
class LoginController extends Controller
{
    public function __construct(
        private readonly OtpStore $otp,
        private readonly AuditLogger $audit,
        private readonly PortalSession $portal,
    ) {}

    public function form(Request $request): View|RedirectResponse
    {
        if ($this->portal->resolve($request) !== null) {
            return redirect()->route('portal.home');
        }
        if ($this->portal->needsChoice($request)) {
            return redirect()->route('portal.choose');
        }

        return view('portal.login');
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $validated = $request->validate(['phone' => ['required', 'string', 'regex:/^[0-9+\s\-()]{6,30}$/']]);
        $phone = $this->normalize($validated['phone']);

        $key = 'portal_otp:'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->withInput()->withErrors(['phone' => __('portal_web.login.too_many')]);
        }
        RateLimiter::hit($key, 600);

        $daily = (int) config('portal.otp.daily_limit_per_phone');
        if ($daily > 0) {
            $dailyKey = 'portal_otp_day:'.hash('sha256', $phone);
            if (RateLimiter::tooManyAttempts($dailyKey, $daily)) {
                return back()->withInput()->withErrors(['phone' => __('portal_web.login.too_many')]);
            }
            RateLimiter::hit($dailyKey, 86400);
        }

        // Unknown phones, owners without a portal account and inactive owners all answer identically.
        $owners = $this->portal->ownersByPhone($phone);
        if ($owners !== []) {
            DeliverPortalOtp::dispatch($phone, $this->otp->issue('portal_web', $phone), array_map(fn (Owner $o) => (int) $o->getKey(), $owners));
        }
        $request->session()->put(PortalSession::PENDING_PHONE, $phone);

        return redirect()->route('portal.code')->with('status', __('portal_web.login.sent'));
    }

    public function codeForm(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has(PortalSession::PENDING_PHONE)) {
            return redirect()->route('portal.login');
        }

        return view('portal.code');
    }

    public function verify(Request $request): RedirectResponse
    {
        $phone = $request->session()->get(PortalSession::PENDING_PHONE);
        if (! is_string($phone) || $phone === '') {
            return redirect()->route('portal.login');
        }
        $validated = $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{6}$/']]);

        $verifyKey = 'portal_web_verify:'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($verifyKey, 10)) {
            return back()->withErrors(['code' => __('portal_web.login.too_many')]);
        }
        RateLimiter::hit($verifyKey, 600);

        $owners = $this->portal->ownersByPhone($phone);
        // Verify even without owners so timing and message do not reveal whether the account exists.
        $valid = $this->otp->verify('portal_web', $phone, $validated['code']);

        if ($owners === [] || ! $valid) {
            SystemContext::run(fn () => $this->audit->record('portal.web_otp_failed', null, ['phone_hash' => hash_hmac('sha256', $phone, (string) config('app.key'))], organizationId: null, entityType: 'portal'));

            return back()->withErrors(['code' => __('portal_web.login.invalid_code')]);
        }

        $ids = array_map(fn (Owner $o) => (int) $o->getKey(), $owners);
        RateLimiter::clear($verifyKey);
        $this->portal->begin($request, $ids);

        if (count($owners) === 1) {
            $this->recordLogin($owners[0]);

            return redirect()->intended(route('portal.home'));
        }

        return redirect()->route('portal.choose');
    }

    public function choose(Request $request): View|RedirectResponse
    {
        if (! $this->portal->alive($request)) {
            return redirect()->route('portal.login');
        }

        return view('portal.choose', ['choices' => $this->portal->choices($request), 'current' => (int) $request->session()->get(PortalSession::OWNER, 0)]);
    }

    public function select(Request $request): RedirectResponse
    {
        if (! $this->portal->alive($request)) {
            return redirect()->route('portal.login');
        }
        $validated = $request->validate(['owner' => ['required', 'integer']]);
        $ownerId = (int) $validated['owner'];
        if (! $this->portal->select($request, $ownerId)) {
            return back()->withErrors(['owner' => __('portal_web.choose.invalid')]);
        }

        $owner = $this->portal->resolve($request);
        if ($owner !== null) {
            $this->recordLogin($owner);
        }

        return redirect()->route('portal.home');
    }

    public function logout(Request $request): RedirectResponse
    {
        $owner = $this->portal->resolve($request);
        if ($owner !== null) {
            SystemContext::run(fn () => $this->audit->record('portal.web_logout', $owner, ['owner_id' => $owner->id], organizationId: $owner->organization_id, entityType: 'owners', entityId: $owner->id));
        }
        $this->portal->end($request);

        return redirect()->route('portal.login')->with('status', __('portal_web.login.logged_out'));
    }

    public function locale(Request $request, string $lang): RedirectResponse
    {
        $locale = SetUiLocale::normalize($lang);
        abort_if($locale === null, 404);
        $request->session()->put('ui_locale', $locale);

        return redirect()->back(fallback: route('portal.home'));
    }

    private function recordLogin(Owner $owner): void
    {
        SystemContext::run(fn () => $this->audit->record('portal.web_login', $owner, ['owner_id' => $owner->id], organizationId: $owner->organization_id, entityType: 'owners', entityId: $owner->id));
    }

    private function normalize(string $phone): string
    {
        return preg_replace('/[\s\-()]/', '', $phone) ?? $phone;
    }
}
