<?php

namespace App\Http\Controllers\Public;

use App\Domain\Privacy\OwnerAccountRequestService;
use App\Http\Controllers\Controller;
use App\Mail\OwnerRequestLinkMail;
use App\Models\OwnerAccountRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Javna stranica zahtjeva vlasnika za brisanje/izvoz naloga. Nema prijave.
 *
 * - POST /vlasnik/zahtjev vraća ISTI odgovor za svaku adresu (nema enumeracije vlasnika).
 * - GET na potpisani link samo PRIKAZUJE stranicu (skeneri e-pošte ga otvaraju); posljedicu ima tek POST.
 * - Svaki neuspjeh (istekao, iskorišten, pogrešan potpis na tijelu) je ista neutralna stranica.
 */
class OwnerRequestController extends Controller
{
    public function __construct(private readonly OwnerAccountRequestService $requests) {}

    public function form(): View
    {
        return view('public.owner-request.form');
    }

    public function submit(Request $request): View
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'kind' => ['required', 'in:delete,export'],
        ]);

        $this->requests->submit($data['email'], $data['kind']);

        return view('public.owner-request.sent');
    }

    /**
     * Mobile app (Play / Apple: an in-app way to start account deletion). The same flow and the same neutral answer as the
     * web form: the answer never says whether an owner with this address exists; the one-time link goes by e-mail only.
     */
    public function submitFromApp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'kind' => ['required', 'in:delete,export'],
        ]);

        $this->requests->submit($data['email'], $data['kind']);

        return response()->json(['message' => __('privacy.sent_body', ['hours' => config('privacy.request_link_ttl_hours')])], 202)->header('Cache-Control', 'no-store');
    }

    public function show(string $token): View
    {
        $open = $this->requests->findOpen($token);

        if ($open === null) {
            return view('public.owner-request.invalid');
        }

        return view('public.owner-request.confirm', ['kind' => $open->kind, 'token' => $token]);
    }

    public function execute(string $token): View|StreamedResponse
    {
        $result = $this->requests->confirm($token);

        if ($result === null) {
            return view('public.owner-request.invalid');
        }

        $request = $result['request'];

        if ($request->kind === OwnerAccountRequest::KIND_EXPORT) {
            $json = (string) json_encode($result['export'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return response()->streamDownload(function () use ($json): void {
                echo $json;
            }, 'moj-veterinar-podaci.json', [
                'Content-Type' => 'application/json; charset=utf-8',
                'Cache-Control' => 'no-store',
            ]);
        }

        $until = $request->scheduled_for;
        $cancelUrl = $this->requests->cancelUrl($token, $until);
        $email = (string) $request->email();
        Mail::to($email)->queue(new OwnerRequestLinkMail('cancel', $cancelUrl, $until->format('d.m.Y.')));

        return view('public.owner-request.scheduled', ['date' => $until->format('d.m.Y.'), 'cancelUrl' => $cancelUrl]);
    }

    public function cancel(string $token): View
    {
        return $this->requests->cancel($token)
            ? view('public.owner-request.cancelled')
            : view('public.owner-request.invalid');
    }
}
