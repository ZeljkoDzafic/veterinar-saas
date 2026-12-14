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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Owner web login (spec 007, ADR-0018): registered password or one-time code (channel cascade, spec 008), then a server-side session.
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

    public function startRegistration(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $email = mb_strtolower($data['email']);
        $key = 'portal_enroll:'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->withErrors(['email' => __('portal_web.login.too_many')]);
        }
        RateLimiter::hit($key, 600);
        // A shared address cannot identify a practice. Fall back to the existing phone flow.
        $matches = SystemContext::run(fn () => Owner::withoutGlobalScopes()
            ->whereRaw('lower(email) = ?', [$email])->where('is_active', true)
            ->whereNull('deleted_at')->whereNull('anonymized_at')->limit(2)->get());
        $owner = $matches->count() === 1 ? $matches->first() : null;
        $subject = 'registration:'.bin2hex(random_bytes(24));
        $request->session()->put(PortalSession::PENDING_PHONE, $subject);
        $request->session()->put('portal.registration', [$owner?->id, $email]);
        $code = $this->otp->issue('portal_web', $subject);
        $destination = $this->normalize((string) $owner?->phone);
        if ($owner !== null && $this->allowCode($destination !== '' ? $destination : $key)) {
            DeliverPortalOtp::dispatch((string) $owner->phone, $code, [(int) $owner->id]);
        }

        return redirect()->route('portal.code')->with('status', __('portal_web.account.sent'));
    }

    private function allowCode(string $phone): bool
    {
        $key = 'portal_otp:'.hash('sha256', $phone);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return false;
        }
        RateLimiter::hit($key, 600);

        $daily = (int) config('portal.otp.daily_limit_per_phone');
        if ($daily > 0) {
            $dailyKey = 'portal_otp_day:'.hash('sha256', $phone);
            if (RateLimiter::tooManyAttempts($dailyKey, $daily)) {
                return false;
            }
            RateLimiter::hit($dailyKey, 86400);
        }

        return true;
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $validated = $request->validate(['phone' => ['required', 'string', 'regex:/^[0-9+\s\-()]{6,30}$/']]);
        $phone = $this->normalize($validated['phone']);

        if (! $this->allowCode($phone)) {
            return back()->withInput()->withErrors(['phone' => __('portal_web.login.too_many')]);
        }

        // Unknown phones, owners without a portal account and inactive owners all answer identically.
        $owners = $this->portal->ownersByPhone($phone);
        if ($owners !== []) {
            DeliverPortalOtp::dispatch($phone, $this->otp->issue('portal_web', $phone), array_map(fn (Owner $o) => (int) $o->getKey(), $owners));
        }
        $request->session()->forget('portal.registration');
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

        $registration = $request->session()->get('portal.registration');
        $owners = is_array($registration)
            ? SystemContext::run(fn () => Owner::withoutGlobalScopes()
                ->whereKey($registration[0])->whereRaw('lower(email) = ?', [$registration[1]])
                ->where('is_active', true)->whereNull('deleted_at')->whereNull('anonymized_at')->get()->all())
            : $this->portal->ownersByPhone($phone);
        // Verify even without owners so timing and message do not reveal whether the account exists.
        $valid = $this->otp->verify('portal_web', $phone, $validated['code']);

        if ($owners === [] || ! $valid) {
            SystemContext::run(fn () => $this->audit->record('portal.web_otp_failed', null, ['phone_hash' => hash_hmac('sha256', $phone, (string) config('app.key'))], organizationId: null, entityType: 'portal'));

            return back()->withErrors(['code' => __('portal_web.login.invalid_code')]);
        }

        if (is_array($registration)) {
            $request->session()->put('url.intended', route('portal.register'));
        }
        RateLimiter::clear($verifyKey);
        $request->session()->put('portal.code_at', now()->getTimestamp());

        return $this->signIn($request, $owners);
    }

    public function register(Request $request): View
    {
        return view('portal.register', ['verified' => $this->recentCode($request)]);
    }

    private function recentCode(Request $request): bool
    {
        return (int) $request->session()->get('portal.code_at', 0) > now()->subMinutes(10)->getTimestamp();
    }

    private function credential(Owner $owner, string $password): string
    {
        // Bind to the exact owner and contact details. A changed address cannot inherit a password.
        return hash_hmac('sha256', serialize([$owner->id, $owner->organization_id, $owner->email, $owner->phone, $password]), (string) config('app.key'));
    }

    public function savePassword(Request $request): RedirectResponse
    {
        $owner = $request->user();
        abort_unless($owner instanceof Owner && $this->recentCode($request), 403);
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'max:128', 'confirmed'],
            'accept_legal' => ['accepted'],
        ], ['accept_legal.accepted' => __('legal.register_required')]);
        if (mb_strtolower($data['email']) !== mb_strtolower((string) $owner->email)) {
            return back()->withErrors(['email' => __('portal_web.account.mismatch')]);
        }

        $hash = Hash::make($this->credential($owner, $data['password']));
        SystemContext::run(fn () => DB::transaction(function () use ($owner, $hash) {
            $updated = DB::table('owners')->where('organization_id', $owner->organization_id)
                ->where('id', $owner->id)->where('email', $owner->email)->where('phone', $owner->phone)
                ->where('is_active', true)->whereNull('deleted_at')->whereNull('anonymized_at')
                ->update(['portal_password_hash' => $hash]);
            abort_unless($updated === 1, 403);
            $this->audit->record('portal.web_password_set', $owner, ['owner_id' => $owner->id], organizationId: $owner->organization_id, entityType: 'owners', entityId: $owner->id);
            // Dokaz pristanka (docs/LEGAL.md): verzija paketa dokumenata i vrijeme, u append-only audit zapisu.
            $this->audit->record('portal.legal_accepted', $owner, [
                'owner_id' => $owner->id,
                'legal_version' => (string) config('legal.version'),
                'documents' => ['terms', 'privacy'],
                'accepted_at' => now()->toIso8601String(),
            ], organizationId: $owner->organization_id, entityType: 'owners', entityId: $owner->id);
        }));
        $request->session()->forget('portal.code_at');

        return redirect()->route('portal.home')->with('status', __('portal_web.account.saved'));
    }

    public function passwordLogin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:128'],
        ]);
        $email = mb_strtolower($data['email']);
        $key = 'portal_password:'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => __('portal_web.login.too_many')]);
        }
        RateLimiter::hit($key, 600);

        // Only records for which the password was explicitly set and matches are eligible.
        $candidates = SystemContext::run(fn () => Owner::withoutGlobalScopes()
            ->whereRaw('lower(email) = ?', [$email])->whereNotNull('portal_password_hash')
            ->where('is_active', true)->whereNull('deleted_at')->whereNull('anonymized_at')
            ->orderBy('id')->get());
        if ($candidates->isEmpty()) {
            Hash::make(hash('sha256', $data['password']));
        }
        $owners = $candidates->filter(fn (Owner $owner) => Hash::check(
            $this->credential($owner, $data['password']), $owner->getAttribute('portal_password_hash')
        ))->values()->all();
        if ($owners === []) {
            SystemContext::run(fn () => $this->audit->record('portal.web_password_failed', null, [], organizationId: null, entityType: 'portal'));

            return back()->withErrors(['email' => __('portal_web.account.invalid')]);
        }
        RateLimiter::clear($key);
        $request->session()->forget('portal.code_at');

        return $this->signIn($request, $owners);
    }

    /** @param array<int, Owner> $owners */
    private function signIn(Request $request, array $owners): RedirectResponse
    {
        $ids = array_map(fn (Owner $o) => (int) $o->getKey(), $owners);
        $request->session()->forget('portal.registration');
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

        return redirect()->intended(route('portal.home'));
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
