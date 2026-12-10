<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RequireStaffMfa;
use App\Mail\StaffMfaCodeMail;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Auth\OtpStore;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use PragmaRX\Google2FA\Google2FA;

/**
 * Staff second factor: email one-time code, or TOTP once the user has enrolled one (A-04).
 * Codes are verified against a hash with expiry and an attempt cap (App\Support\Auth\OtpStore);
 * TOTP secrets are encrypted at rest (users.totp_secret cast).
 */
class MfaController extends Controller
{
    public function __construct(
        private readonly OtpStore $otp,
        private readonly AuditLogger $audit,
        private readonly Google2FA $google2fa,
        private readonly TenantContext $tenants,
    ) {}

    public function challenge(Request $request): View|RedirectResponse
    {
        $user = $this->user($request);
        if ($this->verified($request, $user)) {
            return redirect()->to($this->intended($request));
        }

        if (! $user->hasTotp() && ! $request->session()->get('mfa_code_sent')) {
            $this->sendEmailCode($request, $user);
        }

        return view('auth.mfa-challenge', ['totp' => $user->hasTotp(), 'email' => $this->maskEmail($user->email)]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|size:6']);
        $user = $this->user($request);

        $ok = $user->hasTotp()
            ? $this->google2fa->verifyKey((string) $user->totp_secret, $request->string('code')->toString(), 1)
            : $this->otp->verify('staff_mfa', (string) $user->getKey(), $request->string('code')->toString());

        if (! $ok) {
            $this->audit->record('mfa.failed', null, ['method' => $user->hasTotp() ? 'totp' : 'email'], organizationId: null, entityType: 'auth');

            return back()->withErrors(['code' => 'Nevažeći ili istekao kod.']);
        }

        $request->session()->regenerate();
        $request->session()->put(RequireStaffMfa::SESSION_KEY, (string) $user->getKey());
        $request->session()->forget('mfa_code_sent');
        $this->audit->record('mfa.verified', null, ['method' => $user->hasTotp() ? 'totp' : 'email'], organizationId: null, entityType: 'auth');

        return redirect()->to($this->intended($request));
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        if (! $user->hasTotp()) {
            $this->sendEmailCode($request, $user);
        }

        return back()->with('status', 'Novi kod je poslan.');
    }

    /** Enrolment step 1: show the secret (the user adds it to an authenticator app). */
    public function totpSetup(Request $request): View
    {
        $user = $this->user($request);
        $secret = $request->session()->get('mfa_totp_pending') ?? $this->google2fa->generateSecretKey();
        $request->session()->put('mfa_totp_pending', $secret);

        return view('auth.mfa-totp-setup', [
            'secret' => $secret,
            'uri' => $this->google2fa->getQRCodeUrl((string) config('app.name'), $user->email, $secret),
        ]);
    }

    /** Enrolment step 2: confirm with a code generated from the new secret. */
    public function totpConfirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|size:6']);
        $user = $this->user($request);
        $secret = (string) $request->session()->get('mfa_totp_pending');

        if ($secret === '' || ! $this->google2fa->verifyKey($secret, $request->string('code')->toString(), 1)) {
            return back()->withErrors(['code' => 'Nevažeći kod.']);
        }

        $user->forceFill(['totp_secret' => $secret, 'totp_confirmed_at' => now()])->save();
        $request->session()->forget('mfa_totp_pending');
        $this->audit->record('mfa.totp_enrolled', null, [], organizationId: null, entityType: 'auth');

        return redirect()->to($this->intended($request))->with('status', 'Aplikacija za provjeru je uključena.');
    }

    private function sendEmailCode(Request $request, User $user): void
    {
        $ttl = (int) config('auth.staff_mfa.code_ttl_minutes', 10);
        $code = $this->otp->issue('staff_mfa', (string) $user->getKey(), $ttl);
        Mail::to($user->email)->send(new StaffMfaCodeMail($code, $ttl));
        $request->session()->put('mfa_code_sent', true);
        $this->audit->record('mfa.code_sent', null, ['method' => 'email'], organizationId: null, entityType: 'auth');
    }

    private function user(Request $request): User
    {
        // users is RLS-protected by user id: make the DB aware of the caller before touching it.
        $this->tenants->applyToDatabase();

        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    private function verified(Request $request, User $user): bool
    {
        return (string) $request->session()->get(RequireStaffMfa::SESSION_KEY) === (string) $user->getKey();
    }

    private function intended(Request $request): string
    {
        $url = (string) $request->session()->pull('mfa_intended', '');

        // Only same-origin paths: never redirect to a client-supplied foreign URL.
        return str_starts_with($url, $request->getSchemeAndHttpHost().'/') ? $url : '/practice';
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return substr($local, 0, 1).str_repeat('*', max(strlen($local) - 1, 2)).'@'.$domain;
    }
}
