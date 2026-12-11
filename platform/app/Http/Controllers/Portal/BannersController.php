<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Public\BannerController;
use App\Models\PromoBanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Aktivni baneri ambulante vlasnika (vlasnička RLS politika vidi samo aktivne baner(e) vlastite ambulante). */
class BannersController extends PortalController
{
    public function index(Request $request): JsonResponse
    {
        $this->owner($request);

        return response()->json(['data' => BannerController::present(PromoBanner::query()->currentlyActive()->limit(50)->get())]);
    }
}
