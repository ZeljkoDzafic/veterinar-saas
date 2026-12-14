<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Pricing\PricingCatalog;
use Illuminate\Contracts\View\View;

/** Javni cjenovnik (/cijene): cijene iz config/pricing.php, limiti iz config/plans.php. */
class PricingController extends Controller
{
    public function __invoke(PricingCatalog $catalog): View
    {
        $currency = $catalog->currency();

        return view('public.pricing', [
            'locale' => app()->getLocale(),
            'offers' => $catalog->offers($currency),
            'currency' => $currency,
            'anyPrice' => $catalog->hasAnyPrice(),
        ]);
    }
}
