<?php

namespace App\Http\Controllers\Public;

use App\Domain\Directory\DirectoryCities;
use App\Domain\Directory\DirectoryRequests;
use App\Http\Controllers\Controller;
use App\Models\DirectoryClaimRequest;
use App\Models\DirectoryProfile;
use App\Support\Legal\LegalPages;
use App\Support\Tenancy\SystemContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

/**
 * Javni HTML imenik veterinarskih ustanova u BiH. Čitanje ide pod RLS ulogom aplikacije (policy
 * propušta samo active/claimed profile); pisanje (zahtjevi) kroz DirectoryRequests/SystemContext.
 * Nikakve koordinate posjetioca ne dolaze na server: "najbliži grad" se računa u pregledniku.
 */
class DirectoryPageController extends Controller
{
    public function __construct(private readonly DirectoryRequests $requests) {}

    public function index(Request $request): View
    {
        return $this->listing($request, 'all');
    }

    public function pets(Request $request): View
    {
        return $this->listing($request, 'pets');
    }

    public function farmers(Request $request): View
    {
        return $this->listing($request, 'farmers');
    }

    public function city(Request $request, string $city): View
    {
        abort_unless(DirectoryProfile::public()->where('city_slug', $city)->exists(), 404);

        return $this->listing($request, 'city', $city);
    }

    private function listing(Request $request, string $mode, ?string $citySlug = null): View
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:120'],
            'kind' => ['nullable', 'in:'.implode(',', DirectoryProfile::KINDS)],
            'animals' => ['nullable', 'in:pets,livestock'],
            'emergency' => ['nullable', 'boolean'],
            'weekend' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        if ($citySlug !== null) {
            $f['city'] = $citySlug;
        }

        $query = DirectoryProfile::public();
        if (! empty($f['q'])) {
            $q = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']);
            $query->where('name', 'ILIKE', "%{$q}%");
        }
        if (! empty($f['city'])) {
            $query->where('city_slug', $f['city']);
        }
        if (! empty($f['kind'])) {
            $query->where('kind', $f['kind']);
        }
        if (($f['animals'] ?? null) === 'pets') {
            $query->where('serves_pets', true);
        } elseif (($f['animals'] ?? null) === 'livestock') {
            $query->where('serves_livestock', true);
        }
        if ($request->boolean('emergency')) {
            $query->where('has_emergency', true);
        }
        if ($request->boolean('weekend')) {
            $query->where('open_weekends', true);
        }

        // Poljoprivrednici: stoka, terenske posjete i veterinarske stanice (vrsta životinja nije naznačena za svaku ustanovu).
        if ($mode === 'farmers') {
            $query->where(fn ($w) => $w->where('serves_livestock', true)->orWhere('field_visits', true)->orWhere('kind', 'station'))
                ->orderByDesc('serves_livestock')->orderByDesc('field_visits');
        } elseif ($mode === 'pets') {
            $query->orderByDesc('serves_pets');
        }
        $profiles = $query->orderByDesc('has_emergency')->orderByRaw("status = 'claimed' desc")->orderBy('name')
            ->paginate(24)->withQueryString();

        $cityRows = DirectoryProfile::public()->select('city', 'city_slug')->distinct()->orderBy('city')->get();
        $cityOptions = $cityRows->pluck('city', 'city_slug')->all();
        $cityName = $citySlug !== null ? ($cityOptions[$citySlug] ?? $citySlug) : null;

        $heading = match ($mode) {
            'pets' => __('directory.pets.title'),
            'farmers' => __('directory.farmers.title'),
            'city' => __('directory.city.title', ['city' => $cityName]),
            default => __('directory.index.title'),
        };
        $intro = match ($mode) {
            'pets' => __('directory.pets.intro'),
            'farmers' => __('directory.farmers.intro'),
            'city' => __('directory.city.intro', ['city' => $cityName, 'count' => $profiles->total()]),
            default => __('directory.index.intro'),
        };
        $route = match ($mode) {
            'pets' => route('directory.pets'),
            'farmers' => route('directory.farmers'),
            'city' => route('directory.city', $citySlug),
            default => route('directory.index'),
        };

        $centers = [];
        foreach ($cityRows as $row) {
            if ($c = DirectoryCities::center($row->city)) {
                $centers[$row->city_slug] = $c;
            }
        }

        $jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => $heading,
            'itemListElement' => $profiles->values()->map(fn ($p, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'url' => route('directory.show', $p->slug), 'name' => $p->name,
            ])->all(),
        ];

        return view('public.directory.index', [
            'profiles' => $profiles, 'filters' => $f, 'cityOptions' => $cityOptions, 'cityLinks' => $cityOptions,
            'heading' => $heading, 'intro' => $intro, 'mode' => $mode, 'action' => $route, 'canonical' => $route,
            'silhouette' => $mode === 'farmers' ? 'cow' : ($mode === 'pets' ? 'cat' : 'dog'),
            'centers' => $centers, 'jsonld' => $jsonld,
            // Filtrirane kombinacije se ne indeksiraju (duplikati); osnovne strane i gradovi da.
            'noindex' => collect($f)->except($mode === 'city' ? ['page', 'city'] : ['page'])->filter()->isNotEmpty(),
        ]);
    }

    public function show(string $slug): View
    {
        $p = DirectoryProfile::public()->where('slug', $slug)->firstOrFail();

        $jsonld = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'VeterinaryCare',
            'name' => $p->name,
            'url' => route('directory.show', $p->slug),
            'address' => array_filter([
                '@type' => 'PostalAddress', 'streetAddress' => $p->address, 'addressLocality' => $p->city,
                'addressRegion' => $p->canton ?? $p->entity, 'addressCountry' => 'BA',
            ], static fn (mixed $v): bool => (bool) $v),
            'telephone' => $p->phone,
            'email' => $p->email,
            'sameAs' => $p->websiteUrl() !== null && $p->websiteUrl() !== '' ? [$p->websiteUrl()] : null,
            'openingHours' => null,
        ], static fn (mixed $v): bool => (bool) $v);

        $description = __('directory.profile.meta', ['name' => $p->name, 'kind' => __('directory.kind.'.$p->kind), 'city' => $p->city]);

        return view('public.directory.show', compact('p', 'jsonld', 'description'));
    }

    public function add(): View
    {
        return view('public.directory.add');
    }

    public function claimForm(string $slug): View
    {
        $p = DirectoryProfile::public()->where('slug', $slug)->where('status', 'active')->firstOrFail();

        return view('public.directory.claim', compact('p'));
    }

    public function claimSubmit(Request $request, string $slug): RedirectResponse|View
    {
        $p = DirectoryProfile::public()->where('slug', $slug)->where('status', 'active')->firstOrFail();
        $data = $request->validate([
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email:rfc', 'max:200'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'message' => ['nullable', 'string', 'max:1000'],
            'website_url' => ['nullable', 'max:0'],
        ]);

        $claim = $this->requests->submitClaim($p, $data['contact_name'], $data['contact_email'], $data['contact_phone'] ?? null, $data['message'] ?? null);

        return redirect(URL::signedRoute('directory.claim.status', ['claim' => $claim->id]));
    }

    public function claimStatus(int $claim): View
    {
        $model = $this->findClaim($claim);

        return view('public.directory.claim-status', [
            'claim' => $model,
            'action' => URL::signedRoute('directory.claim.verify', ['claim' => $model->id]),
        ]);
    }

    public function claimVerify(Request $request, int $claim): RedirectResponse
    {
        $model = $this->findClaim($claim);
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        $result = $this->requests->verifyCode($model, $data['code']);
        if ($result !== 'ok') {
            return back()->withErrors(['code' => __('directory.claim.code_'.$result)]);
        }

        return redirect(URL::signedRoute('directory.claim.status', ['claim' => $model->id]));
    }

    private function findClaim(int $id): DirectoryClaimRequest
    {
        // Zahtjevi su vidljivi samo platformi; potpisan link je dokaz da ga je podnosilac upravo kreirao.
        return SystemContext::run(fn () => DirectoryClaimRequest::with('profile')->findOrFail($id));
    }

    public function correctionForm(string $slug): View
    {
        $p = DirectoryProfile::public()->where('slug', $slug)->firstOrFail();

        return view('public.directory.correction', compact('p'));
    }

    public function correctionSubmit(Request $request, string $slug): View
    {
        $p = DirectoryProfile::public()->where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'kind' => ['required', 'in:correction,removal'],
            'message' => ['required', 'string', 'max:1000'],
            'contact_email' => ['nullable', 'email:rfc', 'max:200'],
            'website_url' => ['nullable', 'max:0'],
        ]);

        $this->requests->submitCorrection($p, $data['kind'], $data['message'], $data['contact_email'] ?? null);

        return view('public.directory.done', [
            'heading' => __('directory.correction.done_title'),
            'text' => __($data['kind'] === 'removal' ? 'directory.correction.done_removal' : 'directory.correction.done_text'),
        ]);
    }

    public function sitemap(): Response
    {
        $urls = [['loc' => route('home')], ['loc' => route('how-it-works')], ['loc' => route('pricing')], ['loc' => route('directory.index')], ['loc' => route('directory.pets')], ['loc' => route('directory.farmers')]];
        // Pravne stranice su u sitemap-u tek kad su pravno pregledane (inače su noindex).
        if ((bool) config('legal.reviewed')) {
            foreach (LegalPages::keys() as $legalKey) {
                $urls[] = ['loc' => LegalPages::url($legalKey)];
            }
        }
        foreach (DirectoryProfile::public()->select('city_slug')->distinct()->orderBy('city_slug')->pluck('city_slug') as $slug) {
            $urls[] = ['loc' => route('directory.city', $slug)];
        }
        foreach (DirectoryProfile::public()->orderBy('slug')->get(['slug', 'updated_at']) as $p) {
            $urls[] = ['loc' => route('directory.show', $p->slug), 'lastmod' => $p->updated_at?->toDateString()];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>'
                .(! empty($u['lastmod']) ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '').'</url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $body = "User-agent: *\nDisallow: /practice\nDisallow: /platform\nDisallow: /portal\nDisallow: /api/\nAllow: /imenik\n\nSitemap: ".route('directory.sitemap')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
